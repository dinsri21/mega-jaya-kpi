@extends('layouts.app')
@section('title', 'Data Karyawan')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DATA INDUK</p>
      <h1 class="page-title">Data Karyawan & Akun</h1>
      <p class="page-subtitle">Kelola identitas karyawan, role akses, departemen, dan SPV penilai otomatis.</p>
    </div>
    @if(auth()->user()->hasRole('super_admin', 'admin_hrd'))
      <a href="{{ route('employees.create') }}" class="btn btn-primary">+ Tambah Karyawan</a>
    @endif
  </div>

  <div class="card">
    <form method="GET" action="{{ route('employees.index') }}" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;">
      <input type="text" name="search" value="{{ $search }}" class="form-control" style="max-width: 280px;" placeholder="Cari nama, Nomor ID, atau email...">
      <select name="department_id" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
        <option value="">Semua Departemen</option>
        @foreach($departments as $dept)
          <option value="{{ $dept->id }}" {{ (string)$deptFilter === (string)$dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
        @endforeach
      </select>
      <select name="role" class="form-control" style="max-width: 180px;" onchange="this.form.submit()">
        <option value="">Semua Role</option>
        <option value="manager_hrd" {{ $roleFilter === 'manager_hrd' ? 'selected' : '' }}>Manager HRD</option>
        <option value="super_admin" {{ $roleFilter === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
        <option value="admin_hrd" {{ $roleFilter === 'admin_hrd' ? 'selected' : '' }}>Admin HRD</option>
        <option value="supervisor" {{ $roleFilter === 'supervisor' ? 'selected' : '' }}>SPV</option>
        <option value="karyawan" {{ $roleFilter === 'karyawan' ? 'selected' : '' }}>Karyawan</option>
      </select>
      <select name="status" class="form-control" style="max-width: 190px;" onchange="this.form.submit()">
        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Karyawan Aktif</option>
        <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif / Resign</option>
        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
      </select>
      <button type="submit" class="btn btn-outline">Cari</button>
    </form>

    @if($users->isEmpty())
      <div class="empty-state">
        <p class="font-semibold">Belum Ada Data Karyawan</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Silakan tambahkan data karyawan atau sesuaikan filter pencarian.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Karyawan</th>
              <th>Nomor ID</th>
              <th>Email</th>
              <th>Departemen</th>
              <th>SPV Penilai</th>
              <th>Role</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($users as $emp)
              <tr>
                <td>
                  <a href="{{ route('employees.show', $emp) }}" class="font-bold" style="text-decoration: underline;">{{ $emp->name }}</a>
                  @if(!$emp->is_active)
                    <span class="badge" style="margin-left: 6px; background: #fee2e2; color: #991b1b;">
                      Nonaktif{{ $emp->resigned_at ? ' (' . $emp->resigned_at->format('d/m/Y') . ')' : '' }}
                    </span>
                  @endif
                </td>
                <td>{{ $emp->nik }}</td>
                <td>{{ $emp->email }}</td>
                <td>{{ $emp->department?->name ?? '—' }}</td>
                <td>
                  @if($emp->role === 'karyawan')
                    {{ $emp->department?->supervisor?->name ?? 'Belum ditetapkan' }}
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td><span class="badge">{{ $emp->role_label }}</span></td>
                <td>
                  <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <a href="{{ route('employees.show', $emp) }}" class="btn btn-outline btn-sm">Detail</a>
                    @if(auth()->user()->hasRole('super_admin', 'admin_hrd') && (! $emp->isHighLevel() || auth()->user()->hasRole('super_admin')))
                      <a href="{{ route('employees.edit', $emp) }}" class="btn btn-outline btn-sm">Ubah</a>
                      @if(auth()->id() !== $emp->id)
                        @if($emp->is_active)
                          <form action="{{ route('employees.deactivate', $emp) }}" method="POST" onsubmit="return confirm('Nonaktifkan {{ $emp->name }} (resign)? Akun disembunyikan, namun riwayat penilaian tetap tersimpan.')">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm" style="border-color: #d97706; color: #b45309;">Nonaktifkan</button>
                          </form>
                        @endif
                        <form action="{{ route('employees.destroy', $emp) }}" method="POST" onsubmit="return confirm('HAPUS PERMANEN {{ $emp->name }}? Seluruh riwayat penilaian dan data terkait akan ikut terhapus permanen!')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm">Hapus Permanen</button>
                        </form>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if($users->hasPages())
        <div class="pagination-bar">
          <p class="text-xs text-muted">
            Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} data
          </p>
          <div class="pagination-links">
            @if($users->onFirstPage())
              <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">← Sebelumnya</span>
            @else
              <a href="{{ $users->previousPageUrl() }}" class="btn btn-outline btn-sm">← Sebelumnya</a>
            @endif

            @foreach($users->getUrlRange(1, $users->lastPage()) as $page => $url)
              @if($page === $users->currentPage())
                <span class="btn btn-primary btn-sm">{{ $page }}</span>
              @else
                <a href="{{ $url }}" class="btn btn-outline btn-sm">{{ $page }}</a>
              @endif
            @endforeach

            @if($users->hasMorePages())
              <a href="{{ $users->nextPageUrl() }}" class="btn btn-outline btn-sm">Selanjutnya →</a>
            @else
              <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Selanjutnya →</span>
            @endif
          </div>
        </div>
      @endif
    @endif
  </div>
@endsection
