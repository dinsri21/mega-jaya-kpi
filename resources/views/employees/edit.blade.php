@extends('layouts.app')
@section('title', 'Ubah Data Karyawan')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DATA INDUK / UBAH KARYAWAN</p>
      <h1 class="page-title">Ubah Data: {{ $employee->name }}</h1>
    </div>
    <a href="{{ route('employees.index') }}" class="btn btn-outline">← Kembali</a>
  </div>

  <div class="card" style="max-width: 680px;">
    <form action="{{ route('employees.update', $employee) }}" method="POST">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label class="form-label" for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="nik">Nomor ID</label>
          <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik', $employee->nik) }}" required style="text-transform: uppercase;">
        </div>
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="role">Role Pengguna</label>
        <select id="role" name="role" class="form-control" required onchange="syncSupervisorField()">
          <option value="karyawan" {{ old('role', $employee->role) === 'karyawan' ? 'selected' : '' }}>Karyawan</option>
          <option value="supervisor" {{ old('role', $employee->role) === 'supervisor' ? 'selected' : '' }}>SPV</option>
          @if(auth()->user()->hasRole('super_admin'))
            <option value="admin_hrd" {{ old('role', $employee->role) === 'admin_hrd' ? 'selected' : '' }}>Admin HRD (Perlu ACC Manager HRD)</option>
            <option value="super_admin" {{ old('role', $employee->role) === 'super_admin' ? 'selected' : '' }}>Super Admin (Perlu ACC Manager HRD)</option>
            <option value="manager_hrd" {{ old('role', $employee->role) === 'manager_hrd' ? 'selected' : '' }}>Manager HRD (Perlu ACC Manager HRD)</option>
          @endif
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="department_id">Departemen</label>
        <select id="department_id" name="department_id" class="form-control" onchange="syncSupervisorField()">
          <option value="">-- Pilih Departemen --</option>
          @foreach($departments as $dept)
            <option value="{{ $dept->id }}"
                    data-supervisor="{{ $dept->supervisor?->name ?? '' }}"
                    {{ (string) old('department_id', $employee->department_id) === (string) $dept->id ? 'selected' : '' }}>
              {{ $dept->name }} ({{ $dept->code }})
            </option>
          @endforeach
        </select>
      </div>

      <div class="form-group" id="supervisor-auto-wrapper">
        <label class="form-label" for="supervisor_preview">SPV Penilai (Otomatis)</label>
        <input type="text" id="supervisor_preview" class="form-control" readonly>
      </div>

      <div class="form-group">
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $employee->is_active) ? 'checked' : '' }}>
          <span class="text-sm font-semibold">Akun Aktif</span>
        </label>
      </div>

      <div style="display: flex; gap: 12px; margin-top: 24px;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
      supPreview.value = supName ? supName : (deptSelect.value ? 'Belum ada SPV aktif' : '');
    } else {
      supWrapper.classList.add('hidden');
      supPreview.value = '';
    }
  }
  document.addEventListener('DOMContentLoaded', syncSupervisorField);
</script>
@endpush
