@extends('layouts.app')
@section('title', 'Detail Karyawan')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">PROFIL & RIWAYAT PENILAIAN</p>
      <h1 class="page-title">{{ $employee->name }}</h1>
      <p class="page-subtitle">Nomor ID: {{ $employee->nik }} · {{ $employee->department?->name ?? 'Tanpa Departemen' }}</p>
    </div>
    <a href="{{ url()->previous() }}" class="btn btn-outline">← Kembali</a>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <p class="text-xs text-muted">Email</p>
      <p class="font-semibold" style="margin-top: 6px;">{{ $employee->email }}</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">Role Sistem</p>
      <p class="font-semibold" style="margin-top: 6px;">{{ $employee->role_label }}</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">SPV Penilai Saat Ini</p>
      <p class="font-semibold" style="margin-top: 6px;">{{ $employee->department?->supervisor?->name ?? '—' }}</p>
    </div>
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 16px;">Riwayat Penilaian Kinerja</h2>
    @if($assessments->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada riwayat penilaian untuk karyawan ini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Periode</th>
              <th>SPV Penilai</th>
              <th>Nilai Akhir (0–100)</th>
              <th>Kategori</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($assessments as $a)
              <tr>
                <td><strong>{{ $a->period->name }}</strong></td>
                <td>{{ $a->supervisor->name }}</td>
                <td><strong>{{ number_format($a->final_score, 1) }}</strong> / 100</td>
                <td><span class="badge">{{ $a->category }}</span></td>
                <td><a href="{{ route('assessments.detail', $a) }}" class="btn btn-outline btn-sm">Lihat Rincian →</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection
