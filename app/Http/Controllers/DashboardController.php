<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\SpvEvaluation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activePeriod = AssessmentPeriod::where('status', AssessmentPeriod::STATUS_OPEN)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first();

        if ($user->role === User::ROLE_MANAGER_HRD) {
            return $this->managerDashboard($user, $activePeriod);
        }

        if ($user->role === User::ROLE_SUPERVISOR) {
            return $this->supervisorDashboard($user, $activePeriod);
        }

        if ($user->role === User::ROLE_KARYAWAN) {
            return $this->employeeDashboard($user, $activePeriod);
        }

        return $this->adminDashboard($user, $activePeriod);
    }

    private function adminDashboard(User $user, ?AssessmentPeriod $activePeriod): View
    {
        $totalEmployees = User::where('role', User::ROLE_KARYAWAN)->where('is_active', true)->count();
        $totalSupervisors = User::where('role', User::ROLE_SUPERVISOR)->where('is_active', true)->count();
        $totalDepartments = Department::where('is_active', true)->count();

        $completedCount = 0;
        $avgScore = 0;
        if ($activePeriod) {
            $completedQuery = Assessment::where('period_id', $activePeriod->id)
                ->where('status', Assessment::STATUS_COMPLETED);
            $completedCount = (clone $completedQuery)->count();
            $avgScore = round((float) ((clone $completedQuery)->avg('final_score') ?? 0), 1);
        }
        $pendingCount = max(0, $totalEmployees - $completedCount);

        $recentAssessments = Assessment::with(['employee', 'department', 'supervisor', 'period'])
            ->where('status', Assessment::STATUS_COMPLETED)
            ->latest('assessed_at')
            ->take(5)
            ->get();

        $departments = Department::with('supervisor')->where('is_active', true)->get()->map(function ($dept) use ($activePeriod) {
            $empCount = User::where('department_id', $dept->id)->where('role', User::ROLE_KARYAWAN)->where('is_active', true)->count();
            $doneCount = $activePeriod
                ? Assessment::where('period_id', $activePeriod->id)->where('department_id', $dept->id)->where('status', Assessment::STATUS_COMPLETED)->count()
                : 0;
            $dept->employee_count = $empCount;
            $dept->completed_count = $doneCount;
            $dept->progress = $empCount > 0 ? round(($doneCount / $empCount) * 100) : 0;
            return $dept;
        });

        [$chartLabels, $chartDatasets, $spvChartDatasets] = $this->buildDepartmentTrendCharts($departments);

        return view('dashboard.admin', compact(
            'user',
            'activePeriod',
            'totalEmployees',
            'totalSupervisors',
            'totalDepartments',
            'completedCount',
            'pendingCount',
            'avgScore',
            'recentAssessments',
            'departments',
            'chartLabels',
            'chartDatasets',
            'spvChartDatasets'
        ));
    }

    private function managerDashboard(User $user, ?AssessmentPeriod $activePeriod): View
    {
        $totalEmployees = User::where('role', User::ROLE_KARYAWAN)->where('is_active', true)->count();
        $periods = AssessmentPeriod::orderBy('year')->orderBy('month')->get();
        $latestPeriod = $activePeriod ?? AssessmentPeriod::where('status', AssessmentPeriod::STATUS_CLOSED)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first();

        $departments = Department::with('supervisor')->where('is_active', true)->get();

        $departmentStats = $departments->map(function ($dept) use ($latestPeriod) {
            $avg = $latestPeriod
                ? Assessment::where('period_id', $latestPeriod->id)
                    ->where('department_id', $dept->id)
                    ->where('status', Assessment::STATUS_COMPLETED)
                    ->avg('final_score')
                : Assessment::where('department_id', $dept->id)
                    ->where('status', Assessment::STATUS_COMPLETED)
                    ->avg('final_score');

            $empCount = User::where('department_id', $dept->id)
                ->where('role', User::ROLE_KARYAWAN)
                ->where('is_active', true)
                ->count();

            return [
                'id' => $dept->id,
                'name' => $dept->name,
                'code' => $dept->code,
                'supervisor' => $dept->supervisor?->name ?? 'Belum ditetapkan',
                'employee_count' => $empCount,
                'avg_score' => round((float) ($avg ?? 0), 1),
            ];
        });

        [$chartLabels, $chartDatasets, $spvChartDatasets] = $this->buildDepartmentTrendCharts($departments);

        $overallAvg = round((float) (Assessment::where('status', Assessment::STATUS_COMPLETED)->avg('final_score') ?? 0), 1);

        return view('dashboard.manager', compact(
            'user',
            'activePeriod',
            'latestPeriod',
            'totalEmployees',
            'overallAvg',
            'departmentStats',
            'chartLabels',
            'chartDatasets',
            'spvChartDatasets'
        ));
    }

    /**
     * Bangun dataset grafik garis bulanan untuk Performa Departemen dan Evaluasi Supervisor.
     */
    private function buildDepartmentTrendCharts($departments): array
    {
        $periods = AssessmentPeriod::orderBy('year')->orderBy('month')->get();
        $chartLabels = $periods->pluck('name')->values();

        $chartDatasets = $departments->map(function ($dept) use ($periods) {
            $data = $periods->map(function ($period) use ($dept) {
                $avg = Assessment::where('period_id', $period->id)
                    ->where('department_id', $dept->id)
                    ->where('status', Assessment::STATUS_COMPLETED)
                    ->avg('final_score');
                return $avg !== null ? round((float) $avg, 1) : null;
            });

            return [
                'department_id' => $dept->id,
                'label' => $dept->name,
                'data' => $data,
            ];
        })->values();

        $spvChartDatasets = $departments->map(function ($dept) use ($periods) {
            $data = $periods->map(function ($period) use ($dept) {
                $avg = SpvEvaluation::where('period_id', $period->id)
                    ->where('department_id', $dept->id)
                    ->avg('final_score');
                return $avg !== null ? round((float) $avg, 1) : null;
            });

            return [
                'department_id' => $dept->id,
                'label' => $dept->supervisor?->name ?? $dept->name,
                'data' => $data,
            ];
        })->values();

        return [$chartLabels, $chartDatasets, $spvChartDatasets];
    }

    private function supervisorDashboard(User $user, ?AssessmentPeriod $activePeriod): View
    {
        $department = $user->supervisedDepartment;
        $teamMembers = collect();
        $completedIds = collect();
        $avgScore = 0;

        if ($department) {
            $teamMembers = User::where('department_id', $department->id)
                ->where('role', User::ROLE_KARYAWAN)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            if ($activePeriod) {
                $assessments = Assessment::where('period_id', $activePeriod->id)
                    ->where('department_id', $department->id)
                    ->where('status', Assessment::STATUS_COMPLETED)
                    ->get();
                $completedIds = $assessments->pluck('employee_id');
                $avgScore = round((float) ($assessments->avg('final_score') ?? 0), 1);
            }
        }

        $pendingMembers = $teamMembers->reject(fn ($m) => $completedIds->contains($m->id));

        $periods = AssessmentPeriod::whereIn('status', [
                AssessmentPeriod::STATUS_OPEN,
                AssessmentPeriod::STATUS_CLOSED,
            ])
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $teamChartLabels = $periods->pluck('name')->values();
        $teamChartDatasets = collect();

        if ($department && $periods->isNotEmpty()) {
            $deptAssessments = Assessment::where('department_id', $department->id)
                ->whereIn('period_id', $periods->pluck('id'))
                ->where('status', Assessment::STATUS_COMPLETED)
                ->get()
                ->groupBy('employee_id');

            $teamChartDatasets = $teamMembers->map(function ($emp) use ($periods, $deptAssessments) {
                $empMap = $deptAssessments->get($emp->id, collect())->keyBy('period_id');
                $data = $periods->map(function ($period) use ($empMap) {
                    $a = $empMap->get($period->id);
                    return $a ? round((float) $a->final_score, 1) : null;
                });

                return [
                    'label' => $emp->name,
                    'data' => $data,
                ];
            })->values();
        }

        return view('dashboard.supervisor', compact(
            'user',
            'activePeriod',
            'department',
            'teamMembers',
            'completedIds',
            'pendingMembers',
            'avgScore',
            'teamChartLabels',
            'teamChartDatasets'
        ));
    }

    private function employeeDashboard(User $user, ?AssessmentPeriod $activePeriod): View
    {
        $history = Assessment::with(['period', 'supervisor'])
            ->where('employee_id', $user->id)
            ->where('status', Assessment::STATUS_COMPLETED)
            ->whereHas('period', fn ($q) => $q->where('status', AssessmentPeriod::STATUS_CLOSED))
            ->get()
            ->sortBy(fn ($a) => $a->period->year * 100 + $a->period->month)
            ->values();

        $latestAssessment = $history->last();

        return view('dashboard.employee', compact(
            'user',
            'activePeriod',
            'latestAssessment',
            'history'
        ));
    }
}
