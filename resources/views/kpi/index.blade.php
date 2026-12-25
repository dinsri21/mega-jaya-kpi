@extends('layouts.app')
@section('title', 'Indikator KPI & Bobot')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">KONFIGURASI PENILAIAN (HANYA LIHAT)</p>
      <h1 class="page-title">Indikator KPI & Bobot</h1>
      <p class="page-subtitle">Lima indikator dan bobot penilaian bersifat tetap sebagai acuan evaluasi kinerja karyawan.</p>
    </div>
  </div>

  <div class="grid-sidebar-right" style="margin-bottom: 18px;">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
        <h2 class="text-lg">Indikator Penilaian Karyawan</h2>
        <span class="badge">{{ $employeeIndicators->count() }} Indikator Tetap</span>
      </div>

      @foreach($employeeIndicators as $index => $ind)
        <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid var(--border-subtle); gap: 12px;">
          <div style="display: flex; gap: 10px; align-items: flex-start; min-width: 0; flex: 1;">
            <span class="badge" style="flex-shrink: 0;">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <div style="min-width: 0; flex: 1;">
              <p class="font-semibold">{{ $ind->name }}</p>
              <p class="text-xs text-muted" style="margin-top: 2px;">{{ $ind->description }}</p>
            </div>
          </div>
          <span class="badge" style="background-color: var(--bg-dark); color: var(--text-light); border-color: var(--bg-dark); flex-shrink: 0;">{{ $ind->weight }}%</span>
        </div>
      @endforeach

      <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 14px; font-weight: 700;">
        <span>Total Bobot</span>
        <span class="text-xl">{{ $totalWeight }}%</span>
      </div>
    </div>

    <div class="card-dark">
      <div>
        <p class="card-label">RUMUS NILAI AKHIR</p>
        <p class="card-big-value">{{ $totalWeight }}%</p>
        <p class="text-sm font-semibold">Nilai Akhir = &Sigma; (Nilai Konversi &times; Bobot) / 100</p>
        <p class="text-xs" style="color: var(--text-accent); margin-top: 10px; line-height: 1.5;">
          Skala skor 1–5 dikonversi menjadi 20–100 sehingga hasil akhir berada pada rentang 0–100.
        </p>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom: 18px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
      <h2 class="text-lg">Indikator Evaluasi Supervisor</h2>
      <span class="badge">{{ $spvIndicators->count() }} Indikator Tetap</span>
    </div>

    @foreach($spvIndicators as $index => $ind)
      <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid var(--border-subtle); gap: 12px;">
        <div style="display: flex; gap: 10px; align-items: flex-start; min-width: 0; flex: 1;">
          <span class="badge" style="flex-shrink: 0;">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
          <div style="min-width: 0; flex: 1;">
            <p class="font-semibold">{{ $ind->name }}</p>
            <p class="text-xs text-muted" style="margin-top: 2px;">{{ $ind->description }}</p>
          </div>
        </div>
        <span class="badge" style="background-color: var(--bg-dark); color: var(--text-light); border-color: var(--bg-dark); flex-shrink: 0;">{{ $ind->weight }}%</span>
      </div>
    @endforeach

    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 14px; font-weight: 700;">
      <span>Total Bobot Evaluasi Supervisor</span>
      <span class="text-xl">{{ $spvTotalWeight }}%</span>
    </div>
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 14px;">Pedoman Umum & Konversi Skor KPI</h2>
    <div class="table-responsive employee-desktop-table">
      <table class="data-table">
        <thead>
          <tr>
            <th>Skor</th>
            <th>Kategori</th>
            <th>Nilai Konversi</th>
            <th>Pedoman Umum</th>
          </tr>
        </thead>
        <tbody>
          @foreach($guidelines as $score => $info)
            <tr>
              <td><strong>{{ $score }}</strong></td>
              <td><span class="badge">{{ $info['category'] }}</span></td>
              <td><strong>{{ $info['converted'] }}</strong></td>
              <td>{{ $info['guideline'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="employee-mobile-list" style="gap: 10px;">
      @foreach($guidelines as $score => $info)
        <div class="employee-mobile-card" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px;">
          <div style="display: flex; align-items: flex-start; gap: 10px; min-width: 0; flex: 1;">
            <span style="width: 34px; height: 34px; border-radius: 10px; background-color: var(--bg-dark); color: var(--text-light); font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">{{ $score }}</span>
            <div style="min-width: 0;">
              <p class="font-bold text-sm" style="line-height: 1.25;">{{ $info['category'] }}</p>
              <p class="text-xs text-muted" style="margin-top: 2px; line-height: 1.35;">{{ $info['guideline'] }}</p>
            </div>
          </div>
          <div style="text-align: right; flex-shrink: 0; padding-left: 8px; border-left: 1px solid var(--border-subtle);">
            <p class="font-bold" style="font-size: 16px; line-height: 1.1; color: var(--primary);">{{ $info['converted'] }}</p>
            <p style="font-size: 10px; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Nilai</p>
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endsection
