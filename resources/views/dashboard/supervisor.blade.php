@extends('layouts.app')
@section('title', 'Beranda SPV')

@section('content')
  <section class="welcome-hero">
    <div class="welcome-hero-content">
      <span class="welcome-pill">
        <span class="status-dot {{ $activePeriod ? 'is-open' : '' }}"></span>
        {{ $department?->name ?? 'BELUM ADA DEPARTEMEN' }}
      </span>
      <h1 class="welcome-title">Selamat datang, {{ explode(' ', $user->name)[0] }}!</h1>
      <p class="welcome-desc">
        Pantau status penilaian tim, selesaikan evaluasi anggota departemen, dan lihat hasil evaluasi kepemimpinan Anda.
      </p>
      <div class="welcome-actions">
        <a href="{{ route('assessments.team') }}" class="btn btn-primary">Penilaian Tim →</a>
        <a href="{{ route('spv-evaluation.results') }}" class="btn btn-outline">Hasil Evaluasi Supervisor</a>
        <span class="welcome-date-pill">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          {{ $activePeriod?->name ?? 'Periode belum terbuka' }}
        </span>
      </div>
    </div>

    @include('dashboard._hero-building')
  </section>

  @if(! $department)
    <div class="alert alert-warning">
      Anda belum ditetapkan sebagai SPV aktif pada departemen mana pun. Hubungi Super Admin.
    </div>
  @elseif(! $activePeriod)
    <div class="alert alert-warning">
      Saat ini belum ada periode penilaian yang berstatus <strong>Terbuka</strong>.
    </div>
  @endif

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $teamMembers->count() }}</p>
          <p class="stat-label">Anggota Tim</p>
        </div>
      </div>
      <span class="stat-tag">Tim</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--success-bg); color: var(--success);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0; color: var(--success);">{{ $completedIds->count() }}</p>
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
          <p class="stat-value" style="margin: 0; color: var(--warning);">{{ $pendingMembers->count() }}</p>
          <p class="stat-label">Belum Dinilai</p>
        </div>
      </div>
      <span class="stat-tag is-warning">Menunggu</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: #eedfd3;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $avgScore }}</p>
          <p class="stat-label">Rata-Rata Tim</p>
        </div>
      </div>
      <span class="stat-tag">0–100</span>
    </div>
  </div>

  @if($department)
    <div class="card" style="margin-bottom: 20px;">
      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 4px;">
        <h2 class="text-lg">Performa Karyawan per Bulan</h2>
        <a href="{{ route('assessments.team') }}" class="text-xs font-semibold" style="color: var(--primary); text-decoration: none;">Lihat Riwayat Penilaian</a>
      </div>
      <p class="text-xs text-muted" style="margin-bottom: 16px;">Tren nilai akhir KPI tiap karyawan di departemen {{ $department->name }} per periode bulanan (skala 0–100).</p>
      @if($teamChartLabels->isEmpty() || $teamChartDatasets->isEmpty())
        <div class="empty-state">
          <p class="text-sm text-muted">Belum ada data riwayat penilaian karyawan pada departemen ini.</p>
        </div>
      @else
        <div style="height: 270px;">
          <canvas id="teamTrendChart"></canvas>
        </div>
      @endif
    </div>
  @endif

  <div class="grid-sidebar-right">
    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 14px;">Pengingat: Belum Dinilai</h2>
      @if(! $activePeriod)
        <p class="text-sm text-muted">Tidak ada periode penilaian yang terbuka saat ini.</p>
      @elseif($pendingMembers->isEmpty())
        <div class="empty-state">
          <p class="font-semibold">Semua Anggota Tim Sudah Dinilai</p>
          <p class="text-xs text-muted" style="margin-top: 4px;">Anda tetap dapat melakukan koreksi nilai di menu Penilaian Tim selama periode masih terbuka.</p>
        </div>
      @else
        @foreach($pendingMembers as $member)
          <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--border-subtle);">
            <div>
              <p class="font-semibold">{{ $member->name }}</p>
              <p class="text-xs text-muted">{{ $member->nik }} · {{ $member->job_title }}</p>
            </div>
            <a href="{{ route('assessments.edit', [$activePeriod, $member]) }}" class="btn btn-outline btn-sm">Nilai →</a>
          </div>
        @endforeach
      @endif
    </div>

    <div class="card-dark">
      <div>
        <p class="card-label">PEDOMAN PENILAIAN</p>
        <p class="card-big-value" style="font-size: 36px;">5 Indikator</p>
        <p class="text-sm">Berikan skor 1–5 per indikator; nilai akhir skala 0–100 dihitung otomatis.</p>
      </div>
      <a href="{{ route('kpi.index') }}" class="btn" style="background: #fcfaf6; color: #4b342c; margin-top: 20px;">Lihat Bobot & Pedoman →</a>
    </div>
  </div>
@endsection

@if($department && $teamChartLabels->isNotEmpty() && $teamChartDatasets->isNotEmpty())
  @push('scripts')
  <script>
    const teamCtx = document.getElementById('teamTrendChart');
    const teamLabels = @json($teamChartLabels);
    const teamDatasets = @json($teamChartDatasets);
    const teamPalette = ['#4b342c', '#c78782', '#2e7d32', '#b45309', '#1d4ed8', '#7c3aed', '#0f766e', '#be123c'];

    if (teamCtx) {
      new Chart(teamCtx, {
        type: 'line',
        data: {
          labels: teamLabels,
          datasets: teamDatasets.map((ds, i) => ({
            label: ds.label,
            data: ds.data,
            borderColor: teamPalette[i % teamPalette.length],
            backgroundColor: teamPalette[i % teamPalette.length],
            tension: 0.25,
            spanGaps: true
          }))
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          scales: {
            y: { beginAtZero: true, max: 100 }
          }
        }
      });
    }
  </script>
  @endpush
@endif
