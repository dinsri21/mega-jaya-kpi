<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Dashboard') — Mega Jaya SDM & Kinerja</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/megajaya.css') }}">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
  @php
    $currentUser = auth()->user();
    $openPeriod = \App\Models\AssessmentPeriod::where('status', 'open')->orderByDesc('year')->orderByDesc('month')->first();
    $nikPrefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $currentUser->nik), 0, 3));
    $avatarCode = $currentUser->department?->code ?: ($nikPrefix ?: 'MJ');

    $bellCount = 0;
    $bellTitle = 'Tidak ada tugas tertunda';
    $bellItems = [];
    $pendingApprovalsCount = 0;

    if ($currentUser->role === 'manager_hrd') {
      $pendingApprovalsCount = \App\Models\AccountChangeRequest::where('status', 'pending')->count();
      $bellCount = $pendingApprovalsCount;
      $bellTitle = $bellCount > 0 ? "{$bellCount} permintaan ACC akun menunggu" : 'Tidak ada permintaan ACC akun';
      if ($bellCount > 0) {
        $bellItems[] = [
          'label' => "{$bellCount} Permintaan ACC Akun Menunggu",
          'desc' => 'Klik untuk meninjau persetujuan akun',
          'url' => route('approvals.index'),
          'type' => 'warning',
        ];
      }
    } elseif ($currentUser->role === 'supervisor' && $openPeriod && $currentUser->supervisedDepartment) {
      $deptId = $currentUser->supervisedDepartment->id;
      $totalTeam = \App\Models\User::where('department_id', $deptId)->where('role', 'karyawan')->where('is_active', true)->count();
      $doneTeam = \App\Models\Assessment::where('period_id', $openPeriod->id)->where('department_id', $deptId)->where('status', 'completed')->count();
      $bellCount = max(0, $totalTeam - $doneTeam);
      $bellTitle = $bellCount > 0 ? "{$bellCount} karyawan belum dinilai" : 'Semua anggota tim sudah dinilai';
      if ($bellCount > 0) {
        $bellItems[] = [
          'label' => "{$bellCount} Karyawan Belum Dinilai",
          'desc' => "Periode {$openPeriod->name}",
          'url' => route('assessments.team'),
          'type' => 'warning',
        ];
      }
    } elseif ($currentUser->role === 'karyawan') {
      $activeSpCount = \App\Models\WarningLetter::where('employee_id', $currentUser->id)
        ->whereDate('expired_date', '>=', now()->toDateString())
        ->count();

      $pendingSpvEval = 0;
      if ($openPeriod && $currentUser->department?->supervisor_id) {
        $evalHash = \App\Models\SpvEvaluation::makeEvaluatorHash($openPeriod->id, $currentUser->id);
        $alreadyEval = \App\Models\SpvEvaluation::where('period_id', $openPeriod->id)->where('evaluator_hash', $evalHash)->exists();
        $pendingSpvEval = $alreadyEval ? 0 : 1;
      }

      $bellCount = $activeSpCount + $pendingSpvEval;

      if ($activeSpCount > 0) {
        $bellItems[] = [
          'label' => "{$activeSpCount} Surat Peringatan (SP) Aktif",
          'desc' => 'Klik untuk melihat detail & masa berlaku SP',
          'url' => route('warning-letters.index'),
          'type' => 'danger',
        ];
      }

      if ($pendingSpvEval > 0) {
        $bellItems[] = [
          'label' => 'Evaluasi Supervisor Belum Diisi',
          'desc' => "Periode {$openPeriod->name}",
          'url' => route('spv-evaluation.index'),
          'type' => 'warning',
        ];
      }

      $bellTitle = $bellCount > 0
        ? "{$bellCount} notifikasi aktif"
        : 'Tidak ada SP aktif & evaluasi supervisor sudah terpenuhi';
    }
  @endphp

  <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleMobileSidebar(false)"></div>

  <aside class="sidebar" id="appSidebar">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
      <div class="sidebar-brand">
        <div class="sidebar-logo-mark">MJ</div>
        <div>
          <p class="brand-title" style="font-size: 17px; line-height: 1.15;">MEGA JAYA</p>
          <p class="brand-subtitle" style="font-size: 9px;">SISTEM SDM & KINERJA</p>
        </div>
      </div>
      <button type="button" class="sidebar-close-btn" aria-label="Tutup menu" onclick="toggleMobileSidebar(false)">×</button>
    </div>

    <nav class="sidebar-nav">
      <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Beranda</span>
      </a>

      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Data Karyawan</span>
        </a>
      @endif

      @if($currentUser->hasRole('manager_hrd'))
        <a href="{{ route('approvals.index') }}" class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <span>Persetujuan Akun</span>
          @if($pendingApprovalsCount > 0)
            <span class="sidebar-nav-badge">{{ $pendingApprovalsCount }}</span>
          @endif
        </a>
      @endif

      @if($currentUser->hasRole('super_admin'))
        <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          <span>Kelola Departemen</span>
        </a>
        <a href="{{ route('periods.index') }}" class="nav-link {{ request()->routeIs('periods.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span>Periode Penilaian</span>
        </a>
      @endif

      <a href="{{ route('kpi.index') }}" class="nav-link {{ request()->routeIs('kpi.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        <span>Indikator KPI</span>
      </a>

      @if($currentUser->hasRole('supervisor'))
        <a href="{{ route('assessments.team') }}" class="nav-link {{ request()->routeIs('assessments.team', 'assessments.edit') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          <span>Penilaian Tim</span>
        </a>
        <a href="{{ route('spv-evaluation.results') }}" class="nav-link {{ request()->routeIs('spv-evaluation.results') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          <span>Hasil Evaluasi Supervisor</span>
        </a>
      @endif

      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('assessments.recap') }}" class="nav-link {{ request()->routeIs('assessments.recap') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          <span>Rekap Penilaian</span>
        </a>
      @endif

      @if($currentUser->hasRole('karyawan'))
        <a href="{{ route('assessments.my-results') }}" class="nav-link {{ request()->routeIs('assessments.my-results', 'assessments.detail') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
          <span>Hasil Penilaian Saya</span>
        </a>
        <a href="{{ route('spv-evaluation.index') }}" class="nav-link {{ request()->routeIs('spv-evaluation.index') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <span>Evaluasi Supervisor</span>
        </a>
      @endif

      <a href="{{ route('warning-letters.index') }}" class="nav-link {{ request()->routeIs('warning-letters.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <span>Surat Peringatan</span>
      </a>
    </nav>

    <div class="sidebar-period-card">
      <p style="font-size: 10px; font-weight: 700; letter-spacing: 0.8px;">PERIODE AKTIF</p>
      @if($openPeriod)
        <p style="font-size: 14px; font-weight: 700; margin: 4px 0;">{{ $openPeriod->name }}</p>
        <p class="text-muted" style="font-size: 11px;">Status: Terbuka</p>
      @else
        <p style="font-size: 13px; font-weight: 600; margin: 4px 0;">Tidak ada periode terbuka</p>
      @endif
      @if($currentUser->hasRole('super_admin'))
        <a href="{{ route('periods.index') }}" class="sidebar-period-btn">Lihat Detail →</a>
      @elseif($currentUser->hasRole('admin_hrd', 'manager_hrd'))
        <a href="{{ route('assessments.recap') }}" class="sidebar-period-btn">Lihat Detail →</a>
      @elseif($currentUser->hasRole('supervisor'))
        <a href="{{ route('assessments.team') }}" class="sidebar-period-btn">Lihat Detail →</a>
      @else
        <a href="{{ route('assessments.my-results') }}" class="sidebar-period-btn">Lihat Detail →</a>
      @endif
    </div>

    <div class="sidebar-user-card">
      <div class="user-avatar" style="width: 34px; height: 34px; border-radius: 10px; font-size: 11px;">{{ $avatarCode }}</div>
      <div style="min-width: 0;">
        <p class="text-xs font-semibold" style="color: var(--text-light); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $currentUser->name }}</p>
        <p style="font-size: 11px; color: var(--text-accent);">{{ $currentUser->role_label }}</p>
      </div>
    </div>

    <form action="{{ route('logout') }}" method="POST" style="margin-top: 8px;">
      @csrf
      <button type="submit" class="nav-link" style="color: #fca5a5;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span>Keluar Akun</span>
      </button>
    </form>
  </aside>

  <div class="main-wrapper">
    <header class="top-header">
      <div class="header-left">
        <button type="button" class="menu-toggle-btn" aria-label="Buka menu" onclick="toggleMobileSidebar(true)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6"/>
            <line x1="3" y1="12" x2="21" y2="12"/>
            <line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
        <div class="topbar-crumb">
          <a href="{{ route('dashboard') }}" class="topbar-home-link" aria-label="Dashboard">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
          </a>
          <span class="text-muted">›</span>
          <span>@yield('title', 'Dashboard')</span>
        </div>
      </div>

      <div class="topbar-right">
        @if($currentUser->hasRole('manager_hrd', 'supervisor', 'karyawan'))
          <div id="topbarBellWrapper" style="position: relative;">
            <button type="button"
                    class="topbar-bell"
                    style="border: none; background: transparent; cursor: pointer;"
                    title="{{ $bellTitle }}"
                    aria-label="{{ $bellTitle }}"
                    onclick="toggleBellDropdown(event)">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
              </svg>
              @if($bellCount > 0)
                <span class="topbar-bell-count">{{ $bellCount }}</span>
              @endif
            </button>

            <div id="topbarBellDropdown" style="display: none; position: absolute; right: 0; top: calc(100% + 10px); width: 300px; max-width: calc(100vw - 32px); background: #fff; border: 1px solid var(--border-subtle); border-radius: 12px; box-shadow: 0 14px 32px rgba(45, 31, 24, 0.14); z-index: 999; overflow: hidden;">
              <div style="padding: 10px 14px; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center;">
                <span class="text-xs font-bold" style="letter-spacing: 0.04em; color: var(--text-dark);">NOTIFIKASI</span>
                @if($bellCount > 0)
                  <span class="badge" style="font-size: 10px;">{{ $bellCount }} aktif</span>
                @endif
              </div>
              @if(empty($bellItems))
                <div style="padding: 16px 14px; text-align: center;">
                  <p class="text-xs text-muted">Tidak ada notifikasi baru.</p>
                </div>
              @else
                <div style="display: flex; flex-direction: column;">
                  @foreach($bellItems as $item)
                    <a href="{{ $item['url'] }}" style="padding: 12px 14px; border-bottom: 1px solid var(--border-subtle); text-decoration: none; display: block; transition: background-color 0.15s;" onmouseover="this.style.backgroundColor='#faf7f2'" onmouseout="this.style.backgroundColor='transparent'">
                      <p class="text-xs font-bold" style="color: {{ $item['type'] === 'danger' ? '#991b1b' : 'var(--text-dark)' }};">{{ $item['label'] }}</p>
                      <p class="text-xs text-muted" style="margin-top: 2px;">{{ $item['desc'] }}</p>
                    </a>
                  @endforeach
                </div>
              @endif
            </div>
          </div>
          <span class="topbar-divider"></span>
        @endif

        <div class="user-badge">
          <div class="user-avatar">{{ $avatarCode }}</div>
          <div class="user-badge-meta">
            <p class="text-sm font-semibold" style="line-height: 1.2;">{{ $currentUser->name }}</p>
            <p class="text-xs text-muted">{{ $currentUser->role_label }}</p>
          </div>
        </div>
      </div>
    </header>

    <main class="page-container">
      @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
      @endif
      @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
      @endif
      @if($errors->any())
        <div class="alert alert-danger">
          <ul style="margin-left: 18px;">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @if(session('temp_account'))
        @php $ta = session('temp_account'); @endphp
        <div class="alert alert-warning">
          <strong>Informasi Akun & Password Sementara (Harap Dicatat / Diberikan ke Karyawan):</strong><br>
          Nama: <strong>{{ $ta['name'] }}</strong> | Nomor ID: <strong>{{ $ta['nik'] ?? '-' }}</strong> | Email: <strong>{{ $ta['email'] }}</strong> |
          Password Sementara: <code style="background:#fff; padding:2px 6px; border-radius:4px; font-weight:700;">{{ $ta['password'] }}</code><br>
          <span class="text-xs">Karyawan wajib mengganti password sementara ini saat login pertama kali.</span>
        </div>
      @endif

      @yield('content')
    </main>
  </div>

  <script>
    function toggleMobileSidebar(open) {
      const sidebar = document.getElementById('appSidebar');
      const backdrop = document.getElementById('sidebarBackdrop');
      if (!sidebar || !backdrop) return;
      sidebar.classList.toggle('is-open', open);
      backdrop.classList.toggle('is-open', open);
    }

    function toggleBellDropdown(event) {
      event.stopPropagation();
      const dropdown = document.getElementById('topbarBellDropdown');
      if (!dropdown) return;
      dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    document.addEventListener('click', function (event) {
      const wrapper = document.getElementById('topbarBellWrapper');
      const dropdown = document.getElementById('topbarBellDropdown');
      if (wrapper && dropdown && !wrapper.contains(event.target)) {
        dropdown.style.display = 'none';
      }
    });

    (function () {
      const header = document.querySelector('.top-header');
      if (!header) return;
      const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    })();
  </script>
  @stack('scripts')
</body>
</html>
