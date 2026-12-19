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

  <div class="grid-sidebar-right" style="margin-bottom: 20px;">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2 class="text-lg">Indikator Penilaian Karyawan</h2>
        <span class="badge">{{ $employeeIndicators->count() }} Indikator Tetap</span>
      </div>

      @foreach($employeeIndicators as $index => $ind)
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid var(--border-subtle); gap: 16px;">
          <div style="display: flex; gap: 14px; align-items: flex-start;">
            <span class="badge">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <div>
              <p class="font-semibold">{{ $ind->name }}</p>
              <p class="text-xs text-muted">{{ $ind->description }}</p>
            </div>
          </div>
          <span class="text-lg font-bold" style="white-space: nowrap;">{{ $ind->weight }}%</span>
        </div>
      @endforeach

      <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 16px; font-weight: 700;">
        <span>Total Bobot</span>
        <span class="text-2xl">{{ $totalWeight }}%</span>
      </div>
    </div>

    <div class="card-dark">
      <div>
        <p class="card-label">RUMUS NILAI AKHIR</p>
        <p class="card-big-value">{{ $totalWeight }}%</p>
        <p class="text-sm">Nilai Akhir = &Sigma; (Nilai Konversi &times; Bobot) / 100</p>
        <p class="text-xs" style="color: var(--text-accent); margin-top: 10px;">
          Skala skor 1–5 dikonversi menjadi 20–100 sehingga hasil akhir berada pada rentang 0–100.
        </p>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h2 class="text-lg">Indikator Evaluasi SPV (Oleh Karyawan Secara Anonim)</h2>
      <span class="badge">{{ $spvIndicators->count() }} Indikator Tetap</span>
    </div>

    @foreach($spvIndicators as $index => $ind)
      <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid var(--border-subtle); gap: 16px;">
        <div style="display: flex; gap: 14px; align-items: flex-start;">
          <span class="badge">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
          <div>
            <p class="font-semibold">{{ $ind->name }}</p>
            <p class="text-xs text-muted">{{ $ind->description }}</p>
          </div>
        </div>
        <span class="text-lg font-bold" style="white-space: nowrap;">{{ $ind->weight }}%</span>
      </div>
    @endforeach

    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 16px; font-weight: 700;">
      <span>Total Bobot Evaluasi SPV</span>
      <span class="text-2xl">{{ $spvTotalWeight }}%</span>
    </div>
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 14px;">Pedoman Umum & Konversi Skor KPI</h2>
    <div class="table-responsive">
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
  </div>
@endsection
