<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $deptFilter = trim((string) $request->query('department_id', ''));
        $statusFilter = trim((string) $request->query('status', 'active'));

        $users = User::with(['department.supervisor'])
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
            ->when($deptFilter !== '', fn ($q) => $q->where('department_id', $deptFilter))
            ->orderBy('name')
            ->get();

        $departments = Department::with('supervisor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('employees.index', compact('users', 'departments', 'search', 'roleFilter', 'deptFilter', 'statusFilter'));
    }

    public function create(): View
    {
        $departments = Department::with('supervisor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('employees.create', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:50', 'unique:users,nik'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin_hrd,manager_hrd,supervisor,karyawan'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $departmentId = ! empty($validated['department_id']) ? $validated['department_id'] : null;
        $dept = $departmentId ? Department::find($departmentId) : null;

        // PRD 6.3 & 7.2: Karyawan wajib masuk departemen yang memiliki SPV aktif
        if ($validated['role'] === User::ROLE_KARYAWAN) {
            if (! $departmentId) {
                return back()->withErrors(['department_id' => 'Departemen wajib dipilih untuk role Karyawan.'])->withInput();
            }
            if (! $dept || ! $dept->supervisor_id) {
                return back()->withErrors(['department_id' => 'Departemen tersebut belum memiliki SPV aktif. Tetapkan SPV di menu Kelola Departemen terlebih dahulu.'])->withInput();
            }
        }

        $nik = ! empty($validated['nik'])
            ? strtoupper(trim($validated['nik']))
            : User::generateEmployeeId($dept, $validated['role']);

        // Password default sementara untuk akun baru
        $tempPassword = 'password123';

        $user = User::create([
            'name' => trim($validated['name']),
            'nik' => $nik,
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($tempPassword),
            'must_change_password' => true,
            'role' => $validated['role'],
            'job_title' => User::defaultJobTitleForRole($validated['role']),
            'department_id' => $departmentId,
            'is_active' => true,
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Akun {$user->name} ({$user->nik}) berhasil dibuat.")
            ->with('temp_account', [
                'name' => $user->name,
                'nik' => $user->nik,
                'email' => $user->email,
                'password' => $tempPassword,
            ]);
    }

    public function show(User $employee): View
    {
        $employee->load(['department.supervisor']);
        $assessments = Assessment::with(['period', 'supervisor', 'details.indicator'])
            ->where('employee_id', $employee->id)
            ->where('status', Assessment::STATUS_COMPLETED)
            ->get()
            ->sortByDesc(fn ($a) => $a->period->year * 100 + $a->period->month);

        return view('employees.show', compact('employee', 'assessments'));
    }

    public function edit(User $employee): View
    {
        $departments = Department::with('supervisor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('employees.edit', compact('employee', 'departments'));
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:50', 'unique:users,nik,' . $employee->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $employee->id],
            'role' => ['required', 'in:admin_hrd,manager_hrd,supervisor,karyawan'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $departmentId = ! empty($validated['department_id']) ? $validated['department_id'] : null;

        if ($validated['role'] === User::ROLE_KARYAWAN) {
            if (! $departmentId) {
                return back()->withErrors(['department_id' => 'Departemen wajib dipilih untuk role Karyawan.'])->withInput();
            }
            $dept = Department::find($departmentId);
            if (! $dept || ! $dept->supervisor_id) {
                return back()->withErrors(['department_id' => 'Departemen tersebut belum memiliki SPV aktif.'])->withInput();
            }
        }

        $isActive = $request->boolean('is_active', true);

        $employee->update([
            'name' => trim($validated['name']),
            'nik' => strtoupper(trim($validated['nik'])),
            'email' => strtolower(trim($validated['email'])),
            'job_title' => User::defaultJobTitleForRole($validated['role']),
            'role' => $validated['role'],
            'department_id' => $departmentId,
            'is_active' => $isActive,
            'resigned_at' => $isActive ? null : ($employee->resigned_at ?? now()->toDateString()),
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Data {$employee->name} berhasil diperbarui.");
    }

    public function deactivate(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()->id === $employee->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'resigned_at' => ['nullable', 'date'],
        ]);

        // Jika supervisor dinonaktifkan, lepaskan dari departemennya
        Department::where('supervisor_id', $employee->id)->update(['supervisor_id' => null]);

        $employee->update([
            'is_active' => false,
            'resigned_at' => $validated['resigned_at'] ?? now()->toDateString(),
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Karyawan {$employee->name} telah dinonaktifkan (resign). Riwayat penilaian tetap tersimpan.");
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()->id === $employee->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        // Jika supervisor dihapus dari departemen, lepaskan dari departemennya
        Department::where('supervisor_id', $employee->id)->update(['supervisor_id' => null]);

        $name = $employee->name;
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('status', "Data karyawan {$name} berhasil dihapus permanen beserta seluruh riwayatnya.");
    }
}
