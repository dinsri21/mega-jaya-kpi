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
  @endphp

  <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleMobileSidebar(false)"></div>

  <aside class="sidebar" id="appSidebar">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
      <div>
        <p class="brand-title" style="font-size: 20px;">MEGA JAYA</p>
        <p class="brand-subtitle">SISTEM SDM & KINERJA</p>
      </div>
      <button type="button" class="sidebar-close-btn" aria-label="Tutup menu" onclick="toggleMobileSidebar(false)">×</button>
    </div>

    <nav class="sidebar-nav">
      <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Beranda</a>

      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">Data Karyawan</a>
      @endif

      @if($currentUser->hasRole('manager_hrd'))
        <a href="{{ route('approvals.index') }}" class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}">Persetujuan Akun</a>
      @endif

      @if($currentUser->hasRole('super_admin'))
        <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">Kelola Departemen</a>
        <a href="{{ route('periods.index') }}" class="nav-link {{ request()->routeIs('periods.*') ? 'active' : '' }}">Periode Penilaian</a>
      @endif

      <a href="{{ route('kpi.index') }}" class="nav-link {{ request()->routeIs('kpi.*') ? 'active' : '' }}">Indikator KPI</a>

      @if($currentUser->hasRole('supervisor'))
        <a href="{{ route('assessments.team') }}" class="nav-link {{ request()->routeIs('assessments.team', 'assessments.edit') ? 'active' : '' }}">Penilaian Tim</a>
        <a href="{{ route('spv-evaluation.results') }}" class="nav-link {{ request()->routeIs('spv-evaluation.results') ? 'active' : '' }}">Hasil Evaluasi SPV</a>
      @endif

      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('assessments.recap') }}" class="nav-link {{ request()->routeIs('assessments.recap') ? 'active' : '' }}">Rekap Penilaian</a>
      @endif

      @if($currentUser->hasRole('karyawan'))
        <a href="{{ route('assessments.my-results') }}" class="nav-link {{ request()->routeIs('assessments.my-results', 'assessments.detail') ? 'active' : '' }}">Hasil Penilaian Saya</a>
        <a href="{{ route('spv-evaluation.index') }}" class="nav-link {{ request()->routeIs('spv-evaluation.index') ? 'active' : '' }}">Evaluasi SPV</a>
      @endif

      <a href="{{ route('warning-letters.index') }}" class="nav-link {{ request()->routeIs('warning-letters.*') ? 'active' : '' }}">Surat Peringatan</a>
    </nav>

    <div class="sidebar-period-card">
      <p style="font-size: 10px; font-weight: 700;">PERIODE AKTIF</p>
      @if($openPeriod)
        <p style="font-size: 14px; font-weight: 700; margin: 4px 0;">{{ $openPeriod->name }}</p>
        <p class="text-muted" style="font-size: 11px;">Status: Terbuka</p>
      @else
        <p style="font-size: 13px; font-weight: 600; margin: 4px 0;">Tidak ada periode terbuka</p>
      @endif
    </div>

    <form action="{{ route('logout') }}" method="POST" style="margin-top: 12px;">
      @csrf
      <button type="submit" class="nav-link" style="color: var(--danger);">Keluar Akun ↗</button>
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
        <span class="brand-title" style="font-size: 18px;">MEGA JAYA</span>
      </div>
      <div class="user-badge">
        <span class="badge">{{ $currentUser->role_label }}</span>
        <div class="user-badge-meta">
          <p class="text-sm font-semibold">{{ $currentUser->name }}</p>
          <p class="text-xs text-muted">{{ $currentUser->nik }}</p>
        </div>
      </div>
    </header>

    <div class="mobile-nav-bar">
      <a href="{{ route('dashboard') }}" class="mobile-nav-btn {{ request()->routeIs('dashboard') ? 'active' : '' }}">Beranda</a>
      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('employees.index') }}" class="mobile-nav-btn {{ request()->routeIs('employees.*') ? 'active' : '' }}">Karyawan</a>
      @endif
      @if($currentUser->hasRole('manager_hrd'))
        <a href="{{ route('approvals.index') }}" class="mobile-nav-btn {{ request()->routeIs('approvals.*') ? 'active' : '' }}">ACC Akun</a>
      @endif
      @if($currentUser->hasRole('super_admin'))
        <a href="{{ route('departments.index') }}" class="mobile-nav-btn {{ request()->routeIs('departments.*') ? 'active' : '' }}">Departemen</a>
        <a href="{{ route('periods.index') }}" class="mobile-nav-btn {{ request()->routeIs('periods.*') ? 'active' : '' }}">Periode</a>
      @endif
      <a href="{{ route('kpi.index') }}" class="mobile-nav-btn {{ request()->routeIs('kpi.*') ? 'active' : '' }}">KPI</a>
      @if($currentUser->hasRole('supervisor'))
        <a href="{{ route('assessments.team') }}" class="mobile-nav-btn {{ request()->routeIs('assessments.team', 'assessments.edit') ? 'active' : '' }}">Penilaian Tim</a>
        <a href="{{ route('spv-evaluation.results') }}" class="mobile-nav-btn {{ request()->routeIs('spv-evaluation.results') ? 'active' : '' }}">Evaluasi SPV</a>
      @endif
      @if($currentUser->hasRole('super_admin', 'admin_hrd', 'manager_hrd'))
        <a href="{{ route('assessments.recap') }}" class="mobile-nav-btn {{ request()->routeIs('assessments.recap') ? 'active' : '' }}">Rekap</a>
      @endif
      @if($currentUser->hasRole('karyawan'))
        <a href="{{ route('assessments.my-results') }}" class="mobile-nav-btn {{ request()->routeIs('assessments.my-results', 'assessments.detail') ? 'active' : '' }}">Hasil Saya</a>
        <a href="{{ route('spv-evaluation.index') }}" class="mobile-nav-btn {{ request()->routeIs('spv-evaluation.index') ? 'active' : '' }}">Evaluasi SPV</a>
      @endif
      <a href="{{ route('warning-letters.index') }}" class="mobile-nav-btn {{ request()->routeIs('warning-letters.*') ? 'active' : '' }}">SP</a>
    </div>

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
  </script>
  @stack('scripts')
</body>
</html>
