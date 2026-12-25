@extends('layouts.app')
@section('title', 'Beranda Karyawan')

@section('content')
  <section class="welcome-hero">
    <div class="welcome-hero-content">
      <span class="welcome-pill" style="background-color: var(--bg-dark); color: var(--text-light); border-color: var(--bg-dark);">
        <span class="status-dot {{ $activePeriod ? 'is-open' : '' }}"></span>
        {{ $user->department ? 'Departemen ' . $user->department->name : 'Belum Ada Departemen' }}
      </span>
      <h1 class="welcome-title">Selamat datang, {{ explode(' ', $user->name)[0] }}!</h1>
      <p class="welcome-desc">
        Lihat ringkasan hasil penilaian kinerja Anda dan berikan evaluasi untuk supervisor departemen Anda.
      </p>
      <div class="welcome-actions">
        <a href="{{ route('assessments.my-results') }}" class="btn btn-primary">Lihat Riwayat Lengkap →</a>
        <a href="{{ route('spv-evaluation.index') }}" class="btn btn-outline">Evaluasi Supervisor</a>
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
        <span class="stat-icon-lg" style="background-color: var(--warning-bg); color: var(--warning);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $latestAssessment ? number_format($latestAssessment->final_score, 1) : '—' }}</p>
          <p class="stat-label">Nilai Terakhir</p>
        </div>
      </div>
      <span class="stat-tag is-warning">{{ $latestAssessment?->category ?? '0–100' }}</span>
    </div>

    <div class="stat-card">
      <div class="stat-card-left">
        <span class="stat-icon-lg" style="background-color: var(--success-bg); color: var(--success);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </span>
        <div>
          <p class="stat-value" style="margin: 0;">{{ $history->count() }}</p>
          <p class="stat-label">Periode Selesai</p>
        </div>
      </div>
      <span class="stat-tag is-success">Riwayat</span>
    </div>
  </div>

  <div class="grid-sidebar-right">
    <div class="card">
      <h2 class="text-lg">Grafik Perkembangan Nilai (0–100)</h2>
      <p class="text-xs text-muted" style="margin-bottom: 16px;">Berdasarkan periode penilaian yang telah ditutup.</p>
      @if($history->isEmpty())
        <div class="empty-state">
          <p class="font-semibold">Belum Ada Riwayat Penilaian</p>
          <p class="text-xs text-muted" style="margin-top: 4px;">Nilai akan tampil di sini setelah periode penilaian Anda selesai dan ditutup.</p>
        </div>
      @else
        <div style="height: 250px;">
          <canvas id="employeeChart"></canvas>
        </div>
      @endif
    </div>

    <div class="card-dark">
      <div>
        <p class="card-label">HASIL TERAKHIR / DITUTUP</p>
        @if($latestAssessment)
          <p class="card-big-value">{{ number_format($latestAssessment->final_score, 1) }}</p>
          <p class="text-sm">{{ $latestAssessment->period->name }} · {{ $latestAssessment->category }}</p>
          <p class="text-xs" style="color: var(--text-accent); margin-top: 6px;">Penilai: {{ $latestAssessment->supervisor->name }}</p>
        @else
          <p class="card-big-value">—</p>
          <p class="text-sm">Belum ada hasil tersedia</p>
        @endif
      </div>
      @if($latestAssessment)
        <a href="{{ route('assessments.detail', $latestAssessment) }}" class="btn" style="background: #fcfaf6; color: #4b342c; margin-top: 20px;">Lihat Rincian →</a>
      @endif
    </div>
  </div>
@endsection

@push('scripts')
@if($history->isNotEmpty())
<script>
  const ctx = document.getElementById('employeeChart');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: @json($history->map(fn($a) => $a->period->name)->values()),
      datasets: [{
        label: 'Nilai Akhir',
        data: @json($history->map(fn($a) => $a->final_score)->values()),
        borderColor: '#4b342c',
        backgroundColor: '#dcb9a1',
        tension: 0.25,
        fill: false
      }]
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
