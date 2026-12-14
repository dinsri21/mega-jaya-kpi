@extends('layouts.app')
@section('title', 'Formulir Penilaian KPI')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">FORMULIR KPI · {{ $period->name }}</p>
      <h1 class="page-title">Penilaian: {{ $employee->name }}</h1>
      <p class="page-subtitle">{{ $employee->nik }} · {{ $employee->job_title }} · Departemen {{ $department->name }}</p>
    </div>
    <a href="{{ route('assessments.team', ['period_id' => $period->id]) }}" class="btn btn-outline">← Kembali</a>
  </div>

  <form action="{{ route('assessments.save', [$period, $employee]) }}" method="POST">
    @csrf
    <div class="grid-sidebar-right">
      <div class="card">
        <h2 class="text-lg" style="margin-bottom: 14px;">Input Skor Indikator KPI (Skala 1–5)</h2>

        @foreach($indicators as $ind)
          @php $currentVal = old("scores.{$ind->id}", $existingScores[$ind->id] ?? null); @endphp
          <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; padding: 16px 0; border-bottom: 1px solid var(--border-subtle);">
            <div style="flex: 1; min-width: 240px;">
              <p class="font-semibold">{{ $ind->name }} <span class="badge" style="margin-left: 6px;">Bobot {{ $ind->weight }}%</span></p>
              <p class="text-xs text-muted" style="margin-top: 4px;">{{ $ind->description }}</p>
            </div>
            <div class="score-radio-group">
              @for($s = 1; $s <= 5; $s++)
                <div>
                  <input type="radio"
                         id="ind_{{ $ind->id }}_score_{{ $s }}"
                         name="scores[{{ $ind->id }}]"
                         value="{{ $s }}"
                         data-weight="{{ $ind->weight }}"
                         class="score-radio-input kpi-score-input"
                         {{ $currentVal !== null && (int) $currentVal === $s ? 'checked' : '' }}
                         onchange="recalculateScore()">
                  <label for="ind_{{ $ind->id }}_score_{{ $s }}" class="score-radio-label">{{ $s }}</label>
                </div>
              @endfor
            </div>
          </div>
        @endforeach

        <div class="form-group" style="margin-top: 20px; margin-bottom: 0;">
          <label class="form-label" for="notes">Catatan Evaluasi Supervisor (Opsional)</label>
          <textarea id="notes" name="notes" rows="3" class="form-control" placeholder="Tuliskan catatan kinerja atau masukan untuk karyawan...">{{ old('notes', $assessment?->notes) }}</textarea>
        </div>
      </div>

      <div style="display: flex; flex-direction: column; gap: 20px;">
        <div class="card-dark">
          <div>
            <p class="card-label">NILAI AKHIR OTOMATIS (0–100)</p>
            <p class="card-big-value" id="liveFinalScore">0</p>
            <p class="text-sm" id="liveCategory">Kategori: Pilih semua indikator</p>
          </div>
          <button type="submit" class="btn" style="background: #fcfaf6; color: #4b342c; margin-top: 22px; width: 100%;">
            Simpan Penilaian ✓
          </button>
        </div>

        <div class="card">
          <h3 class="text-sm font-bold" style="margin-bottom: 10px;">Pedoman Umum Penilaian (Skala 1–5)</h3>
          <div style="display: flex; flex-direction: column; gap: 8px; font-size: 12px;">
            @foreach($guidelines as $s => $info)
              <div style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 6px;">
                <strong>{{ $s }} — {{ $info['category'] }} ({{ $info['converted'] }})</strong>
                <div class="text-muted">{{ $info['guideline'] }}</div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  function recalculateScore() {
    const totalIndicators = {{ $indicators->count() }};
    const checkedInputs = document.querySelectorAll('.kpi-score-input:checked');

    if (checkedInputs.length < totalIndicators) {
      document.getElementById('liveFinalScore').textContent = '0';
      document.getElementById('liveCategory').textContent = 'Kategori: Pilih semua indikator';
      return;
    }

    let total = 0;
    checkedInputs.forEach(input => {
      const score = parseInt(input.value, 10);
      const weight = parseFloat(input.getAttribute('data-weight'));
      const converted = score * 20;
      total += (converted * weight) / 100;
    });

    const finalScore = Math.round(total * 10) / 10;
    document.getElementById('liveFinalScore').textContent = finalScore.toFixed(1);

    let category = 'Sangat kurang';
    if (finalScore >= 85) category = 'Sangat baik';
    else if (finalScore >= 75) category = 'Baik';
    else if (finalScore >= 60) category = 'Cukup';
    else if (finalScore >= 40) category = 'Kurang';

    document.getElementById('liveCategory').textContent = 'Kategori: ' + category;
  }
  document.addEventListener('DOMContentLoaded', recalculateScore);
</script>
@endpush
