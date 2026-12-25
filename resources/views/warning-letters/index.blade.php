@extends('layouts.app')
@section('title', 'Surat Peringatan (SP)')

@section('content')
  @php $user = auth()->user(); @endphp

  <div class="page-head">
    <div>
      <p class="page-eyebrow">KEDISIPLINAN & PEMBINAAN</p>
      <h1 class="page-title">Surat Peringatan (SP)</h1>
      <p class="page-subtitle">
        @if($user->role === 'karyawan')
          Daftar Surat Peringatan aktif milik Anda. SP otomatis hilang setelah masa berlakunya berakhir.
        @elseif($user->role === 'supervisor')
          Kelola Surat Peringatan untuk karyawan aktif di departemen Anda.
        @else
          Daftar seluruh Surat Peringatan aktif dari semua departemen.
        @endif
      </p>
    </div>
    @if($user->hasRole('supervisor'))
      <a href="{{ route('warning-letters.create') }}" class="btn btn-primary">+ Buat Surat Peringatan</a>
    @endif
  </div>

  <div class="card">
    @if(!$user->hasRole('karyawan'))
      <form method="GET" action="{{ route('warning-letters.index') }}" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px;">
        <div style="display: flex; gap: 8px; flex: 1 1 260px; min-width: 0;">
          <input type="text" name="search" value="{{ $search }}" class="form-control" style="flex: 1; min-width: 0;" placeholder="Cari nama atau Nomor ID karyawan...">
          <button type="submit" class="btn btn-primary" style="flex-shrink: 0;">Cari</button>
        </div>
        @if($user->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
          <select name="department_id" class="form-control" style="max-width: 220px;" onchange="this.form.submit()">
            <option value="">Semua Departemen</option>
            @foreach($departments as $dept)
              <option value="{{ $dept->id }}" {{ (string)$departmentId === (string)$dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
            @endforeach
          </select>
        @endif
      </form>
    @endif

    @if($warningLetters->isEmpty())
      <div class="empty-state">
        <p class="font-semibold">Tidak Ada Surat Peringatan Aktif</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">
          @if($user->role === 'karyawan')
            Anda tidak memiliki Surat Peringatan yang sedang berlaku.
          @else
            Belum ada Surat Peringatan aktif yang tercatat (SP yang kedaluwarsa otomatis dihapus).
          @endif
        </p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              @if($user->role !== 'karyawan')
                <th>Karyawan</th>
                <th>Departemen</th>
              @endif
              <th>Tingkat SP</th>
              <th>SPV Pemberi</th>
              <th>Tanggal Terbit</th>
              <th>Masa Berlaku</th>
              <th>Tanggal Berakhir</th>
              <th>Lampiran</th>
              <th>Catatan</th>
              @if($user->hasRole('super_admin', 'admin_hrd'))
                <th>Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @foreach($warningLetters as $sp)
              <tr>
                @if($user->role !== 'karyawan')
                  <td>
                    <div class="font-semibold">{{ $sp->employee?->name ?? '—' }}</div>
                    <div class="text-xs text-muted">{{ $sp->employee?->nik ?? '' }}</div>
                  </td>
                  <td>{{ $sp->department?->name ?? '—' }}</td>
                @endif
                <td>
                  <span class="badge" style="background: {{ $sp->level === 3 ? '#fee2e2' : ($sp->level === 2 ? '#fef3c7' : '#f3f4f6') }}; color: {{ $sp->level === 3 ? '#991b1b' : ($sp->level === 2 ? '#92400e' : '#374151') }};">
                    {{ $sp->level_label }}
                  </span>
                </td>
                <td>{{ $sp->supervisor?->name ?? '—' }}</td>
                <td>{{ $sp->issued_date->format('d/m/Y') }}</td>
                <td>{{ $sp->validity_months }} bulan</td>
                <td>{{ $sp->expired_date->format('d/m/Y') }}</td>
                <td>
                  <span class="text-xs font-semibold">{{ $sp->formatted_attachment }}</span>
                </td>
                <td style="max-width: 260px;">
                  <span class="text-xs">{{ $sp->notes ?: '—' }}</span>
                </td>
                @if($user->hasRole('super_admin', 'admin_hrd'))
                  <td>
                    <form action="{{ route('warning-letters.destroy', $sp) }}" method="POST" class="delete-sp-form">
                      @csrf
                      @method('DELETE')
                      <button type="button"
                              class="btn btn-danger btn-sm"
                              onclick="openDeleteSpModal(this.closest('form'), '{{ e($sp->level_label) }}', '{{ e($sp->employee?->name ?? 'karyawan ini') }}')">
                        Hapus
                      </button>
                    </form>
                  </td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  @if($user->hasRole('super_admin', 'admin_hrd'))
    <div id="deleteSpModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(34, 24, 18, 0.48); align-items: center; justify-content: center; padding: 16px;">
      <div class="card" style="max-width: 420px; width: 100%; margin: 0; box-shadow: 0 20px 45px rgba(0,0,0,0.2);">
        <p class="page-eyebrow" style="margin-bottom: 6px;">KONFIRMASI HAPUS</p>
        <h3 class="text-lg font-bold" style="margin-bottom: 8px;">Hapus Surat Peringatan?</h3>
        <p id="deleteSpModalMessage" class="text-sm text-muted" style="margin-bottom: 20px;"></p>
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
          <button type="button" class="btn btn-outline" onclick="closeDeleteSpModal()">Batal</button>
          <button type="button" class="btn btn-danger" onclick="confirmDeleteSp()">Ya, Hapus</button>
        </div>
      </div>
    </div>
  @endif
@endsection

@if($user->hasRole('super_admin', 'admin_hrd'))
  @push('scripts')
  <script>
    let pendingDeleteSpForm = null;

    function openDeleteSpModal(form, levelLabel, employeeName) {
      pendingDeleteSpForm = form;
      document.getElementById('deleteSpModalMessage').textContent =
        `Anda yakin ingin menghapus ${levelLabel} untuk ${employeeName}? Data yang dihapus tidak dapat dikembalikan.`;
      const modal = document.getElementById('deleteSpModal');
      modal.style.display = 'flex';
    }

    function closeDeleteSpModal() {
      pendingDeleteSpForm = null;
      document.getElementById('deleteSpModal').style.display = 'none';
    }

    function confirmDeleteSp() {
      if (pendingDeleteSpForm) {
        pendingDeleteSpForm.submit();
      }
    }

    document.getElementById('deleteSpModal')?.addEventListener('click', function (e) {
      if (e.target === this) closeDeleteSpModal();
    });
  </script>
  @endpush
@endif
