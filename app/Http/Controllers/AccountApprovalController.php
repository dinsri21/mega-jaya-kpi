<?php

namespace App\Http\Controllers;

use App\Models\AccountChangeRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountApprovalController extends Controller
{
    public function index(): View
    {
        $pendingRequests = AccountChangeRequest::with(['requester', 'targetUser'])
            ->where('status', AccountChangeRequest::STATUS_PENDING)
            ->latest()
            ->get();

        $historyRequests = AccountChangeRequest::with(['requester', 'targetUser', 'reviewer'])
            ->where('status', '!=', AccountChangeRequest::STATUS_PENDING)
            ->latest('reviewed_at')
            ->take(20)
            ->get();

        return view('approvals.index', compact('pendingRequests', 'historyRequests'));
    }

    public function approve(Request $request, AccountChangeRequest $approval): RedirectResponse
    {
        if ($approval->status !== AccountChangeRequest::STATUS_PENDING) {
            return back()->withErrors(['error' => 'Permintaan ini sudah diproses sebelumnya.']);
        }

        $payload = $approval->payload ?? [];

        try {
            $tempAccount = null;

            DB::transaction(function () use ($approval, $payload, $request, &$tempAccount) {
                if ($approval->action === AccountChangeRequest::ACTION_CREATE) {
                    if (User::where('email', $payload['email'])->exists()) {
                        throw new \RuntimeException('Email sudah terdaftar pada pengguna lain.');
                    }

                    $dept = ! empty($payload['department_id']) ? Department::find($payload['department_id']) : null;
                    $nik = ! empty($payload['nik']) ? strtoupper(trim($payload['nik'])) : User::generateEmployeeId($dept, $payload['role']);
                    if (User::where('nik', $nik)->exists()) {
                        $nik = User::generateEmployeeId($dept, $payload['role']);
                    }

                    $tempPassword = 'password123';
                    $user = User::create([
                        'name' => $payload['name'],
                        'nik' => $nik,
                        'email' => $payload['email'],
                        'password' => Hash::make($tempPassword),
                        'must_change_password' => true,
                        'role' => $payload['role'],
                        'job_title' => User::defaultJobTitleForRole($payload['role']),
                        'department_id' => $payload['department_id'] ?? null,
                        'is_active' => true,
                    ]);

                    $tempAccount = [
                        'name' => $user->name,
                        'nik' => $user->nik,
                        'email' => $user->email,
                        'password' => $tempPassword,
                    ];
                } elseif ($approval->action === AccountChangeRequest::ACTION_UPDATE) {
                    $target = $approval->targetUser;
                    if (! $target) {
                        throw new \RuntimeException('Akun target sudah tidak ditemukan.');
                    }

                    $target->update([
                        'name' => $payload['name'],
                        'nik' => $payload['nik'],
                        'email' => $payload['email'],
                        'role' => $payload['role'],
                        'job_title' => User::defaultJobTitleForRole($payload['role']),
                        'department_id' => $payload['department_id'] ?? null,
                        'is_active' => (bool) ($payload['is_active'] ?? true),
                    ]);
                } elseif ($approval->action === AccountChangeRequest::ACTION_DELETE) {
                    $target = $approval->targetUser;
                    if ($target) {
                        Department::where('supervisor_id', $target->id)->update(['supervisor_id' => null]);
                        $target->delete();
                    }
                }

                $approval->update([
                    'status' => AccountChangeRequest::STATUS_APPROVED,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $request->input('review_note'),
                ]);
            });

            $redirect = redirect()->route('approvals.index')
                ->with('status', 'Permintaan perubahan akun berhasil disetujui (ACC) dan diterapkan.');

            if ($tempAccount) {
                $redirect->with('temp_account', $tempAccount);
            }

            return $redirect;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal memproses persetujuan: ' . $e->getMessage()]);
        }
    }

    public function reject(Request $request, AccountChangeRequest $approval): RedirectResponse
    {
        if ($approval->status !== AccountChangeRequest::STATUS_PENDING) {
            return back()->withErrors(['error' => 'Permintaan ini sudah diproses sebelumnya.']);
        }

        $approval->update([
            'status' => AccountChangeRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $request->input('review_note'),
        ]);

        return redirect()->route('approvals.index')
            ->with('status', 'Permintaan perubahan akun telah ditolak.');
    }
}
