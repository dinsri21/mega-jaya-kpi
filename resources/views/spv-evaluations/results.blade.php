@extends('layouts.app')
@section('title', 'Hasil Evaluasi SPV')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">HASIL EVALUASI TIM (ANONIM)</p>
      <h1 class="page-title">Hasil Evaluasi SPV</h1>
      <p class="page-subtitle">Ringkasan hasil evaluasi kepemimpinan dari anggota tim Anda secara anonim.</p>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <form method="GET" action="{{ route('spv-evaluation.results') }}" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
      <label class="form-label" for="period_id" style="margin-bottom: 0;">Pilih Periode:</label>
      <select id="period_id" name="period_id" class="form-control" style="max-width: 240px;" onchange="this.form.submit()">
        @foreach($periods as $p)
          <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
            {{ $p->name }} ({{ ucfirst($p->status) }})
          </option>
        @endforeach
      </select>
    </form>
  </div>

  @if(! $selectedPeriod || $totalResponses === 0)
    <div class="card">
      <div class="empty-state">
        <p class="font-semibold">Belum Ada Hasil Evaluasi</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Belum ada evaluasi anonim yang masuk untuk periode yang dipilih.</p>
      </div>
    </div>
  @else
    <div class="stats-grid" style="margin-bottom: 20px;">
      <div class="stat-card">
        <p class="text-xs text-muted">Nilai Akhir Rata-Rata</p>
        <p class="stat-value">{{ number_format($avgFinalScore, 1) }}</p>
        <p class="text-xs text-muted">Skala 0–100</p>
      </div>
      <div class="stat-card">
        <p class="text-xs text-muted">Kategori Kinerja SPV</p>
        <p class="stat-value" style="font-size: 22px;">{{ $category }}</p>
        <p class="text-xs text-muted">Periode {{ $selectedPeriod->name }}</p>
      </div>
      <div class="stat-card">
        <p class="text-xs text-muted">Jumlah Penilai</p>
        <p class="stat-value">{{ $totalResponses }}</p>
        <p class="text-xs text-muted">Responden Anonim</p>
      </div>
    </div>

    <div class="card" style="margin-bottom: 20px;">
      <h2 class="text-lg" style="margin-bottom: 16px;">Rincian Rata-Rata per Indikator SPV</h2>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Indikator</th>
              <th>Bobot</th>
              <th>Rata-Rata Skor (1–5)</th>
              <th>Rata-Rata Nilai (0–100)</th>
            </tr>
          </thead>
          <tbody>
            @foreach($indicatorStats as $stat)
              <tr>
                <td>
                  <p class="font-semibold">{{ $stat['indicator']->name }}</p>
                  <p class="text-xs text-muted">{{ $stat['indicator']->description }}</p>
                </td>
                <td><span class="badge">{{ $stat['indicator']->weight }}%</span></td>
                <td><strong>{{ number_format($stat['avg_score'], 2) }}</strong> / 5</td>
                <td><strong>{{ number_format($stat['avg_converted'], 1) }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 14px;">Masukan & Catatan Anonim</h2>
      @if($anonymousNotes->isEmpty())
        <p class="text-sm text-muted">Tidak ada catatan tambahan dari responden pada periode ini.</p>
      @else
        <div style="display: flex; flex-direction: column; gap: 10px;">
          @foreach($anonymousNotes as $note)
            <div style="padding: 12px 14px; border: 1px solid var(--border-subtle); border-radius: 8px; background: #faf9f6;">
              <p class="text-xs text-muted" style="margin-bottom: 4px;">Responden Anonim</p>
              <p class="text-sm">{{ $note }}</p>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  @endif
@endsection
