@extends('layouts.app')
@section('title', 'Rekap Penilaian')

@section('content')
  <div class="page-head">
    <div>
      <p class="page-eyebrow">LAPORAN KINERJA</p>
      <h1 class="page-title">Rekap Penilaian Karyawan</h1>
      <p class="page-subtitle">Pantau seluruh hasil penilaian berdasarkan periode dan departemen, serta unduh laporan PDF atau Excel.</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
      <a href="{{ route('assessments.export.pdf', ['period_id' => $periodId, 'department_id' => $departmentId]) }}" class="btn btn-primary">Unduh PDF ↓</a>
      <a href="{{ route('assessments.export.excel', ['period_id' => $periodId, 'department_id' => $departmentId]) }}" class="btn btn-outline">Unduh Excel ↓</a>
    </div>
  </div>

  <div class="card" style="margin-bottom: 20px;">
    <form method="GET" action="{{ route('assessments.recap') }}" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
      <input type="hidden" name="tab" id="recapTabInput" value="{{ $activeTab }}">
      <div style="min-width: 220px; flex: 1;">
        <label class="form-label" for="period_id">Periode Penilaian</label>
        <select id="period_id" name="period_id" class="form-control" onchange="this.form.submit()">
          @forelse($periods as $p)
            <option value="{{ $p->id }}" {{ (int)$periodId === $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->status_label }})</option>
          @empty
            <option value="">Belum ada periode</option>
          @endforelse
        </select>
      </div>
      <div style="min-width: 220px; flex: 1;">
        <label class="form-label" for="department_id">Departemen</label>
        <select id="department_id" name="department_id" class="form-control" onchange="this.form.submit()">
          <option value="">Semua Departemen</option>
          @foreach($departments as $d)
            <option value="{{ $d->id }}" {{ (int)$departmentId === $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
          @endforeach
        </select>
      </div>
    </form>
  </div>

  <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
    <button type="button"
            id="tabBtnKaryawan"
            class="btn {{ $activeTab !== 'spv' ? 'btn-primary' : 'btn-outline' }}"
            onclick="switchRecapTab('karyawan')">
      Rekap Karyawan ({{ $rows->count() }})
    </button>
    <button type="button"
            id="tabBtnSpv"
            class="btn {{ $activeTab === 'spv' ? 'btn-primary' : 'btn-outline' }}"
            onclick="switchRecapTab('spv')">
      Rekap Evaluasi Supervisor ({{ $spvRows->count() }})
    </button>
  </div>

  <div id="recapPanelKaryawan" style="display: {{ $activeTab !== 'spv' ? 'block' : 'none' }};">
  <div class="stats-grid">
    <div class="stat-card">
      <p class="text-xs text-muted">Total Karyawan</p>
      <p class="stat-value">{{ $rows->count() }}</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">Penilaian Selesai</p>
      <p class="stat-value" style="color: var(--success);">{{ $completedCount }}</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">Belum Selesai</p>
      <p class="stat-value" style="color: var(--warning);">{{ $pendingCount }}</p>
    </div>
    <div class="stat-card">
      <p class="text-xs text-muted">Rata-Rata Nilai</p>
      <p class="stat-value">{{ $avgScore }}</p>
    </div>
  </div>

  <div class="card">
    <h2 class="text-lg" style="margin-bottom: 16px;">
      Hasil Penilaian {{ $selectedPeriod ? '· ' . $selectedPeriod->name : '' }}
      {{ $selectedDepartment ? '· ' . $selectedDepartment->name : '' }}
    </h2>

    @if($rows->isEmpty())
      <div class="empty-state">
        <p class="font-semibold">Belum Ada Data Penilaian</p>
        <p class="text-xs text-muted" style="margin-top: 4px;">Data akan tampil setelah karyawan, departemen, dan periode penilaian dibuat.</p>
      </div>
    @else
      <div class="table-responsive employee-desktop-table">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Karyawan</th>
              <th>Nomor ID</th>
              <th>Departemen</th>
              <th>Periode</th>
              <th>SPV</th>
              <th>Status</th>
              <th>Nilai Akhir</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($rows as $r)
              <tr>
                <td><strong>{{ $r->employee->name }}</strong></td>
                <td>{{ $r->employee->nik }}</td>
                <td>{{ $r->department?->name ?? '—' }}</td>
                <td>{{ $r->period?->name ?? '—' }}</td>
                <td>{{ $r->supervisor?->name ?? '—' }}</td>
                <td>
                  @if($r->status === 'completed')
                    <span class="badge badge-success">Sudah Dinilai</span>
                  @else
                    <span class="badge badge-warning">Belum Dinilai</span>
                  @endif
                </td>
                <td>
                  @if($r->final_score !== null)
                    <strong>{{ number_format($r->final_score, 1) }}</strong> / 100
                    <div class="text-xs text-muted">{{ $r->category }}</div>
                  @else
                    —
                  @endif
                </td>
                <td>
                  @if($r->assessment && $r->status === 'completed')
                    <a href="{{ route('assessments.detail', $r->assessment) }}" class="btn btn-outline btn-sm">Rincian →</a>
                  @else
                    <span class="text-muted text-xs">—</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="employee-mobile-list">
        @foreach($rows as $r)
          <div class="employee-mobile-card">
            <div class="employee-mobile-head">
              <div>
                <p class="font-bold" style="font-size: 14px;">{{ $r->employee->name }}</p>
                <p class="text-xs text-muted">{{ $r->employee->nik }} · {{ $r->department?->name ?? '—' }}</p>
              </div>
              @if($r->status === 'completed')
                <span class="badge badge-success">Sudah Dinilai</span>
              @else
                <span class="badge badge-warning">Belum Dinilai</span>
              @endif
            </div>

            <div class="employee-mobile-meta">
              <div class="employee-mobile-meta-item">
                <p class="employee-mobile-meta-label">Periode</p>
                <p class="employee-mobile-meta-value">{{ $r->period?->name ?? '—' }}</p>
              </div>
              <div class="employee-mobile-meta-item">
                <p class="employee-mobile-meta-label">SPV</p>
                <p class="employee-mobile-meta-value">{{ $r->supervisor?->name ?? '—' }}</p>
              </div>
              <div class="employee-mobile-meta-item" style="grid-column: span 2;">
                <p class="employee-mobile-meta-label">Nilai Akhir</p>
                <p class="employee-mobile-meta-value">
                  @if($r->final_score !== null)
                    <strong>{{ number_format($r->final_score, 1) }}</strong> / 100 · {{ $r->category }}
                  @else
                    Belum ada nilai
                  @endif
                </p>
              </div>
            </div>

            @if($r->assessment && $r->status === 'completed')
              <div class="employee-mobile-actions">
                <a href="{{ route('assessments.detail', $r->assessment) }}" class="btn btn-outline btn-sm">Lihat Rincian →</a>
              </div>
            @endif
          </div>
        @endforeach
      </div>
    @endif
  </div>
  </div>

  <div id="recapPanelSpv" style="display: {{ $activeTab === 'spv' ? 'block' : 'none' }};">
    <div class="stats-grid">
      <div class="stat-card">
        <p class="text-xs text-muted">Total SPV Aktif</p>
        <p class="stat-value">{{ $spvRows->count() }}</p>
      </div>
      <div class="stat-card">
        <p class="text-xs text-muted">SPV Sudah Dievaluasi</p>
        <p class="stat-value" style="color: var(--success);">{{ $spvRows->where('responses_count', '>', 0)->count() }}</p>
      </div>
      <div class="stat-card">
        <p class="text-xs text-muted">Total Responden Tim</p>
        <p class="stat-value">{{ $spvRows->sum('responses_count') }}</p>
      </div>
      <div class="stat-card">
        <p class="text-xs text-muted">Rata-Rata Nilai SPV</p>
        <p class="stat-value">{{ $spvAvgScore }}</p>
      </div>
    </div>

    <div class="card">
      <h2 class="text-lg" style="margin-bottom: 16px;">
        Akumulasi Evaluasi Supervisor {{ $selectedPeriod ? '· ' . $selectedPeriod->name : '' }}
        {{ $selectedDepartment ? '· ' . $selectedDepartment->name : '' }}
      </h2>

      @if($spvRows->isEmpty())
        <div class="empty-state">
          <p class="font-semibold">Belum Ada Data Evaluasi Supervisor</p>
          <p class="text-xs text-muted" style="margin-top: 4px;">Belum ada departemen dengan SPV aktif pada filter yang dipilih.</p>
        </div>
      @else
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Nama SPV</th>
                <th>Departemen</th>
                <th>Jumlah Responden</th>
                <th>Rata-Rata Nilai</th>
                <th>Kategori</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($spvRows as $idx => $sr)
                <tr>
                  <td>
                    <strong>{{ $sr->supervisor->name }}</strong>
                    <div class="text-xs text-muted">{{ $sr->supervisor->nik }}</div>
                  </td>
                  <td>{{ $sr->department->name }}</td>
                  <td>{{ $sr->responses_count }} karyawan</td>
                  <td>
                    @if($sr->avg_score !== null)
                      <strong>{{ number_format($sr->avg_score, 1) }}</strong> / 100
                    @else
                      —
                    @endif
                  </td>
                  <td>
                    @if($sr->category)
                      <span class="badge">{{ $sr->category }}</span>
                    @else
                      <span class="text-xs text-muted">Belum ada evaluasi</span>
                    @endif
                  </td>
                  <td>
                    @if($sr->responses_count > 0)
                      <button type="button"
                              class="btn btn-outline btn-sm"
                              onclick="openSpvDetailModal({{ $idx }})">
                        Rincian
                      </button>
                    @else
                      <span class="text-xs text-muted">—</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <div id="spvDetailModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(34, 24, 18, 0.48); align-items: center; justify-content: center; padding: 16px;">
    <div class="card" style="max-width: 600px; width: 100%; max-height: 85vh; overflow-y: auto; margin: 0; box-shadow: 0 20px 45px rgba(0,0,0,0.2);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px;">
        <div>
          <p class="page-eyebrow" style="margin-bottom: 4px;">RINCIAN EVALUASI SUPERVISOR</p>
          <h3 id="spvModalTitle" class="text-lg font-bold"></h3>
          <p id="spvModalSubtitle" class="text-xs text-muted"></p>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="closeSpvDetailModal()">Tutup</button>
      </div>

      <div id="spvModalIndicators" style="margin-bottom: 16px;"></div>

      <div>
        <p class="text-xs font-bold" style="margin-bottom: 8px; letter-spacing: 0.04em;">MASUKAN & CATATAN</p>
        <div id="spvModalNotes"></div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  const spvRecapData = @json($spvRows->values());

  function switchRecapTab(tab) {
    const isSpv = tab === 'spv';
    document.getElementById('recapTabInput').value = tab;
    document.getElementById('recapPanelKaryawan').style.display = isSpv ? 'none' : 'block';
    document.getElementById('recapPanelSpv').style.display = isSpv ? 'block' : 'none';

    const btnK = document.getElementById('tabBtnKaryawan');
    const btnS = document.getElementById('tabBtnSpv');
    btnK.className = isSpv ? 'btn btn-outline' : 'btn btn-primary';
    btnS.className = isSpv ? 'btn btn-primary' : 'btn btn-outline';
  }

  function openSpvDetailModal(idx) {
    const item = spvRecapData[idx];
    if (!item) return;

    document.getElementById('spvModalTitle').textContent = `${item.supervisor.name} (${item.department.name})`;
    document.getElementById('spvModalSubtitle').textContent =
      `Rata-rata: ${item.avg_score ?? 0} / 100 (${item.category ?? '-'}) · ${item.responses_count} responden`;

    const indContainer = document.getElementById('spvModalIndicators');
    indContainer.innerHTML = item.indicator_stats.map(ind => `
      <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border-subtle); gap: 12px;">
        <div>
          <p class="text-sm font-semibold">${ind.name}</p>
          <p class="text-xs text-muted">Bobot ${ind.weight}% · Rata-rata skor ${ind.avg_score} / 5</p>
        </div>
        <span class="badge">${ind.avg_converted} / 100</span>
      </div>
    `).join('');

    const notesContainer = document.getElementById('spvModalNotes');
    if (item.anonymous_notes && item.anonymous_notes.length > 0) {
      notesContainer.innerHTML = item.anonymous_notes.map(note => `
        <div style="padding: 10px 12px; border-radius: 8px; background: #faf7f2; border: 1px solid var(--border-subtle); margin-bottom: 8px;">
          <p class="text-xs">${note.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>
        </div>
      `).join('');
    } else {
      notesContainer.innerHTML = '<p class="text-xs text-muted">Tidak ada catatan masukan untuk periode ini.</p>';
    }

    document.getElementById('spvDetailModal').style.display = 'flex';
  }

  function closeSpvDetailModal() {
    document.getElementById('spvDetailModal').style.display = 'none';
  }

  document.getElementById('spvDetailModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeSpvDetailModal();
  });
</script>
@endpush
