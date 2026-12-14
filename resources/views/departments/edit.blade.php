@extends('layouts.app')
@section('title', 'Ubah Departemen: ' . $department->name)

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DATA INDUK / UBAH DEPARTEMEN</p>
      <h1 class="page-title">Ubah Departemen: {{ $department->name }}</h1>
    </div>
    <a href="{{ route('departments.index') }}" class="btn btn-outline">← Kembali</a>
  </div>

  <div class="card" style="max-width: 560px;">
    <form action="{{ route('departments.update', $department) }}" method="POST">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label class="form-label" for="name">Nama Departemen</label>
        <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $department->name) }}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="code">Kode Departemen (3 Huruf)</label>
        <input type="text" id="code" name="code" class="form-control" value="{{ old('code', $department->code) }}" maxlength="20" style="text-transform: uppercase;" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="supervisor_id">SPV Aktif</label>
        <select id="supervisor_id" name="supervisor_id" class="form-control">
          <option value="">-- Belum Ada SPV --</option>
          @foreach($supervisors as $sup)
            <option value="{{ $sup->id }}" {{ (string) old('supervisor_id', $department->supervisor_id) === (string) $sup->id ? 'selected' : '' }}>
              {{ $sup->name }} ({{ $sup->nik }})
            </option>
          @endforeach
        </select>
      </div>

      <div style="display: flex; gap: 12px; margin-top: 24px;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="{{ route('departments.index') }}" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
@endsection
