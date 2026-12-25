<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $periods = AssessmentPeriod::orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $totalActiveEmployees = User::where('role', User::ROLE_KARYAWAN)
            ->where('is_active', true)
            ->count();

        $periods->each(function ($period) use ($totalActiveEmployees) {
            $period->completed_count = Assessment::where('period_id', $period->id)
                ->where('status', Assessment::STATUS_COMPLETED)
                ->count();
            $period->total_employees = $totalActiveEmployees;
        });

        return view('periods.index', compact('periods', 'totalActiveEmployees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2024', 'max:2050'],
        ]);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $name = $months[(int) $validated['month']] . ' ' . $validated['year'];

        if (AssessmentPeriod::where('name', $name)->exists()) {
            return back()->withErrors(['month' => "Periode {$name} sudah terdaftar."])->withInput();
        }

        AssessmentPeriod::create([
            'name' => $name,
            'month' => (int) $validated['month'],
            'year' => (int) $validated['year'],
            'status' => AssessmentPeriod::STATUS_DRAFT,
        ]);

        return redirect()->route('periods.index')
            ->with('status', "Periode {$name} berhasil dibuat dengan status Draft.");
    }

    public function open(AssessmentPeriod $period): RedirectResponse
    {
        // PRD 8.4 & 8.7: Membuka periode (dari Draft atau Ditutup kembali menjadi Terbuka)
        $period->update([
            'status' => AssessmentPeriod::STATUS_OPEN,
            'opened_at' => $period->opened_at ?? now(),
        ]);

        return redirect()->route('periods.index')
            ->with('status', "Periode {$period->name} sekarang berstatus Terbuka.");
    }

    public function close(AssessmentPeriod $period): RedirectResponse
    {
        // PRD 7.4 & 10: Periode hanya dapat ditutup jika seluruh penilaian karyawan aktif telah selesai
        $activeEmployeeIds = User::where('role', User::ROLE_KARYAWAN)
            ->where('is_active', true)
            ->pluck('id');

        $completedEmployeeIds = Assessment::where('period_id', $period->id)
            ->where('status', Assessment::STATUS_COMPLETED)
            ->pluck('employee_id');

        $remainingCount = $activeEmployeeIds->diff($completedEmployeeIds)->count();

        if ($remainingCount > 0) {
            return back()->withErrors([
                'period' => "Periode {$period->name} belum dapat ditutup karena masih ada {$remainingCount} karyawan yang belum selesai dinilai.",
            ]);
        }

        $period->update([
            'status' => AssessmentPeriod::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        return redirect()->route('periods.index')
            ->with('status', "Periode {$period->name} telah ditutup dan hasil tersimpan sebagai riwayat.");
    }

    public function destroy(AssessmentPeriod $period): RedirectResponse
    {
        if ($period->status !== AssessmentPeriod::STATUS_DRAFT) {
            return back()->withErrors([
                'period' => "Periode {$period->name} tidak dapat dihapus karena statusnya bukan Draft.",
            ]);
        }

        if (Assessment::where('period_id', $period->id)->exists()) {
            return back()->withErrors([
                'period' => "Periode {$period->name} tidak dapat dihapus karena sudah memiliki data penilaian.",
            ]);
        }

        $name = $period->name;
        $period->delete();

        return redirect()->route('periods.index')
            ->with('status', "Periode Draft {$name} berhasil dihapus.");
    }
}
