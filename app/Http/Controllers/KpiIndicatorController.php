<?php

namespace App\Http\Controllers;

use App\Models\KpiIndicator;
use App\Models\SpvIndicator;
use Illuminate\View\View;

class KpiIndicatorController extends Controller
{
    /**
     * PRD 6.4, 7.3, 11.6:
     * Menampilkan 5 indikator KPI dan bobot tetap (read-only, tanpa tombol ubah/simpan pengaturan).
     */
    public function index(): View
    {
        $employeeIndicators = KpiIndicator::orderBy('sort_order')->get();
        $spvIndicators = SpvIndicator::orderBy('sort_order')->get();

        $totalWeight = $employeeIndicators->sum('weight');
        $spvTotalWeight = $spvIndicators->sum('weight');
        $guidelines = KpiIndicator::SCORE_GUIDELINES;

        return view('kpi.index', compact(
            'employeeIndicators',
            'spvIndicators',
            'totalWeight',
            'spvTotalWeight',
            'guidelines'
        ));
    }
}
