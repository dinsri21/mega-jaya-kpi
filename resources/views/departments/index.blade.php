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
        <div class="table-responsive">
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
                  <td><a href="{{ route('departments.show', $dept) }}" class="font-bold" style="text-decoration: underline;">{{ $dept->name }}</a></td>
                  <td><span class="badge">{{ $dept->code }}</span></td>
                  <td>{{ $dept->employees_count }}</td>
                  <td>
                    @if($dept->supervisor)
                      {{ $dept->supervisor->name }} <span class="text-xs text-muted">({{ $dept->supervisor->nik }})</span>
                    @else
                      <span class="text-muted">Belum ada SPV</span>
                    @endif
                  </td>
                  <td>
                    <div style="display: flex; gap: 6px; align-items: center;">
                      <a href="{{ route('departments.show', $dept) }}" class="btn btn-outline btn-sm">Detail</a>
                      <a href="{{ route('departments.edit', $dept) }}" class="btn btn-outline btn-sm">Ubah</a>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <div class="card">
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
@endsection
