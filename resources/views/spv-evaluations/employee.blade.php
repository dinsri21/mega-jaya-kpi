@extends('layouts.app')
@section('title', 'Evaluasi SPV (Anonim)')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">EVALUASI KEPEMIMPINAN / ANONIM</p>
      <h1 class="page-title">Evaluasi SPV</h1>
      <p class="page-subtitle">Berikan penilaian objektif untuk SPV departemen Anda. Identitas Anda dirahasiakan (anonim).</p>
    </div>
  </div>

  @if(! $department || ! $supervisor)
    <div class="card">
      <div class="empty-state">
        <p class="font-semibold">SPV Departemen Belum Tersedia</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Departemen Anda saat ini belum memiliki SPV aktif yang dapat dievaluasi.</p>
      </div>
    </div>
  @elseif($openPeriods->isEmpty())
    <div class="card">
      <div class="empty-state">
        <p class="font-semibold">Tidak Ada Periode Penilaian Terbuka</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Evaluasi SPV hanya dapat diisi saat periode penilaian berstatus Terbuka.</p>
      </div>
    </div>
  @else
    <div class="card" style="margin-bottom: 20px;">
      <p class="text-xs text-muted">SPV YANG DIEVALUASI</p>
      <p class="text-lg font-bold" style="margin-top: 4px;">{{ $supervisor->name }} <span class="text-sm font-normal text-muted">({{ $supervisor->nik }} · Departemen {{ $department->name }})</span></p>
      <p class="text-xs text-muted" style="margin-top: 6px;">Catatan dan skor yang Anda kirim tidak akan menampilkan nama atau Nomor ID Anda pada halaman SPV.</p>
    </div>

    @foreach($openPeriods as $period)
      <div class="card" style="margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
          <h2 class="text-lg">Periode: {{ $period->name }}</h2>
          @if(in_array($period->id, $evaluatedPeriodIds, true))
            <span class="badge" style="background: #dcfce7; color: #166534;">Sudah Dievaluasi</span>
          @else
            <span class="badge">Menunggu Evaluasi</span>
          @endif
        </div>

        @if(in_array($period->id, $evaluatedPeriodIds, true))
          <div class="alert alert-success" style="margin-bottom: 0;">
            Terima kasih. Evaluasi anonim Anda untuk periode <strong>{{ $period->name }}</strong> sudah tersimpan.
          </div>
        @else
          <form action="{{ route('spv-evaluation.store', $period) }}" method="POST">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 18px;">
              @foreach($indicators as $ind)
                <div class="employee-mobile-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                  <div style="flex: 1 1 260px; min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                      <p class="font-semibold">{{ $ind->name }}</p>
                      <span class="badge">{{ $ind->weight }}%</span>
                    </div>
                    <p class="text-xs text-muted" style="margin-top: 4px;">{{ $ind->description }}</p>
                  </div>
                  <div style="flex: 0 1 240px; min-width: 200px; width: 100%;">
                    <select name="scores[{{ $ind->id }}]" class="form-control" required>
                      <option value="">-- Pilih Skor (1–5) --</option>
                      @foreach($guidelines as $val => $info)
                        <option value="{{ $val }}" {{ (string) old("scores.{$ind->id}") === (string) $val ? 'selected' : '' }}>
                          {{ $val }} — {{ $info['category'] }} ({{ $info['converted'] }})
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              @endforeach
            </div>

            <div class="form-group">
              <label class="form-label" for="notes-{{ $period->id }}">Masukan / Catatan Anonim untuk SPV (Opsional)</label>
              <textarea id="notes-{{ $period->id }}" name="notes" rows="3" class="form-control" placeholder="Tuliskan masukan membangun untuk kepemimpinan SPV Anda...">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary" onclick="return confirm('Kirim evaluasi anonim untuk {{ $supervisor->name }}? Setelah dikirim, evaluasi tidak dapat diubah.')">
              Kirim Evaluasi Anonim
            </button>
          </form>
        @endif
      </div>
    @endforeach
  @endif
@endsection
