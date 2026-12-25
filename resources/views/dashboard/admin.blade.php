@extends('layouts.app')
@section('title', 'Beranda ' . $user->role_label)

@section('content')
  <section class="welcome-hero">
    <div class="welcome-hero-content">
      <span class="welcome-pill">
        <span class="status-dot {{ $activePeriod ? 'is-open' : '' }}"></span>
        {{ $activePeriod ? 'Periode Penilaian Aktif' : 'RINGKASAN ' . strtoupper($user->role_label) }}
      </span>
      <h1 class="welcome-title">Selamat datang, {{ explode(' ', $user->name)[0] }}!</h1>
      <p class="welcome-desc">
        Pantau progres penilaian kinerja, kelola data induk karyawan, dan pastikan evaluasi berjalan tepat waktu.
      </p>
      <div class="welcome-actions">
        @if($user->hasRole('super_admin'))
          <a href="{{ route('periods.index') }}" class="btn btn-primary">Kelola Periode →</a>
          <a href="{{ route('departments.index') }}" class="btn btn-outline">Kelola Departemen</a>
        @else
          <a href="{{ route('employees.index') }}" class="btn btn-primary">Kelola Karyawan →</a>
          <a href="{{ route('assessments.recap') }}" class="btn btn-outline">Lihat Rekap</a>
        @endif
        <span class="welcome-date-pill">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          {{ $activePeriod?->name ?? 'Belum ada periode terbuka' }}
        </span>
      </div>
    </div>

    @include('dashboard._hero-building')
  </section>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: #eedfd3;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6"/><path d="M23 11h-6"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $totalSupervisors }}</p>
          <p class="stat-label">SPV / Departemen</p>
        </div>
      </div>
      <span class="stat-tag">{{ $totalDepartments }} Dept</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $totalEmployees }}</p>
          <p class="stat-label">Karyawan Aktif</p>
        </div>
      </div>
      <span class="stat-tag">Aktif</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--success-bg); color: var(--success);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0; color: var(--success);">{{ $completedCount }}</p>
          <p class="stat-label">Sudah Dinilai</p>
        </div>
      </div>
      <span class="stat-tag is-success">Selesai</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--warning-bg); color: var(--warning);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0; color: var(--warning);">{{ $pendingCount }}</p>
          <p class="stat-label">Belum Dinilai</p>
        </div>
      </div>
      <span class="stat-tag is-warning">Menunggu</span>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 4px;">
      <h2 class="text-lg">Performa Departemen per Bulan</h2>
      <a href="{{ route('assessments.recap') }}" class="text-xs font-semibold" style="color: var(--primary); text-decoration: none;">Lihat Rekap</a>
    </div>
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

  <div class="grid-sidebar-right">
    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 16px;">Progres Penilaian per Departemen</h2>
      @forelse($departments as $dept)
        <div style="margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
            <a href="{{ route('departments.show', $dept) }}" class="font-semibold">{{ $dept->name }}</a>
            <span>{{ $dept->completed_count }} / {{ $dept->employee_count }} ({{ $dept->progress }}%)</span>
          </div>
          <div class="progress-track">
            <div class="progress-fill" style="width: {{ $dept->progress }}%;"></div>
          </div>
        </div>
      @empty
        <p class="text-sm text-muted">Belum ada departemen terdaftar. Tambahkan di menu <a href="{{ route('departments.index') }}" style="text-decoration: underline;">Kelola Departemen</a>.</p>
      @endforelse
    </div>

    <div class="card-dark">
      <div>
        <p class="card-label">CAKUPAN PENILAIAN</p>
        @php $pct = $totalEmployees > 0 ? round(($completedCount / $totalEmployees) * 100) : 0; @endphp
        <p class="card-big-value">{{ $pct }}%</p>
        <p class="text-sm">{{ $completedCount }} dari {{ $totalEmployees }} karyawan selesai dinilai</p>
      </div>
      <a href="{{ route('assessments.recap') }}" class="btn" style="background: #fcfaf6; color: #4b342c; margin-top: 20px;">Lihat Rekap Penilaian →</a>
    </div>
  </div>

  <div class="card" style="margin-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h2 class="text-lg">Penilaian Terbaru</h2>
      <a href="{{ route('assessments.recap') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
    @if($recentAssessments->isEmpty())
      <div class="empty-state">
        <p class="font-semibold">Belum Ada Penilaian Tersimpan</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Penilaian akan muncul setelah Supervisor menyelesaikan evaluasi karyawan.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Departemen</th>
              <th>Periode</th>
              <th>Supervisor</th>
              <th>Nilai Akhir</th>
              <th>Kategori</th>
            </tr>
          </thead>
          <tbody>
            @foreach($recentAssessments as $a)
              <tr>
                <td><strong>{{ $a->employee->name }}</strong></td>
                <td>{{ $a->department->name }}</td>
                <td>{{ $a->period->name }}</td>
                <td>{{ $a->supervisor->name }}</td>
                <td><strong>{{ number_format($a->final_score, 1) }}</strong> / 100</td>
                <td><span class="badge">{{ $a->category }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection

@if($departments->isNotEmpty() && $chartLabels->isNotEmpty())
  @push('scripts')
  <script>
    const chartLabels = @json($chartLabels);
    const chartDatasets = @json($chartDatasets);
    const spvChartDatasets = @json($spvChartDatasets);
    const palette = ['#4b342c', '#c78782', '#2e7d32', '#b45309', '#1d4ed8', '#7c3aed'];

    function buildAdminLineChartOptions() {
      return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: { beginAtZero: true, max: 100 }
        }
      };
    }

    function mapAdminLineDatasets(datasets) {
      return datasets.map((ds, i) => ({
        label: ds.label,
        data: ds.data,
        borderColor: palette[i % palette.length],
        backgroundColor: palette[i % palette.length],
        tension: 0.25,
        spanGaps: true
      }));
    }

    const deptCtx = document.getElementById('deptTrendChart');
    if (deptCtx) {
      new Chart(deptCtx, {
        type: 'line',
        data: { labels: chartLabels, datasets: mapAdminLineDatasets(chartDatasets) },
        options: buildAdminLineChartOptions()
      });
    }

    const spvCtx = document.getElementById('spvTrendChart');
    if (spvCtx) {
      new Chart(spvCtx, {
        type: 'line',
        data: { labels: chartLabels, datasets: mapAdminLineDatasets(spvChartDatasets) },
        options: buildAdminLineChartOptions()
      });
    }
  </script>
  @endpush
@endif