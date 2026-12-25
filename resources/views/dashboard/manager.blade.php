@extends('layouts.app')
@section('title', 'Dashboard Manager HRD')

@section('content')
  @php
    $pendingApprovals = \App\Models\AccountChangeRequest::where('status', 'pending')->count();
    $completionRate = ($totalEmployees > 0 && $activePeriod)
      ? round((\App\Models\Assessment::where('period_id', $activePeriod->id)->where('status', 'completed')->count() / $totalEmployees) * 100)
      : 0;
  @endphp

  <section class="welcome-hero">
    <div class="welcome-hero-content">
      <span class="welcome-pill">
        <span class="status-dot {{ $activePeriod ? 'is-open' : '' }}"></span>
        {{ $activePeriod ? 'Periode Penilaian Aktif' : 'Belum Ada Periode Terbuka' }}
      </span>
      <h1 class="welcome-title">Selamat datang, {{ explode(' ', $user->name)[0] }}!</h1>
      <p class="welcome-desc">
        Pantau performa karyawan, tren perkembangan setiap departemen, dan persetujuan akun level manajemen.
      </p>
      <div class="welcome-actions">
        <a href="{{ route('assessments.recap') }}" class="btn btn-primary">Lihat Laporan Lengkap →</a>
        <span class="welcome-date-pill">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          {{ $activePeriod?->name ?? ($latestPeriod?->name ?? 'Belum ada periode') }}
        </span>
      </div>
    </div>

    @include('dashboard._hero-building')
  </section>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $totalEmployees }}</p>
          <p class="stat-label">Total Karyawan Aktif</p>
        </div>
      </div>
      <span class="stat-tag">Aktif</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: #eedfd3;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $departmentStats->count() }}</p>
          <p class="stat-label">Departemen Aktif</p>
        </div>
      </div>
      <span class="stat-tag">Unit</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--success-bg); color: var(--success);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0; color: var(--success);">{{ $completionRate }}%</p>
          <p class="stat-label">Tingkat Penilaian</p>
        </div>
      </div>
      <span class="stat-tag is-success">Progres</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--warning-bg); color: var(--warning);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $overallAvg }}</p>
          <p class="stat-label">Rata-Rata Nilai KPI</p>
        </div>
      </div>
      <span class="stat-tag is-warning">0–100</span>
    </div>
  </div>

  <div class="grid-sidebar-right" style="margin-bottom: 20px;">
    <div class="card">
      <h2 class="text-lg">Performa Departemen per Bulan</h2>
      <p class="text-xs text-muted" style="margin-bottom: 16px;">Tren rata-rata nilai KPI tiap departemen per periode bulanan (skala 0–100).</p>
      @if($chartLabels->isEmpty())
        <div class="empty-state">
          <p class="text-sm text-muted">Belum ada riwayat periode penilaian.</p>
        </div>
      @else
        <div style="height: 270px;">
          <canvas id="deptTrendChart"></canvas>
        </div>
      @endif
    </div>

    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 14px;">
        <h2 class="text-lg">Aksi Cepat</h2>
        <a href="{{ route('approvals.index') }}" class="text-xs font-semibold" style="color: var(--primary); text-decoration: none; white-space: nowrap; flex-shrink: 0;">Lihat Semua</a>
      </div>
      <div class="action-list">
        <a href="{{ route('approvals.index') }}" class="action-item">
          <div class="action-item-left">
            <span class="action-icon {{ $pendingApprovals > 0 ? 'is-danger' : 'is-success' }}">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
            </span>
            <div>
              <p class="text-sm font-semibold">{{ $pendingApprovals }} permintaan ACC akun</p>
              <p class="text-xs text-muted">Akun manajemen dari Super Admin</p>
            </div>
          </div>
          <span class="text-muted">›</span>
        </a>

        <a href="{{ route('assessments.recap') }}" class="action-item">
          <div class="action-item-left">
            <span class="action-icon">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            </span>
            <div>
              <p class="text-sm font-semibold">Rekap & Unduh Laporan</p>
              <p class="text-xs text-muted">Unduh PDF & Excel hasil KPI</p>
            </div>
          </div>
          <span class="text-muted">›</span>
        </a>

        <a href="{{ route('warning-letters.index') }}" class="action-item">
          <div class="action-item-left">
            <span class="action-icon">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            <div>
              <p class="text-sm font-semibold">Surat Peringatan (SP)</p>
              <p class="text-xs text-muted">Pantau catatan SP departemen</p>
            </div>
          </div>
          <span class="text-muted">›</span>
        </a>
      </div>
    </div>
  </div>

  <div class="grid-sidebar-right" style="margin-bottom: 20px;">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h2 class="text-lg">Ringkasan Performa Departemen</h2>
        <span class="badge">{{ $departmentStats->count() }} Departemen</span>
      </div>
      @if($departmentStats->isEmpty())
        <p class="text-sm text-muted">Belum ada departemen terdaftar.</p>
      @else
        <div class="dept-mini-grid">
          @foreach($departmentStats as $d)
            <a href="{{ route('departments.show', $d['id']) }}" class="dept-mini-card">
              <p class="text-xs font-semibold text-muted">{{ $d['name'] }} ({{ $d['code'] }})</p>
              <p class="text-2xl font-bold" style="margin: 6px 0;">{{ $d['avg_score'] }}</p>
              <div class="progress-track">
                <div class="progress-fill" style="width: {{ min(100, $d['avg_score']) }}%;"></div>
              </div>
              <p class="text-xs text-muted" style="margin-top: 6px;">{{ $d['employee_count'] }} karyawan</p>
            </a>
          @endforeach
        </div>
      @endif
    </div>

    @include('dashboard._motivation-card', ['ctaUrl' => route('assessments.recap'), 'ctaLabel' => 'Lihat Rekap Lengkap →'])
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 4px;">
      <h2 class="text-lg">Evaluasi Supervisor per Bulan</h2>
      <a href="{{ route('assessments.recap', ['tab' => 'spv']) }}" class="text-xs font-semibold" style="color: var(--primary); text-decoration: none;">Lihat Rekap Supervisor</a>
    </div>
    <p class="text-xs text-muted" style="margin-bottom: 16px;">Tren rata-rata nilai evaluasi kepemimpinan supervisor tiap departemen per periode bulanan (skala 0–100).</p>
    @if($chartLabels->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada riwayat periode penilaian.</p>
      </div>
    @else
      <div style="height: 260px;">
        <canvas id="spvTrendChart"></canvas>
      </div>
    @endif
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 16px;">Daftar Departemen (Klik untuk Detail)</h2>
    @if($departmentStats->isEmpty())
      <div class="empty-state">
        <p class="text-sm text-muted">Belum ada departemen terdaftar.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Departemen</th>
              <th>Kode</th>
              <th>Supervisor Aktif</th>
              <th>Jumlah Karyawan</th>
              <th>Rata-Rata Nilai</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($departmentStats as $d)
              <tr>
                <td><a href="{{ route('departments.show', $d['id']) }}" class="font-bold" style="text-decoration: underline;">{{ $d['name'] }}</a></td>
                <td><span class="badge">{{ $d['code'] }}</span></td>
                <td>{{ $d['supervisor'] }}</td>
                <td>{{ $d['employee_count'] }} karyawan</td>
                <td><strong>{{ $d['avg_score'] }}</strong> / 100</td>
                <td><a href="{{ route('departments.show', $d['id']) }}" class="btn btn-outline btn-sm">Lihat Detail →</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection

@push('scripts')
@if($departmentStats->isNotEmpty())
<script>
  const trendCtx = document.getElementById('deptTrendChart');
  const chartLabels = @json($chartLabels);
  const chartDatasets = @json($chartDatasets);
  const spvChartDatasets = @json($spvChartDatasets);
  const palette = ['#4b342c', '#c78782', '#2e7d32', '#b45309', '#1d4ed8', '#7c3aed'];

  function buildLineChartOptions() {
    return {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      scales: {
        y: { beginAtZero: true, max: 100 }
      }
    };
  }

  function mapLineDatasets(datasets) {
    return datasets.map((ds, i) => ({
      label: ds.label,
      data: ds.data,
      borderColor: palette[i % palette.length],
      backgroundColor: palette[i % palette.length],
      tension: 0.25,
      spanGaps: true
    }));
  }

  if (trendCtx && chartLabels.length > 0) {
    new Chart(trendCtx, {
      type: 'line',
      data: {
        labels: chartLabels,
        datasets: mapLineDatasets(chartDatasets)
      },
      options: buildLineChartOptions()
    });
  }

  const spvTrendCtx = document.getElementById('spvTrendChart');
  if (spvTrendCtx && chartLabels.length > 0) {
    new Chart(spvTrendCtx, {
      type: 'line',
      data: {
        labels: chartLabels,
        datasets: mapLineDatasets(spvChartDatasets)
      },
      options: buildLineChartOptions()
    });
  }
</script>
@endif
@endpush
