@extends('layouts.app')
@section('title', 'Detail Departemen: ' . $department->name)

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">DETAIL DEPARTEMEN · {{ $department->code }}</p>
      <h1 class="page-title">{{ $department->name }}</h1>
      <p class="page-subtitle">SPV Aktif: <strong>{{ $department->supervisor?->name ?? 'Belum ditetapkan' }}</strong></p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline">← Kembali ke Dashboard</a>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <p class="text-xs text-muted">Jumlah Karyawan</p>
      <p class="stat-value">{{ $employees->count() }}</p>
      <p class="text-xs text-muted">Karyawan aktif</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">Rata-Rata Nilai Departemen</p>
      <p class="stat-value">{{ $avgDepartmentScore }}</p>
      <p class="text-xs text-muted">Skala 0–100</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">SPV Penilai</p>
      <p class="stat-value" style="font-size: 20px;">{{ $department->supervisor?->name ?? '—' }}</p>
      <p class="text-xs text-muted">Penanggung jawab departemen</p>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <h2 class="text-lg">Grafik Perkembangan Nilai Karyawan per Periode Bulanan</h2>
    <p class="text-xs text-muted" style="margin-bottom: 16px;">Skala nilai 0–100 berdasarkan riwayat penilaian tersimpan.</p>
    @if($chartLabels->isEmpty() || $employees->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada data riwayat penilaian untuk ditampilkan pada grafik.</p>
      </div>
    @else
      <div style="height: 300px;">
        <canvas id="deptEmployeesTrendChart"></canvas>
      </div>
    @endif
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 16px;">Daftar Karyawan (Klik Nama untuk Detail Hasil Penilaian)</h2>
    @if($employees->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada karyawan pada departemen ini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Karyawan</th>
              <th>Nomor ID</th>
              <th>Nilai Terakhir</th>
              <th>Kategori</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($employees as $emp)
              <tr>
                <td>
                  <a href="{{ route('employees.show', $emp) }}" class="font-bold" style="text-decoration: underline;">{{ $emp->name }}</a>
                </td>
                <td>{{ $emp->nik }}</td>
                <td>
                  @if($emp->latest_assessment)
                    <strong>{{ number_format($emp->latest_assessment->final_score, 1) }}</strong> / 100
                    <span class="text-xs text-muted">({{ $emp->latest_assessment->period->name }})</span>
                  @else
                    <span class="text-muted">Belum ada nilai</span>
                  @endif
                </td>
                <td>
                  @if($emp->latest_assessment)
                    <span class="badge">{{ $emp->latest_assessment->category }}</span>
                  @else
                    —
                  @endif
                </td>
                <td>
                  @if($emp->latest_assessment)
                    <a href="{{ route('assessments.detail', $emp->latest_assessment) }}" class="btn btn-outline btn-sm">Lihat Hasil →</a>
                  @else
                    <a href="{{ route('employees.show', $emp) }}" class="btn btn-outline btn-sm">Profil →</a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection

@push('scripts')
@if($chartLabels->isNotEmpty() && $employees->isNotEmpty())
<script>
  const ctx = document.getElementById('deptEmployeesTrendChart');
  const labels = @json($chartLabels);
  const datasets = @json($chartDatasets);
  const palette = ['#4b342c', '#c78782', '#2e7d32', '#b45309', '#1d4ed8', '#7c3aed', '#0d9488'];

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: datasets.map((ds, i) => ({
        label: ds.label,
        data: ds.data,
        borderColor: palette[i % palette.length],
        backgroundColor: palette[i % palette.length],
        tension: 0.25,
        spanGaps: true
      }))
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, max: 100 } }
    }
  });
</script>
@endif
@endpush
