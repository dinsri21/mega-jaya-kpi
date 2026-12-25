@extends('layouts.app')
@section('title', 'Persetujuan Akun')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">MANAJEMEN AKSES / PERSETUJUAN MANAGER HRD</p>
      <h1 class="page-title">Persetujuan Perubahan Akun</h1>
      <p class="page-subtitle">Permintaan pembuatan, pengubahan, atau penghapusan akun level Manager HRD, Super Admin, dan Admin HRD dari Super Admin.</p>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <h2 class="text-lg" style="margin-bottom: 16px;">Menunggu Persetujuan (ACC)</h2>
    @if($pendingRequests->isEmpty())
      <div class="empty-state">
        <p class="font-semibold">Tidak Ada Permintaan Menunggu</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Semua permintaan perubahan akun level tinggi telah diproses.</p>
      </div>
    @else
      <div class="table-responsive employee-desktop-table">
        <table class="data-table">
          <thead>
            <tr>
              <th>Aksi</th>
              <th>Detail Akun</th>
              <th>Role</th>
              <th>Diajukan Oleh</th>
              <th>Waktu</th>
              <th>Keputusan</th>
            </tr>
          </thead>
          <tbody>
            @foreach($pendingRequests as $req)
              @php $p = $req->payload ?? []; @endphp
              <tr>
                <td>
                  @if($req->action === 'create')
                    <span class="badge">Buat Baru</span>
                  @elseif($req->action === 'update')
                    <span class="badge">Ubah Data</span>
                  @else
                    <span class="badge badge-danger">Hapus</span>
                  @endif
                </td>
                <td>
                  <strong>{{ $p['name'] ?? $req->targetUser?->name ?? '-' }}</strong>
                  <div class="text-xs text-muted">
                    {{ $p['nik'] ?? $req->targetUser?->nik ?? 'Otomatis' }} · {{ $p['email'] ?? $req->targetUser?->email ?? '-' }}
                  </div>
                </td>
                <td><span class="badge">{{ \App\Models\User::ROLE_LABELS[$p['role'] ?? ''] ?? ($p['role'] ?? '-') }}</span></td>
                <td>{{ $req->requester?->name ?? '-' }}</td>
                <td class="text-xs text-muted">{{ $req->created_at->format('d M Y H:i') }}</td>
                <td>
                  <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <form action="{{ route('approvals.approve', $req) }}" method="POST">
                      @csrf
                      <button type="submit" class="btn btn-primary btn-sm">ACC / Setujui</button>
                    </form>
                    <form action="{{ route('approvals.reject', $req) }}" method="POST" onsubmit="return confirm('Tolak permintaan ini?')">
                      @csrf
                      <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="employee-mobile-list">
        @foreach($pendingRequests as $req)
          @php $p = $req->payload ?? []; @endphp
          <div class="employee-mobile-card">
            <div class="employee-mobile-head">
              <div>
                <p class="font-bold" style="font-size: 14px;">{{ $p['name'] ?? $req->targetUser?->name ?? '-' }}</p>
                <p class="text-xs text-muted">{{ $p['nik'] ?? $req->targetUser?->nik ?? 'Otomatis' }} · {{ $p['email'] ?? $req->targetUser?->email ?? '-' }}</p>
              </div>
              <span class="badge">{{ \App\Models\User::ROLE_LABELS[$p['role'] ?? ''] ?? ($p['role'] ?? '-') }}</span>
            </div>
            <div class="employee-mobile-meta">
              <div class="employee-mobile-meta-item">
                <p class="employee-mobile-meta-label">Aksi</p>
                <p class="employee-mobile-meta-value">{{ $req->action === 'create' ? 'Buat Baru' : ($req->action === 'update' ? 'Ubah Data' : 'Hapus') }}</p>
              </div>
              <div class="employee-mobile-meta-item">
                <p class="employee-mobile-meta-label">Diajukan Oleh</p>
                <p class="employee-mobile-meta-value">{{ $req->requester?->name ?? '-' }}</p>
              </div>
            </div>
            <div class="employee-mobile-actions">
              <form action="{{ route('approvals.approve', $req) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">ACC / Setujui</button>
              </form>
              <form action="{{ route('approvals.reject', $req) }}" method="POST" onsubmit="return confirm('Tolak permintaan ini?')">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 16px;">Riwayat Keputusan</h2>
    @if($historyRequests->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada riwayat keputusan persetujuan akun.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Aksi</th>
              <th>Akun</th>
              <th>Role</th>
              <th>Status</th>
              <th>Diproses Oleh</th>
              <th>Waktu</th>
            </tr>
          </thead>
          <tbody>
            @foreach($historyRequests as $req)
              @php $p = $req->payload ?? []; @endphp
              <tr>
                <td>{{ ucfirst($req->action) }}</td>
                <td>{{ $p['name'] ?? $req->targetUser?->name ?? '-' }}</td>
                <td>{{ \App\Models\User::ROLE_LABELS[$p['role'] ?? ''] ?? '-' }}</td>
                <td>
                  @if($req->status === 'approved')
                    <span class="badge" style="background: #dcfce7; color: #166534;">Disetujui</span>
                  @else
                    <span class="badge" style="background: #fee2e2; color: #991b1b;">Ditolak</span>
                  @endif
                </td>
                <td>{{ $req->reviewer?->name ?? '-' }}</td>
                <td class="text-xs text-muted">{{ $req->reviewed_at?->format('d M Y H:i') ?? '-' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection
