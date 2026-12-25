<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\SpvEvaluation;
use App\Models\User;
use App\Models\WarningLetter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::with('supervisor')
            ->withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $supervisors = User::where('role', User::ROLE_SUPERVISOR)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('departments.index', compact('departments', 'supervisors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'supervisor_id' => ['nullable', 'exists:users,id'],
        ]);

        $supervisor = null;
        if (! empty($validated['supervisor_id'])) {
            $supervisor = User::findOrFail($validated['supervisor_id']);
            if ($supervisor->role !== User::ROLE_SUPERVISOR) {
                return back()->withErrors(['supervisor_id' => 'Pengguna yang dipilih harus memiliki role SPV.'])->withInput();
            }

            // Pastikan 1 SPV hanya memegang 1 departemen aktif (PRD 5.3 & 7.2)
            Department::where('supervisor_id', $supervisor->id)->update(['supervisor_id' => null]);
        }

        $department = Department::create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'supervisor_id' => $supervisor?->id,
            'is_active' => true,
        ]);

        if ($supervisor) {
            $supervisor->update(['department_id' => $department->id]);
        }

        return redirect()->route('departments.index')
            ->with('status', "Departemen {$department->name} berhasil ditambahkan.");
    }

    public function edit(Department $department): View
    {
        $supervisors = User::where('role', User::ROLE_SUPERVISOR)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('departments.edit', compact('department', 'supervisors'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name,' . $department->id],
            'code' => ['required', 'string', 'max:20', 'unique:departments,code,' . $department->id],
            'supervisor_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $supervisor = null;
        if (! empty($validated['supervisor_id'])) {
            $supervisor = User::findOrFail($validated['supervisor_id']);
            if ($supervisor->role !== User::ROLE_SUPERVISOR) {
                return back()->withErrors(['supervisor_id' => 'Pengguna yang dipilih harus memiliki role SPV.']);
            }

            Department::where('supervisor_id', $supervisor->id)
                ->where('id', '!=', $department->id)
                ->update(['supervisor_id' => null]);
        }

        $department->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'supervisor_id' => $supervisor?->id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($supervisor) {
            $supervisor->update(['department_id' => $department->id]);
        }

        return redirect()->route('departments.index')
            ->with('status', "Departemen {$department->name} berhasil diperbarui.");
    }

    public function show(Department $department): View
    {
        $department->load('supervisor');
        $employees = User::where('department_id', $department->id)
            ->where('role', User::ROLE_KARYAWAN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $periods = AssessmentPeriod::orderBy('year')->orderBy('month')->get();

        $latestAssessments = Assessment::with('period')
            ->where('department_id', $department->id)
            ->where('status', Assessment::STATUS_COMPLETED)
            ->get()
            ->groupBy('employee_id');

        $employees->each(function ($emp) use ($latestAssessments) {
            $empAssessments = $latestAssessments->get($emp->id, collect())
                ->sortBy(fn ($a) => $a->period->year * 100 + $a->period->month);
            $emp->latest_assessment = $empAssessments->last();
        });

        $avgDepartmentScore = round((float) (
            Assessment::where('department_id', $department->id)
                ->where('status', Assessment::STATUS_COMPLETED)
                ->avg('final_score') ?? 0
        ), 1);

        $chartLabels = $periods->pluck('name')->values();
        $chartDatasets = $employees->map(function ($emp) use ($periods, $latestAssessments) {
            $empMap = $latestAssessments->get($emp->id, collect())->keyBy('period_id');
            $data = $periods->map(function ($period) use ($empMap) {
                $a = $empMap->get($period->id);
                return $a ? round((float) $a->final_score, 1) : null;
            });

            return [
                'label' => $emp->name,
                'data' => $data,
            ];
        })->values();

        return view('departments.show', compact(
            'department',
            'employees',
            'avgDepartmentScore',
            'chartLabels',
            'chartDatasets'
        ));
    }

    public function destroy(Department $department): RedirectResponse
    {
        if (User::where('department_id', $department->id)->exists()) {
            return back()->withErrors([
                'department' => "Departemen {$department->name} tidak dapat dihapus karena masih memiliki data karyawan/SPV.",
            ]);
        }

        $hasAssessments = Assessment::where('department_id', $department->id)->exists();
        $hasSpvEvals = SpvEvaluation::where('department_id', $department->id)->exists();
        $hasWarnings = WarningLetter::where('department_id', $department->id)->exists();

        if ($hasAssessments || $hasSpvEvals || $hasWarnings) {
            return back()->withErrors([
                'department' => "Departemen {$department->name} tidak dapat dihapus karena sudah memiliki riwayat penilaian/SP.",
            ]);
        }

        $name = $department->name;
        $department->delete();

        return redirect()->route('departments.index')
            ->with('status', "Departemen {$name} berhasil dihapus.");
    }
}
