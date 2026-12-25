@extends('layouts.app')
@section('title', 'Periode Penilaian')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">KONFIGURASI PENILAIAN</p>
      <h1 class="page-title">Manajemen Periode Penilaian</h1>
      <p class="page-subtitle">Buat periode bulanan, buka periode untuk penilaian Supervisor, tutup periode setelah seluruh karyawan selesai dinilai, atau buka kembali jika diperlukan koreksi.</p>
    </div>
  </div>

  <div class="grid-sidebar-right">
    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 16px;">Daftar Periode Bulanan</h2>
      @if($periods->isEmpty())
        <div class="empty-state">
          <p class="font-semibold">Belum Ada Periode Penilaian</p>
          <p class="text-xs text-muted" style="margin-top: 4px;">Buat periode penilaian baru melalui formulir di samping.</p>
        </div>
      @else
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Periode</th>
                <th>Status</th>
                <th>Progres Penilaian</th>
                <th>Dibuka / Ditutup</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($periods as $period)
                <tr>
                  <td><strong>{{ $period->name }}</strong></td>
                  <td>
                    @if($period->status === 'open')
                      <span class="badge badge-success">Terbuka</span>
                    @elseif($period->status === 'closed')
                      <span class="badge">Ditutup</span>
                    @else
                      <span class="badge badge-warning">Draft</span>
                    @endif
                  </td>
                  <td>{{ $period->completed_count }} / {{ $period->total_employees }} karyawan</td>
                  <td class="text-xs text-muted">
                    @if($period->opened_at) Dibuka: {{ $period->opened_at->format('d M Y') }}<br>@endif
                    @if($period->closed_at) Ditutup: {{ $period->closed_at->format('d M Y') }} @endif
                  </td>
                  <td>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                      @if($period->status === 'draft')
                        <form action="{{ route('periods.open', $period) }}" method="POST">
                          @csrf
                          <button type="submit" class="btn btn-primary btn-sm">Buka Periode →</button>
                        </form>
                        <form action="{{ route('periods.destroy', $period) }}" method="POST">
                          @csrf
                          @method('DELETE')
                          <button type="button"
                                  class="btn btn-danger btn-sm"
                                  onclick="openPeriodConfirmModal(this.closest('form'), 'KONFIRMASI HAPUS', 'Hapus Periode Draft?', 'Anda yakin ingin menghapus periode Draft &quot;{{ e($period->name) }}&quot;?', 'Ya, Hapus', 'btn-danger')">
                            Hapus
                          </button>
                        </form>
                      @elseif($period->status === 'open')
                        <form action="{{ route('periods.close', $period) }}" method="POST">
                          @csrf
                          <button type="button"
                                  class="btn btn-outline btn-sm"
                                  onclick="openPeriodConfirmModal(this.closest('form'), 'KONFIRMASI PERIODE', 'Tutup Periode?', 'Tutup periode {{ e($period->name) }}? Pastikan seluruh karyawan sudah dinilai.', 'Ya, Tutup Periode', 'btn-primary')">
                            Tutup Periode
                          </button>
                        </form>
                      @elseif($period->status === 'closed')
                        <form action="{{ route('periods.open', $period) }}" method="POST">
                          @csrf
                          <button type="button"
                                  class="btn btn-outline btn-sm"
                                  onclick="openPeriodConfirmModal(this.closest('form'), 'KONFIRMASI PERIODE', 'Buka Kembali Periode?', 'Buka kembali periode {{ e($period->name) }} untuk koreksi Supervisor?', 'Ya, Buka Kembali', 'btn-primary')">
                            Buka Kembali
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 14px;">+ Buat Periode Baru</h2>
      @php
        $months = [
          1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
          5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
          9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
      @endphp
      <form action="{{ route('periods.store') }}" method="POST">
        @csrf
        <div class="form-group">
          <label class="form-label" for="month">Bulan</label>
          <select id="month" name="month" class="form-control" required>
            @foreach($months as $num => $label)
              <option value="{{ $num }}" {{ (int) old('month', date('n')) === $num ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="year">Tahun</label>
          <input type="number" id="year" name="year" class="form-control" value="{{ old('year', date('Y')) }}" min="2024" max="2050" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Buat Periode (Draft)</button>
      </form>
    </div>
  </div>

  <div id="periodConfirmModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(34, 24, 18, 0.48); align-items: center; justify-content: center; padding: 16px;">
    <div class="card" style="max-width: 420px; width: 100%; margin: 0; box-shadow: 0 20px 45px rgba(0,0,0,0.2);">
      <p id="periodConfirmEyebrow" class="page-eyebrow" style="margin-bottom: 6px;">KONFIRMASI</p>
      <h3 id="periodConfirmTitle" class="text-lg font-bold" style="margin-bottom: 8px;"></h3>
      <p id="periodConfirmMessage" class="text-sm text-muted" style="margin-bottom: 20px;"></p>
      <div style="display: flex; justify-content: flex-end; gap: 10px;">
        <button type="button" class="btn btn-outline" onclick="closePeriodConfirmModal()">Batal</button>
        <button type="button" id="periodConfirmSubmitBtn" class="btn btn-primary" onclick="submitPeriodConfirmModal()">Ya</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  let pendingPeriodForm = null;

  function openPeriodConfirmModal(form, eyebrow, title, message, confirmLabel, btnClass) {
    pendingPeriodForm = form;
    document.getElementById('periodConfirmEyebrow').textContent = eyebrow;
    document.getElementById('periodConfirmTitle').textContent = title;
    document.getElementById('periodConfirmMessage').textContent = message;
    const submitBtn = document.getElementById('periodConfirmSubmitBtn');
    submitBtn.textContent = confirmLabel;
    submitBtn.className = 'btn ' + (btnClass || 'btn-primary');
    document.getElementById('periodConfirmModal').style.display = 'flex';
  }

  function closePeriodConfirmModal() {
    pendingPeriodForm = null;
    document.getElementById('periodConfirmModal').style.display = 'none';
  }

  function submitPeriodConfirmModal() {
    if (pendingPeriodForm) {
      pendingPeriodForm.submit();
    }
  }

  document.getElementById('periodConfirmModal')?.addEventListener('click', function (e) {
    if (e.target === this) closePeriodConfirmModal();
  });
</script>
@endpush
