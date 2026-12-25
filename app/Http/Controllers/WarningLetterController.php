<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Models\WarningLetter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarningLetterController extends Controller
{
    /**
     * Daftar Surat Peringatan (SP) sesuai role:
     * - Karyawan: hanya SP miliknya sendiri
     * - SPV: SP karyawan pada departemennya
     * - Admin HRD & Manager HRD: semua SP
     * SP yang sudah melewati tanggal berakhir otomatis dihapus.
     */
    public function index(Request $request): View
    {
        WarningLetter::purgeExpired();

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $departmentId = trim((string) $request->query('department_id', ''));

        $query = WarningLetter::with(['employee', 'supervisor', 'department'])
            ->orderByDesc('issued_date')
            ->orderByDesc('id');

        if ($user->role === User::ROLE_KARYAWAN) {
            $query->where('employee_id', $user->id);
        } elseif ($user->role === User::ROLE_SUPERVISOR) {
            $dept = $user->supervisedDepartment;
            if ($dept) {
                $query->where('department_id', $dept->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            // Admin HRD & Manager HRD: bisa filter departemen
            if ($departmentId !== '') {
                $query->where('department_id', (int) $departmentId);
            }
        }

        if ($search !== '' && $user->role !== User::ROLE_KARYAWAN) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $warningLetters = $query->get();
        $departments = $user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_HRD, User::ROLE_MANAGER_HRD)
            ? Department::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('warning-letters.index', compact(
            'warningLetters',
            'departments',
            'search',
            'departmentId'
        ));
    }

    /**
     * SPV: Form pembuatan Surat Peringatan untuk karyawan aktif di departemennya.
     */
    public function create(Request $request): View
    {
        $supervisor = $request->user();
        $department = $supervisor->supervisedDepartment;

        $employees = collect();
        if ($department) {
            $employees = User::where('department_id', $department->id)
                ->where('role', User::ROLE_KARYAWAN)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return view('warning-letters.create', compact('department', 'employees'));
    }

    /**
     * SPV: Simpan Surat Peringatan baru dengan tanggal berakhir otomatis.
     */
    public function store(Request $request): RedirectResponse
    {
        $supervisor = $request->user();
        $department = $supervisor->supervisedDepartment;

        if (! $department) {
            return back()->withErrors(['error' => 'Anda belum ditugaskan sebagai SPV pada departemen mana pun.']);
        }

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:users,id'],
            'level' => ['required', 'integer', 'in:1,2,3'],
            'issued_date' => ['required', 'date'],
            'validity_months' => ['required', 'integer', 'min:1', 'max:24'],
            'attachment' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $employee = User::findOrFail($validated['employee_id']);

        if ($employee->department_id !== $department->id || $employee->role !== User::ROLE_KARYAWAN || ! $employee->is_active) {
            return back()->withErrors([
                'employee_id' => 'SP hanya dapat dibuat untuk karyawan aktif di departemen Anda.',
            ])->withInput();
        }

        $issuedDate = Carbon::parse($validated['issued_date']);
        $months = (int) $validated['validity_months'];
        $expiredDate = $issuedDate->copy()->addMonths($months);

        if ($expiredDate->lt(now()->startOfDay())) {
            return back()->withErrors([
                'issued_date' => 'Tanggal berakhir SP sudah lewat. Periksa kembali tanggal terbit atau masa berlaku.',
            ])->withInput();
        }

        $levelLabel = WarningLetter::LEVELS[(int) $validated['level']] ?? 'SP ' . $validated['level'];
        $attachmentText = trim((string) ($validated['attachment'] ?? ''));
        if ($attachmentText === '') {
            $attachmentText = "LAMPIRAN - {$levelLabel} (Berlaku {$months} bulan, s/d {$expiredDate->format('d/m/Y')})";
        }

        WarningLetter::create([
            'employee_id' => $employee->id,
            'supervisor_id' => $supervisor->id,
            'department_id' => $department->id,
            'level' => (int) $validated['level'],
            'issued_date' => $issuedDate->toDateString(),
            'validity_months' => $months,
            'expired_date' => $expiredDate->toDateString(),
            'attachment' => $attachmentText,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('warning-letters.index')
            ->with('status', "{$levelLabel} untuk {$employee->name} berhasil diterbitkan (berlaku s/d {$expiredDate->format('d/m/Y')}).");
    }

    /**
     * Super Admin & Admin HRD: Hapus Surat Peringatan jika terjadi kesalahan input.
     */
    public function destroy(Request $request, WarningLetter $warningLetter): RedirectResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_HRD)) {
            abort(403, 'Anda tidak berwenang menghapus Surat Peringatan.');
        }

        $employeeName = $warningLetter->employee?->name ?? 'Karyawan';
        $levelLabel = $warningLetter->level_label;
        $warningLetter->delete();

        return redirect()->route('warning-letters.index')
            ->with('status', "Surat Peringatan ({$levelLabel}) untuk {$employeeName} berhasil dihapus.");
    }
}
