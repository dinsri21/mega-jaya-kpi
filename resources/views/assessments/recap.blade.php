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
@endsection
