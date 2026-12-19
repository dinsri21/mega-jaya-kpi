<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\KpiIndicator;
use App\Models\SpvEvaluation;
use App\Models\SpvEvaluationDetail;
use App\Models\SpvIndicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpvEvaluationController extends Controller
{
    public function employeeIndex(Request $request): View
    {
        $user = $request->user()->load('department.supervisor');
        $department = $user->department;
        $supervisor = $department?->supervisor;

        $openPeriods = AssessmentPeriod::where('status', AssessmentPeriod::STATUS_OPEN)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $evaluatedPeriodIds = [];
        foreach ($openPeriods as $period) {
            $hash = SpvEvaluation::makeEvaluatorHash($period->id, $user->id);
            if (SpvEvaluation::where('period_id', $period->id)->where('evaluator_hash', $hash)->exists()) {
                $evaluatedPeriodIds[] = $period->id;
            }
        }

        $indicators = SpvIndicator::orderBy('sort_order')->get();

        $guidelines = KpiIndicator::SCORE_GUIDELINES;

        return view('spv-evaluations.employee', compact(
            'user',
            'department',
            'supervisor',
            'openPeriods',
            'evaluatedPeriodIds',
            'indicators',
            'guidelines'
        ));
    }

    public function store(Request $request, AssessmentPeriod $period): RedirectResponse
    {
        if ($period->status !== AssessmentPeriod::STATUS_OPEN) {
            return back()->withErrors(['error' => 'Evaluasi SPV hanya dapat diisi pada periode yang sedang Terbuka.']);
        }

        $user = $request->user()->load('department.supervisor');
        $department = $user->department;
        $supervisor = $department?->supervisor;

        if (! $department || ! $supervisor) {
            return back()->withErrors(['error' => 'Departemen Anda belum memiliki SPV aktif.']);
        }

        $hash = SpvEvaluation::makeEvaluatorHash($period->id, $user->id);
        if (SpvEvaluation::where('period_id', $period->id)->where('evaluator_hash', $hash)->exists()) {
            return back()->withErrors(['error' => "Anda sudah mengirimkan evaluasi anonim untuk periode {$period->name}."]);
        }

        $indicators = SpvIndicator::orderBy('sort_order')->get();

        if ($indicators->isEmpty()) {
            return back()->withErrors(['error' => 'Indikator evaluasi SPV belum tersedia.']);
        }

        $rules = [
            'scores' => ['required', 'array'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
        foreach ($indicators as $ind) {
            $rules["scores.{$ind->id}"] = ['required', 'integer', 'min:1', 'max:5'];
        }

        $validated = $request->validate($rules);
        $guidelines = KpiIndicator::SCORE_GUIDELINES;

        DB::transaction(function () use ($period, $supervisor, $department, $hash, $indicators, $validated, $guidelines) {
            $finalScore = 0.0;
            $detailRows = [];

            foreach ($indicators as $ind) {
                $score = (int) $validated['scores'][$ind->id];
                $converted = $guidelines[$score]['converted'];
                $weighted = round(($converted * $ind->weight) / 100, 2);
                $finalScore += $weighted;

                $detailRows[] = [
                    'spv_indicator_id' => $ind->id,
                    'score' => $score,
                    'converted_score' => $converted,
                    'weighted_score' => $weighted,
                ];
            }

            $finalScore = round($finalScore, 2);
            $category = KpiIndicator::categoryFromFinalScore($finalScore);

            $evaluation = SpvEvaluation::create([
                'period_id' => $period->id,
                'supervisor_id' => $supervisor->id,
                'department_id' => $department->id,
                'evaluator_hash' => $hash,
                'final_score' => $finalScore,
                'category' => $category,
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'evaluated_at' => now(),
            ]);

            foreach ($detailRows as $row) {
                SpvEvaluationDetail::create(array_merge($row, [
                    'spv_evaluation_id' => $evaluation->id,
                ]));
            }
        });

        return redirect()->route('spv-evaluation.index')
            ->with('status', "Evaluasi anonim untuk SPV {$supervisor->name} pada periode {$period->name} berhasil dikirim.");
    }

    public function supervisorResults(Request $request): View
    {
        $user = $request->user();

        $periods = AssessmentPeriod::orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $selectedPeriodId = $request->query('period_id');
        $selectedPeriod = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : $periods->first();

        $indicators = SpvIndicator::orderBy('sort_order')->get();

        $evaluations = collect();
        if ($selectedPeriod) {
            $evaluations = SpvEvaluation::with('details')
                ->where('supervisor_id', $user->id)
                ->where('period_id', $selectedPeriod->id)
                ->get();
        }

        $totalResponses = $evaluations->count();
        $avgFinalScore = $totalResponses > 0 ? round((float) $evaluations->avg('final_score'), 1) : 0;
        $category = $totalResponses > 0 ? KpiIndicator::categoryFromFinalScore($avgFinalScore) : null;

        $allDetails = $evaluations->flatMap->details;
        $indicatorStats = $indicators->map(function ($ind) use ($allDetails) {
            $rows = $allDetails->where('spv_indicator_id', $ind->id);
            $avgScore = $rows->isNotEmpty() ? round((float) $rows->avg('score'), 2) : 0;
            $avgConverted = $rows->isNotEmpty() ? round((float) $rows->avg('converted_score'), 1) : 0;

            return [
                'indicator' => $ind,
                'avg_score' => $avgScore,
                'avg_converted' => $avgConverted,
            ];
        });

        // Catatan anonim tanpa menampilkan identitas penilai
        $anonymousNotes = $evaluations->pluck('notes')->filter()->values();

        return view('spv-evaluations.results', compact(
            'user',
            'periods',
            'selectedPeriod',
            'totalResponses',
            'avgFinalScore',
            'category',
            'indicatorStats',
            'anonymousNotes'
        ));
    }
}
