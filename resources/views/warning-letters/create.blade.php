@extends('layouts.app')
@section('title', 'Buat Surat Peringatan')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">SURAT PERINGATAN · DEPARTEMEN {{ strtoupper($department?->name ?? '—') }}</p>
      <h1 class="page-title">Buat Surat Peringatan (SP)</h1>
      <p class="page-subtitle">Hanya berlaku untuk karyawan aktif di departemen Anda. SP otomatis hilang setelah melewati tanggal berakhir.</p>
    </div>
    <a href="{{ route('warning-letters.index') }}" class="btn btn-outline">← Kembali</a>
  </div>

  @if(!$department)
    <div class="card">
      <div class="empty-state">
        <p class="font-semibold">Anda belum ditugaskan sebagai SPV pada departemen mana pun.</p>
      </div>
    </div>
  @elseif($employees->isEmpty())
    <div class="card">
      <div class="empty-state">
        <p class="font-semibold">Belum Ada Karyawan Aktif</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Tidak ada karyawan aktif di departemen {{ $department->name }}.</p>
      </div>
    </div>
  @else
    <div class="card" style="max-width: 720px;">
      <form action="{{ route('warning-letters.store') }}" method="POST">
        @csrf

        <div class="form-group">
          <label class="form-label" for="employee_id">Karyawan <span style="color: var(--danger);">*</span></label>
          <select id="employee_id" name="employee_id" class="form-control" required>
            <option value="">-- Pilih Karyawan --</option>
            @foreach($employees as $emp)
              <option value="{{ $emp->id }}" {{ (string) old('employee_id') === (string) $emp->id ? 'selected' : '' }}>
                {{ $emp->name }} ({{ $emp->nik }})
              </option>
            @endforeach
          </select>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px;">
          <div class="form-group">
            <label class="form-label" for="level">Tingkat SP <span style="color: var(--danger);">*</span></label>
            <select id="level" name="level" class="form-control" required onchange="updateExpiredPreview()">
              <option value="1" {{ old('level', '1') == '1' ? 'selected' : '' }}>SP 1 (Surat Peringatan 1)</option>
              <option value="2" {{ old('level') == '2' ? 'selected' : '' }}>SP 2 (Surat Peringatan 2)</option>
              <option value="3" {{ old('level') == '3' ? 'selected' : '' }}>SP 3 (Surat Peringatan 3)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="issued_date">Tanggal Terbit <span style="color: var(--danger);">*</span></label>
            <input type="date" id="issued_date" name="issued_date" class="form-control" value="{{ old('issued_date', now()->toDateString()) }}" required onchange="updateExpiredPreview()">
          </div>

          <div class="form-group">
            <label class="form-label" for="validity_months">Masa Berlaku (Bulan) <span style="color: var(--danger);">*</span></label>
            <input type="number" id="validity_months" name="validity_months" class="form-control" min="1" max="24" value="{{ old('validity_months', 6) }}" required oninput="updateExpiredPreview()">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Tanggal Berakhir (Otomatis)</label>
          <input type="text" id="expired_date_preview" class="form-control" readonly style="background: #f9fafb;">
        </div>

        <div class="form-group">
          <label class="form-label" for="attachment">Keterangan Lampiran</label>
          <input type="text" id="attachment" name="attachment" class="form-control" value="{{ old('attachment') }}" placeholder="Kosongkan untuk otomatis: LAMPIRAN - SP 1 (Berlaku X bulan, s/d ...)">
          <p class="text-xs text-muted" style="margin-top: 4px;">Berisi keterangan/tulisan lampiran SP (bukan unggah file).</p>
        </div>

        <div class="form-group">
          <label class="form-label" for="notes">Catatan Pelanggaran / Pembinaan</label>
          <textarea id="notes" name="notes" rows="4" class="form-control" placeholder="Tuliskan alasan atau catatan Surat Peringatan...">{{ old('notes') }}</textarea>
        </div>

        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
          <a href="{{ route('warning-letters.index') }}" class="btn btn-outline">Batal</a>
          <button type="submit" class="btn btn-primary">Terbitkan SP</button>
        </div>
      </form>
    </div>
  @endif
@endsection

@push('scripts')
<script>
  function updateExpiredPreview() {
    const issuedInput = document.getElementById('issued_date');
    const monthsInput = document.getElementById('validity_months');
    const levelInput = document.getElementById('level');
    const preview = document.getElementById('expired_date_preview');
    const attachmentInput = document.getElementById('attachment');
    if (!issuedInput || !monthsInput || !preview) return;

    const issuedVal = issuedInput.value;
    const months = parseInt(monthsInput.value, 10);
    if (!issuedVal || isNaN(months) || months < 1) {
      preview.value = '—';
      return;
    }

    const parts = issuedVal.split('-');
    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    d.setMonth(d.getMonth() + months);

    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    const formatted = `${dd}/${mm}/${yyyy}`;

    preview.value = formatted;

    if (attachmentInput && levelInput) {
      attachmentInput.placeholder = `Kosongkan untuk otomatis: LAMPIRAN - SP ${levelInput.value} (Berlaku ${months} bulan, s/d ${formatted})`;
    }
  }
  document.addEventListener('DOMContentLoaded', updateExpiredPreview);
</script>
@endpush
