@extends('layouts.app')
@section('title', 'Tambah Karyawan')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DATA INDUK / TAMBAH KARYAWAN</p>
      <h1 class="page-title">Tambah Karyawan Baru</h1>
      <p class="page-subtitle">Sistem akan membuat akun login dan menghasilkan password sementara unik secara otomatis.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="btn btn-outline">← Kembali</a>
  </div>

  <div class="card" style="max-width: 680px;">
    <form action="{{ route('employees.store') }}" method="POST">
      @csrf

      <div class="form-group">
        <label class="form-label" for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: Aditya Pratama">
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="nik">Nomor ID (Opsional / Otomatis)</label>
          <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik') }}" placeholder="Otomatis 9 digit (misal: PRD482910)" maxlength="9" style="text-transform: uppercase;">
          <p class="text-xs text-muted" style="margin-top: 4px;">Kosongkan untuk generate otomatis 3 kode departemen + 6 angka unik.</p>
        </div>
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required placeholder="nama@megajaya.co.id">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="role">Role Pengguna</label>
        <select id="role" name="role" class="form-control" required onchange="syncSupervisorField()">
          <option value="karyawan" {{ old('role', 'karyawan') === 'karyawan' ? 'selected' : '' }}>Karyawan</option>
          <option value="supervisor" {{ old('role') === 'supervisor' ? 'selected' : '' }}>SPV</option>
          @if(auth()->user()->hasRole('super_admin'))
            <option value="admin_hrd" {{ old('role') === 'admin_hrd' ? 'selected' : '' }}>Admin HRD (Perlu ACC Manager HRD)</option>
            <option value="super_admin" {{ old('role') === 'super_admin' ? 'selected' : '' }}>Super Admin (Perlu ACC Manager HRD)</option>
            <option value="manager_hrd" {{ old('role') === 'manager_hrd' ? 'selected' : '' }}>Manager HRD (Perlu ACC Manager HRD)</option>
          @endif
        </select>
        @if(auth()->user()->hasRole('super_admin'))
          <p class="text-xs text-muted" style="margin-top: 4px;">Pembuatan akun Admin HRD, Super Admin, atau Manager HRD akan dikirim ke Manager HRD untuk persetujuan (ACC).</p>
        @endif
      </div>

      <div class="form-group" id="department-wrapper">
        <label class="form-label" for="department_id">Departemen</label>
        <select id="department_id" name="department_id" class="form-control" onchange="syncSupervisorField()">
          <option value="">-- Pilih Departemen --</option>
          @foreach($departments as $dept)
            <option value="{{ $dept->id }}"
                    data-supervisor="{{ $dept->supervisor?->name ?? '' }}"
                    {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
              {{ $dept->name }} ({{ $dept->code }}) {{ $dept->supervisor ? '' : '— [Belum ada SPV]' }}
            </option>
          @endforeach
        </select>
        <p class="text-xs text-muted" style="margin-top: 4px;">Departemen baru harus memiliki SPV aktif di menu Kelola Departemen sebelum digunakan untuk Karyawan.</p>
      </div>

      <!-- PRD 11.3: Kolom SPV Penilai otomatis untuk role Karyawan, disembunyikan untuk role lain -->
      <div class="form-group" id="supervisor-auto-wrapper">
        <label class="form-label" for="supervisor_preview">SPV Penilai (Otomatis)</label>
        <input type="text" id="supervisor_preview" class="form-control" readonly placeholder="Pilih departemen untuk menampilkan SPV Penilai">
      </div>

      <div style="display: flex; gap: 12px; margin-top: 24px;">
        <button type="submit" class="btn btn-primary">Simpan & Buat Akun</button>
        <a href="{{ route('employees.index') }}" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
<script>
  function syncSupervisorField() {
    const role = document.getElementById('role').value;
    const deptSelect = document.getElementById('department_id');
    const supWrapper = document.getElementById('supervisor-auto-wrapper');
    const supPreview = document.getElementById('supervisor_preview');

    if (role === 'karyawan') {
      supWrapper.classList.remove('hidden');
      const selectedOpt = deptSelect.options[deptSelect.selectedIndex];
      const supName = selectedOpt ? selectedOpt.getAttribute('data-supervisor') : '';
      supPreview.value = supName ? supName : (deptSelect.value ? 'Belum ada SPV aktif pada departemen ini' : '');
    } else {
      supWrapper.classList.add('hidden');
      supPreview.value = '';
    }
  }
  document.addEventListener('DOMContentLoaded', syncSupervisorField);
</script>
@endpush
