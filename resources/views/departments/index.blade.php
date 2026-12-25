@extends('layouts.app')
@section('title', 'Kelola Departemen')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DATA INDUK / DEPARTEMEN</p>
      <h1 class="page-title">Kelola Departemen</h1>
      <p class="page-subtitle">Tambahkan atau ubah departemen dan tetapkan satu SPV aktif untuk setiap departemen.</p>
    </div>
  </div>

  <div class="grid-sidebar-right">
    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 16px;">Daftar Departemen</h2>
      @if($departments->isEmpty())
        <div class="empty-state">
          <p class="font-semibold">Belum Ada Departemen</p>
          <p class="text-xs text-muted" style="margin-top: 4px;">Gunakan formulir di samping untuk menambahkan departemen baru dan menetapkan SPV aktif.</p>
        </div>
      @else
        <div class="table-responsive employee-desktop-table">
          <table class="data-table">
            <thead>
              <tr>
                <th>Departemen</th>
                <th>Kode</th>
                <th>Karyawan</th>
                <th>SPV Aktif</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($departments as $dept)
                <tr>
                  <td>
                    <a href="{{ route('departments.show', $dept) }}" class="font-bold" style="font-size: 14px; text-decoration: none;">{{ $dept->name }}</a>
                    @if(!$dept->is_active)
                      <span class="badge" style="margin-left: 6px; background: #fee2e2; color: #991b1b;">Nonaktif</span>
                    @endif
                  </td>
                  <td><span class="badge" style="background-color: var(--bg-dark); color: var(--text-light); border-color: var(--bg-dark);">{{ $dept->code }}</span></td>
                  <td><strong>{{ $dept->employees_count }}</strong> orang</td>
                  <td>
                    @if($dept->supervisor)
                      <strong>{{ $dept->supervisor->name }}</strong> <span class="text-xs text-muted">({{ $dept->supervisor->nik }})</span>
                    @else
                      <span class="badge badge-warning">Belum ada SPV</span>
                    @endif
                  </td>
                  <td>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                      <a href="{{ route('departments.show', $dept) }}" class="btn btn-primary btn-sm">Detail</a>
                      <a href="{{ route('departments.edit', $dept) }}" class="btn btn-outline btn-sm">Ubah</a>
                      <form action="{{ route('departments.destroy', $dept) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                                class="btn btn-danger btn-sm"
                                onclick="openDeleteDeptModal(this.closest('form'), '{{ e($dept->name) }}')">
                          Hapus
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="employee-mobile-list">
          @foreach($departments as $dept)
            <div class="employee-mobile-card" style="border-left: 4px solid var(--primary);">
              <div class="employee-mobile-head">
                <a href="{{ route('departments.show', $dept) }}" style="font-size: 16px; font-weight: 800; text-decoration: none; color: var(--text-dark);">{{ $dept->name }}</a>
                <span class="badge" style="background-color: var(--bg-dark); color: var(--text-light); border-color: var(--bg-dark);">{{ $dept->code }}</span>
              </div>
              <div class="employee-mobile-meta">
                <div class="employee-mobile-meta-item">
                  <p class="employee-mobile-meta-label">Karyawan</p>
                  <p class="employee-mobile-meta-value" style="font-weight: 700;">{{ $dept->employees_count }} orang</p>
                </div>
                <div class="employee-mobile-meta-item">
                  <p class="employee-mobile-meta-label">SPV Aktif</p>
                  <p class="employee-mobile-meta-value" style="font-weight: 700;">{{ $dept->supervisor?->name ?? 'Belum ada SPV' }}</p>
                </div>
              </div>
              <div class="employee-mobile-actions">
                <a href="{{ route('departments.show', $dept) }}" class="btn btn-primary btn-sm">Detail →</a>
                <a href="{{ route('departments.edit', $dept) }}" class="btn btn-outline btn-sm">Ubah</a>
                <form action="{{ route('departments.destroy', $dept) }}" method="POST">
                  @csrf
                  @method('DELETE')
                  <button type="button"
                          class="btn btn-danger btn-sm"
                          onclick="openDeleteDeptModal(this.closest('form'), '{{ e($dept->name) }}')">
                    Hapus
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>

    <div class="card dept-add-card">
      <h2 class="text-lg" style="margin-bottom: 14px;">+ Tambah Departemen</h2>
      <form action="{{ route('departments.store') }}" method="POST">
        @csrf
        <div class="form-group">
          <label class="form-label" for="name">Nama Departemen</label>
          <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: Produksi">
        </div>
        <div class="form-group">
          <label class="form-label" for="code">Kode Departemen (3 Huruf)</label>
          <input type="text" id="code" name="code" class="form-control" value="{{ old('code') }}" required placeholder="Contoh: PRD" maxlength="20" style="text-transform: uppercase;">
        </div>
        <div class="form-group">
          <label class="form-label" for="supervisor_id">SPV Aktif</label>
          <select id="supervisor_id" name="supervisor_id" class="form-control">
            <option value="">-- Pilih SPV (Opsional) --</option>
            @foreach($supervisors as $sup)
              <option value="{{ $sup->id }}" {{ (string) old('supervisor_id') === (string) $sup->id ? 'selected' : '' }}>
                {{ $sup->name }} ({{ $sup->nik }})
              </option>
            @endforeach
          </select>
          @if($supervisors->isEmpty())
            <p class="text-xs text-muted" style="margin-top: 4px;">Belum ada akun SPV. Buat akun SPV di menu <a href="{{ route('employees.create') }}" style="text-decoration: underline;">Tambah Karyawan</a>.</p>
          @endif
        </div>
        <button type="submit" class="btn btn-primary btn-block">Simpan Departemen</button>
      </form>
    </div>
  </div>

  <div id="deleteDeptModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(34, 24, 18, 0.48); align-items: center; justify-content: center; padding: 16px;">
    <div class="card" style="max-width: 420px; width: 100%; margin: 0; box-shadow: 0 20px 45px rgba(0,0,0,0.2);">
      <p class="page-eyebrow" style="margin-bottom: 6px;">KONFIRMASI HAPUS</p>
      <h3 class="text-lg font-bold" style="margin-bottom: 8px;">Hapus Departemen?</h3>
      <p id="deleteDeptModalMessage" class="text-sm text-muted" style="margin-bottom: 20px;"></p>
      <div style="display: flex; justify-content: flex-end; gap: 10px;">
        <button type="button" class="btn btn-outline" onclick="closeDeleteDeptModal()">Batal</button>
        <button type="button" class="btn btn-danger" onclick="confirmDeleteDept()">Ya, Hapus</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  let pendingDeleteDeptForm = null;

  function openDeleteDeptModal(form, deptName) {
    pendingDeleteDeptForm = form;
    document.getElementById('deleteDeptModalMessage').textContent =
      `Anda yakin ingin menghapus departemen "${deptName}"? Departemen hanya dapat dihapus jika belum memiliki karyawan atau riwayat penilaian.`;
    document.getElementById('deleteDeptModal').style.display = 'flex';
  }

  function closeDeleteDeptModal() {
    pendingDeleteDeptForm = null;
    document.getElementById('deleteDeptModal').style.display = 'none';
  }

  function confirmDeleteDept() {
    if (pendingDeleteDeptForm) {
      pendingDeleteDeptForm.submit();
    }
  }

  document.getElementById('deleteDeptModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeDeleteDeptModal();
  });
</script>
@endpush
