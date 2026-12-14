<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\KpiIndicator;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MegaJayaKpiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeded_kpi_indicators_sum_to_100_percent(): void
    {
        $this->assertEquals(5, KpiIndicator::count());
        $this->assertEquals(100, KpiIndicator::sum('weight'));
        $this->assertEquals(5, Department::count());
        $this->assertNotNull(Department::where('code', 'PRD')->first());
        $this->assertNotNull(Department::where('code', 'QCC')->first());
        $this->assertNotNull(Department::where('code', 'PCK')->first());
        $this->assertNotNull(Department::where('code', 'FNS')->first());
        $this->assertNotNull(Department::where('code', 'TKN')->first());
    }

    public function test_full_prd_workflow_from_department_to_assessment_and_exports(): void
    {
        $admin = User::where('nik', 'ADM482910')->firstOrFail();

        // 1. Admin HRD membuat akun SPV (Nomor ID otomatis SPV + 6 angka unik)
        $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi.sup@megajaya.co.id',
            'role' => 'supervisor',
        ])->assertRedirect(route('employees.index'));

        $supervisor = User::where('email', 'budi.sup@megajaya.co.id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^SPV\d{6}$/', $supervisor->nik);
        $this->assertTrue($supervisor->must_change_password);

        // 2. Admin HRD membuat Departemen dengan 1 SPV aktif
        $this->actingAs($admin)->post(route('departments.store'), [
            'name' => 'Operasional',
            'code' => 'OPR',
            'supervisor_id' => $supervisor->id,
        ])->assertRedirect(route('departments.index'));

        $department = Department::where('code', 'OPR')->firstOrFail();
        $this->assertEquals($supervisor->id, $department->supervisor_id);

        // 3. Admin HRD membuat Karyawan di departemen Operasional (Nomor ID otomatis OPR001)
        $response = $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Aditya Pratama',
            'email' => 'aditya@megajaya.co.id',
            'role' => 'karyawan',
            'department_id' => $department->id,
        ]);
        $response->assertRedirect(route('employees.index'));
        $response->assertSessionHas('temp_account');
        $tempPassword = session('temp_account')['password'];

        $employee = User::where('email', 'aditya@megajaya.co.id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^OPR\d{6}$/', $employee->nik);
        $this->assertTrue($employee->must_change_password);

        // 4. Karyawan login pertama kali pakai Nomor ID -> wajib ganti password sementara
        $this->post('/logout');
        $this->post('/login', [
            'nik' => $employee->nik,
            'password' => $tempPassword,
        ])->assertRedirect(route('password.change'));

        $this->get(route('dashboard'))->assertRedirect(route('password.change'));

        $this->post(route('password.change.update'), [
            'current_password' => $tempPassword,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertRedirect(route('dashboard'));

        $employee->refresh();
        $this->assertFalse($employee->must_change_password);

        // 5. Admin HRD membuat dan membuka Periode
        $this->actingAs($admin)->post(route('periods.store'), [
            'month' => 11,
            'year' => 2026,
        ])->assertRedirect(route('periods.index'));

        $period = AssessmentPeriod::where('month', 11)->where('year', 2026)->firstOrFail();
        $this->actingAs($admin)->post(route('periods.open', $period))->assertRedirect(route('periods.index'));

        // 6. Periode tidak boleh ditutup sebelum semua karyawan dinilai
        $this->actingAs($admin)->post(route('periods.close', $period))
            ->assertSessionHasErrors('period');

        // 7. Supervisor menilai karyawan (semua skor 4 -> nilai konversi 80 -> nilai akhir 80.00)
        $supervisor->update(['must_change_password' => false]);
        $indicators = KpiIndicator::all();
        $scores = [];
        foreach ($indicators as $ind) {
            $scores[$ind->id] = 4; // 4 = Baik (80)
        }

        $this->actingAs($supervisor)->post(route('assessments.save', [$period, $employee]), [
            'scores' => $scores,
            'notes' => 'Kinerja baik dan konsisten.',
        ])->assertRedirect(route('assessments.team', ['period_id' => $period->id]));

        $assessment = Assessment::where('period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();
        $this->assertEquals(80.0, $assessment->final_score);
        $this->assertEquals('Baik', $assessment->category);

        // 8. Admin HRD menutup periode setelah semua karyawan dinilai
        $this->actingAs($admin)->post(route('periods.close', $period))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('periods.index'));

        // 9. Karyawan melihat hasilnya sendiri
        $this->actingAs($employee)->get(route('assessments.my-results'))
            ->assertOk()
            ->assertSee('80.0');

        // 10. Manager HRD melihat dashboard, detail departemen, dan unduh PDF & Excel
        $manager = User::create([
            'name' => 'Rina Wijaya',
            'nik' => 'MJ-MGR-01',
            'email' => 'rina.mgr@megajaya.co.id',
            'password' => Hash::make('password123'),
            'must_change_password' => false,
            'role' => User::ROLE_MANAGER_HRD,
            'job_title' => 'Manager HRD',
        ]);

        $this->actingAs($manager)->get(route('dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('departments.show', $department))->assertOk()->assertSee('Aditya Pratama');
        $this->actingAs($manager)->get(route('assessments.recap'))->assertOk()->assertSee('80.0');

        $pdfResponse = $this->actingAs($manager)->get(route('assessments.export.pdf', ['period_id' => $period->id]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));

        $excelResponse = $this->actingAs($manager)->get(route('assessments.export.excel', ['period_id' => $period->id]));
        $excelResponse->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $excelResponse->headers->get('content-type'));
    }
}
