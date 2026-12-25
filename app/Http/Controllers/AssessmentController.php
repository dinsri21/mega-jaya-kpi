<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentDetail;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\KpiIndicator;
use App\Models\SpvEvaluation;
use App\Models\SpvIndicator;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    /**
     * Supervisor: Daftar karyawan departemen pada periode terbuka maupun riwayat periode ditutup.
     */
    public function team(Request $request): View
    {
        $supervisor = $request->user();
        $department = $supervisor->supervisedDepartment;

        $availablePeriods = AssessmentPeriod::whereIn('status', [
                AssessmentPeriod::STATUS_OPEN,
                AssessmentPeriod::STATUS_CLOSED,
            ])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $defaultPeriod = $availablePeriods->firstWhere('status', AssessmentPeriod::STATUS_OPEN)
            ?? $availablePeriods->first();

        $selectedPeriodId = $request->query('period_id', $defaultPeriod?->id);
        $selectedPeriod = $availablePeriods->firstWhere('id', (int) $selectedPeriodId) ?? $defaultPeriod;

        $employees = collect();
        $assessmentsByEmployee = collect();

        if ($department) {
            if ($selectedPeriod) {
                $assessmentsByEmployee = Assessment::where('period_id', $selectedPeriod->id)
                    ->where('department_id', $department->id)
                    ->get()
                    ->keyBy('employee_id');
            }

            $assessedIds = $assessmentsByEmployee->keys()->all();

            $employees = User::where('department_id', $department->id)
                ->where('role', User::ROLE_KARYAWAN)
                ->where(function ($q) use ($selectedPeriod, $assessedIds) {
                    $q->where('is_active', true);
                    if ($selectedPeriod && $selectedPeriod->isClosed() && ! empty($assessedIds)) {
                        $q->orWhereIn('id', $assessedIds);
                    }
                })
                ->orderBy('name')
                ->get();
        }

        $completedCount = $assessmentsByEmployee->where('status', Assessment::STATUS_COMPLETED)->count();
        $pendingCount = max(0, $employees->count() - $completedCount);

        return view('assessments.team', compact(
            'department',
            'availablePeriods',
            'selectedPeriod',
            'employees',
            'assessmentsByEmployee',
            'completedCount',
            'pendingCount'
        ));
    }

    /**
     * Supervisor: Formulir input/koreksi penilaian KPI skala 1-5.
     */
    public function edit(Request $request, AssessmentPeriod $period, User $employee): View
    {
        $supervisor = $request->user();
        $department = $supervisor->supervisedDepartment;

        if (! $period->isOpen()) {
            abort(403, 'Penilaian hanya dapat dilakukan saat periode berstatus Terbuka.');
        }

        if (! $department || $employee->department_id !== $department->id || $employee->role !== User::ROLE_KARYAWAN) {
            abort(403, 'Anda hanya dapat menilai karyawan pada departemen yang menjadi tanggung jawab Anda.');
        }

        if (! $employee->is_active) {
            abort(403, 'Karyawan yang sudah nonaktif/resign tidak dapat dinilai.');
        }

        $indicators = KpiIndicator::orderBy('sort_order')->get();
        $guidelines = KpiIndicator::SCORE_GUIDELINES;

        $assessment = Assessment::with('details')
            ->where('period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->first();

        $existingScores = $assessment
            ? $assessment->details->pluck('score', 'kpi_indicator_id')->toArray()
            : [];

        return view('assessments.form', compact(
            'period',
            'employee',
            'department',
            'indicators',
            'guidelines',
            'assessment',
            'existingScores'
        ));
    }

    /**
     * Supervisor: Simpan penilaian KPI dan hitung nilai akhir otomatis (PRD 7.5).
     */
    public function save(Request $request, AssessmentPeriod $period, User $employee): RedirectResponse
    {
        $supervisor = $request->user();
        $department = $supervisor->supervisedDepartment;

        if (! $period->isOpen()) {
            return back()->withErrors(['error' => 'Periode penilaian sudah ditutup atau masih Draft.']);
        }

        if (! $department || $employee->department_id !== $department->id || $employee->role !== User::ROLE_KARYAWAN) {
            abort(403, 'Anda tidak berwenang menilai karyawan ini.');
        }

        if (! $employee->is_active) {
            return back()->withErrors(['error' => 'Karyawan yang sudah nonaktif/resign tidak dapat dinilai.']);
        }

        $indicators = KpiIndicator::orderBy('sort_order')->get();

        $rules = ['notes' => ['nullable', 'string', 'max:2000']];
        foreach ($indicators as $ind) {
            $rules["scores.{$ind->id}"] = ['required', 'integer', 'min:1', 'max:5'];
        }
        $validated = $request->validate($rules);

        DB::transaction(function () use ($period, $employee, $supervisor, $department, $indicators, $validated) {
            $finalScore = 0;
            $detailRows = [];

            foreach ($indicators as $ind) {
                $score = (int) $validated['scores'][$ind->id];
                $converted = $score * 20; // 1->20, 2->40, 3->60, 4->80, 5->100
                $weighted = round(($converted * $ind->weight) / 100, 2);
                $finalScore += $weighted;

                $detailRows[] = [
                    'kpi_indicator_id' => $ind->id,
                    'score' => $score,
                    'converted_score' => $converted,
                    'weighted_score' => $weighted,
                ];
            }

            $finalScore = round($finalScore, 2);
            $category = KpiIndicator::categoryFromFinalScore($finalScore);

            $assessment = Assessment::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'employee_id' => $employee->id,
                ],
                [
                    'supervisor_id' => $supervisor->id,
                    'department_id' => $department->id,
                    'status' => Assessment::STATUS_COMPLETED,
                    'final_score' => $finalScore,
                    'category' => $category,
                    'notes' => $validated['notes'] ?? null,
                    'assessed_at' => now(),
                ]
            );

            foreach ($detailRows as $row) {
                AssessmentDetail::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'kpi_indicator_id' => $row['kpi_indicator_id'],
                    ],
                    [
                        'score' => $row['score'],
                        'converted_score' => $row['converted_score'],
                        'weighted_score' => $row['weighted_score'],
                    ]
                );
            }
        });

        return redirect()->route('assessments.team', ['period_id' => $period->id])
            ->with('status', "Penilaian kinerja untuk {$employee->name} berhasil disimpan.");
    }

    /**
     * Karyawan: Melihat hasil & riwayat penilaian miliknya sendiri.
     */
    public function myResults(Request $request): View
    {
        $employee = $request->user();

        $assessments = Assessment::with(['period', 'supervisor', 'department', 'details.indicator'])
            ->where('employee_id', $employee->id)
            ->where('status', Assessment::STATUS_COMPLETED)
            ->whereHas('period', fn ($q) => $q->where('status', AssessmentPeriod::STATUS_CLOSED))
            ->get()
            ->sortByDesc(fn ($a) => $a->period->year * 100 + $a->period->month)
            ->values();

        $latest = $assessments->first();
        $chartLabels = $assessments->reverse()->map(fn ($a) => $a->period->name)->values();
        $chartValues = $assessments->reverse()->map(fn ($a) => $a->final_score)->values();

        return view('assessments.my-results', compact('employee', 'assessments', 'latest', 'chartLabels', 'chartValues'));
    }

    /**
     * Rincian penilaian individual (Karyawan hanya miliknya, Supervisor departemennya, HRD semua).
     */
    public function showDetail(Request $request, Assessment $assessment): View
    {
        $user = $request->user();

        if ($user->role === User::ROLE_KARYAWAN) {
            if ($assessment->employee_id !== $user->id || ! $assessment->period->isClosed()) {
                abort(403, 'Anda tidak berwenang melihat rincian penilaian ini.');
            }
        } elseif ($user->role === User::ROLE_SUPERVISOR) {
            $dept = $user->supervisedDepartment;
            if (! $dept || $assessment->department_id !== $dept->id) {
                abort(403, 'Anda hanya dapat melihat penilaian pada departemen Anda.');
            }
        }

        $assessment->load(['employee', 'supervisor', 'department', 'period', 'details.indicator']);
        $guidelines = KpiIndicator::SCORE_GUIDELINES;

        return view('assessments.detail', compact('assessment', 'guidelines'));
    }

    /**
     * Admin HRD & Manager HRD: Rekap Penilaian dengan filter Periode dan Departemen.
     */
    public function recap(Request $request): View
    {
        $data = $this->buildRecapData($request);

        return view('assessments.recap', $data);
    }

    /**
     * Admin HRD & Manager HRD: Unduh Laporan PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $data = $this->buildRecapData($request);
        $pdf = Pdf::loadView('assessments.recap-pdf', $data)->setPaper('a4', 'landscape');
        $filename = 'Laporan_Penilaian_Kinerja_Mega_Jaya_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Admin HRD & Manager HRD: Unduh Laporan Excel (.xls).
     */
    public function exportExcel(Request $request): Response
    {
        $data = $this->buildRecapData($request);
        $html = view('assessments.recap-excel', $data)->render();
        $filename = 'Laporan_Penilaian_Kinerja_Mega_Jaya_' . now()->format('Ymd_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function buildRecapData(Request $request): array
    {
        $periods = AssessmentPeriod::orderByDesc('year')->orderByDesc('month')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        $periodId = $request->query('period_id');
        if ($periodId === null && $periods->isNotEmpty()) {
            $periodId = $periods->first()->id;
        }
        $departmentId = $request->query('department_id');

        $selectedPeriod = $periodId ? $periods->firstWhere('id', (int) $periodId) : null;
        $selectedDepartment = $departmentId ? $departments->firstWhere('id', (int) $departmentId) : null;

        $assessmentsMap = collect();
        if ($selectedPeriod) {
            $assessmentsMap = Assessment::with(['supervisor', 'department', 'period'])
                ->where('period_id', $selectedPeriod->id)
                ->when($departmentId, fn ($q) => $q->where('department_id', (int) $departmentId))
                ->get()
                ->keyBy('employee_id');
        }

        $assessedEmployeeIds = $assessmentsMap->keys()->all();

        $employeesQuery = User::with(['department.supervisor'])
            ->where('role', User::ROLE_KARYAWAN)
            ->where(function ($q) use ($assessedEmployeeIds) {
                $q->where('is_active', true);
                if (! empty($assessedEmployeeIds)) {
                    $q->orWhereIn('id', $assessedEmployeeIds);
                }
            })
            ->when($departmentId, fn ($q) => $q->where('department_id', (int) $departmentId))
            ->orderBy('name');

        $employees = $employeesQuery->get();

        $rows = $employees->map(function ($emp) use ($assessmentsMap, $selectedPeriod) {
            $assessment = $assessmentsMap->get($emp->id);
            return (object) [
                'employee' => $emp,
                'department' => $emp->department,
                'supervisor' => $assessment?->supervisor ?? $emp->department?->supervisor,
                'period' => $selectedPeriod,
                'assessment' => $assessment,
                'status' => $assessment?->status ?? Assessment::STATUS_PENDING,
                'final_score' => $assessment?->final_score,
                'category' => $assessment?->category,
            ];
        });

        $completedRows = $rows->where('status', Assessment::STATUS_COMPLETED);
        $completedCount = $completedRows->count();
        $pendingCount = $rows->count() - $completedCount;
        $avgScore = $completedCount > 0 ? round((float) $completedRows->avg('final_score'), 1) : 0;

        // Akumulasi Evaluasi SPV (Anonim) untuk periode & departemen terpilih
        $activeTab = $request->query('tab', 'karyawan');
        $spvIndicators = SpvIndicator::orderBy('sort_order')->get();
        $spvEvaluationsBySpv = collect();
        if ($selectedPeriod) {
            $spvEvaluationsBySpv = SpvEvaluation::with(['supervisor', 'department', 'details'])
                ->where('period_id', $selectedPeriod->id)
                ->when($departmentId, fn ($q) => $q->where('department_id', (int) $departmentId))
                ->get()
                ->groupBy('supervisor_id');
        }

        $targetDepartments = $departments->when($departmentId, fn ($c) => $c->where('id', (int) $departmentId));
        $spvRows = collect();

        foreach ($targetDepartments as $dept) {
            $spv = $dept->supervisor;
            if (! $spv) {
                continue;
            }
            $evals = $spvEvaluationsBySpv->get($spv->id, collect());
            $count = $evals->count();
            $spvAvg = $count > 0 ? round((float) $evals->avg('final_score'), 1) : null;
            $spvCat = $spvAvg !== null ? KpiIndicator::categoryFromFinalScore($spvAvg) : null;

            $allDetails = $evals->flatMap->details;
            $indicatorStats = $spvIndicators->map(function ($ind) use ($allDetails) {
                $indRows = $allDetails->where('spv_indicator_id', $ind->id);
                return [
                    'name' => $ind->name,
                    'weight' => $ind->weight,
                    'avg_score' => $indRows->isNotEmpty() ? round((float) $indRows->avg('score'), 2) : 0,
                    'avg_converted' => $indRows->isNotEmpty() ? round((float) $indRows->avg('converted_score'), 1) : 0,
                ];
            })->values();

            $spvRows->push((object) [
                'supervisor' => $spv,
                'department' => $dept,
                'responses_count' => $count,
                'avg_score' => $spvAvg,
                'category' => $spvCat,
                'indicator_stats' => $indicatorStats,
                'anonymous_notes' => $evals->pluck('notes')->filter()->values(),
            ]);
        }

        $evaluatedSpvRows = $spvRows->where('responses_count', '>', 0);
        $spvAvgScore = $evaluatedSpvRows->isNotEmpty() ? round((float) $evaluatedSpvRows->avg('avg_score'), 1) : 0;

        return compact(
            'periods',
            'departments',
            'selectedPeriod',
            'selectedDepartment',
            'periodId',
            'departmentId',
            'activeTab',
            'rows',
            'completedCount',
            'pendingCount',
            'avgScore',
            'spvRows',
            'spvAvgScore'
        );
    }
}
