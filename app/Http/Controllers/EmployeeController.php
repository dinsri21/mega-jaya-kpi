<?php

namespace App\Http\Controllers;

use App\Models\AccountChangeRequest;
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
            ->paginate(15)
            ->withQueryString();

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
            'role' => ['required', 'in:manager_hrd,super_admin,admin_hrd,supervisor,karyawan'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $actor = $request->user();
        $isHighLevelTarget = User::isHighLevelRole($validated['role']);

        if ($isHighLevelTarget && $actor->role !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['role' => 'Hanya Super Admin (dengan persetujuan Manager HRD) yang dapat membuat akun Manager HRD, Super Admin, atau Admin HRD.'])->withInput();
        }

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

        // Akun level tinggi (Manager HRD, Super Admin, Admin HRD) wajib ACC Manager HRD terlebih dahulu
        if ($isHighLevelTarget) {
            AccountChangeRequest::create([
                'requester_id' => $actor->id,
                'action' => AccountChangeRequest::ACTION_CREATE,
                'payload' => [
                    'name' => trim($validated['name']),
                    'nik' => $nik,
                    'email' => strtolower(trim($validated['email'])),
                    'role' => $validated['role'],
                    'department_id' => $departmentId,
                ],
                'status' => AccountChangeRequest::STATUS_PENDING,
            ]);

            $roleLabel = User::ROLE_LABELS[$validated['role']] ?? $validated['role'];

            return redirect()->route('employees.index')
                ->with('status', "Permintaan pembuatan akun {$validated['name']} ({$roleLabel}) telah dikirim ke Manager HRD untuk persetujuan (ACC).");
        }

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

    public function edit(Request $request, User $employee): View|RedirectResponse
    {
        if ($employee->isHighLevel() && $request->user()->role !== User::ROLE_SUPER_ADMIN) {
            return redirect()->route('employees.index')
                ->withErrors(['error' => 'Admin HRD tidak memiliki izin mengubah akun Manager HRD, Super Admin, atau Admin HRD lain.']);
        }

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
            'role' => ['required', 'in:manager_hrd,super_admin,admin_hrd,supervisor,karyawan'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $actor = $request->user();
        $isHighLevelFlow = $employee->isHighLevel() || User::isHighLevelRole($validated['role']);

        if ($isHighLevelFlow && $actor->role !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['role' => 'Hanya Super Admin (dengan persetujuan Manager HRD) yang dapat mengubah akun Manager HRD, Super Admin, atau Admin HRD.'])->withInput();
        }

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

        if ($isHighLevelFlow) {
            AccountChangeRequest::create([
                'requester_id' => $actor->id,
                'target_user_id' => $employee->id,
                'action' => AccountChangeRequest::ACTION_UPDATE,
                'payload' => [
                    'name' => trim($validated['name']),
                    'nik' => strtoupper(trim($validated['nik'])),
                    'email' => strtolower(trim($validated['email'])),
                    'role' => $validated['role'],
                    'department_id' => $departmentId,
                    'is_active' => $isActive,
                ],
                'status' => AccountChangeRequest::STATUS_PENDING,
            ]);

            return redirect()->route('employees.index')
                ->with('status', "Permintaan perubahan akun {$employee->name} telah dikirim ke Manager HRD untuk persetujuan (ACC).");
        }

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

        if ($employee->isHighLevel() && $request->user()->role !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['error' => 'Admin HRD tidak memiliki izin menonaktifkan akun Manager HRD, Super Admin, atau Admin HRD lain.']);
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
        $actor = $request->user();

        if ($actor->id === $employee->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($employee->isHighLevel()) {
            if ($actor->role !== User::ROLE_SUPER_ADMIN) {
                return back()->withErrors(['error' => 'Admin HRD tidak memiliki izin menghapus akun Manager HRD, Super Admin, atau Admin HRD lain.']);
            }

            AccountChangeRequest::create([
                'requester_id' => $actor->id,
                'target_user_id' => $employee->id,
                'action' => AccountChangeRequest::ACTION_DELETE,
                'payload' => [
                    'name' => $employee->name,
                    'nik' => $employee->nik,
                    'email' => $employee->email,
                    'role' => $employee->role,
                ],
                'status' => AccountChangeRequest::STATUS_PENDING,
            ]);

            return redirect()->route('employees.index')
                ->with('status', "Permintaan penghapusan akun {$employee->name} telah dikirim ke Manager HRD untuk persetujuan (ACC).");
        }

        // Jika supervisor dihapus dari departemen, lepaskan dari departemennya
        Department::where('supervisor_id', $employee->id)->update(['supervisor_id' => null]);

        $name = $employee->name;
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('status', "Data karyawan {$name} berhasil dihapus permanen beserta seluruh riwayatnya.");
    }
}
