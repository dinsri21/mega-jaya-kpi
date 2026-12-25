<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Masuk') — Mega Jaya SDM & Kinerja</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/megajaya.css') }}">
</head>
<body>
  <div class="auth-grid">
    <section class="login-hero">
      <div style="display: flex; align-items: center; gap: 12px; position: relative; z-index: 2;">
        <div class="sidebar-logo-mark" style="width: 42px; height: 42px; border-radius: 12px;">MJ</div>
        <div>
          <p class="brand-title" style="line-height: 1.1;">MEGA JAYA</p>
          <p class="brand-subtitle">SISTEM INFORMASI SUMBER DAYA MANUSIA</p>
        </div>
      </div>

      <div class="hero-content">
        <h1 class="hero-headline">
          Kinerja terukur.<br>
          Potensi bertumbuh.
        </h1>
        <p class="hero-desc">
          Satu ruang terpadu untuk penilaian yang objektif, transparan, dan selaras dengan tujuan bersama.
        </p>

        <div class="login-feature-pills">
          <span class="login-feature-pill">● Evaluasi KPI Terstruktur</span>
          <span class="login-feature-pill">● Evaluasi SPV Anonim</span>
          <span class="login-feature-pill">● Laporan Real-Time</span>
        </div>

        <div class="login-3d-stage" aria-hidden="true">
          <svg class="login-3d-float" width="380" height="176" viewBox="0 0 380 176" fill="none">
            <!-- Back Layered 3D Card -->
            <rect x="26" y="24" width="328" height="136" rx="18" fill="#3a2720" opacity="0.7"/>
            <!-- Main 3D Card -->
            <rect x="14" y="14" width="328" height="136" rx="18" fill="#fcfaf6" stroke="#dcb9a1" stroke-width="1.5"/>

            <!-- Header inside card -->
            <rect x="34" y="34" width="110" height="10" rx="5" fill="#4b342c"/>
            <rect x="34" y="50" width="74" height="7" rx="3.5" fill="#c9bca9"/>

            <!-- Upright 3D Bars -->
            <rect x="34" y="94" width="26" height="36" rx="6" fill="#dcb9a1"/>
            <rect x="68" y="80" width="26" height="50" rx="6" fill="#c79e82"/>
            <rect x="102" y="68" width="26" height="62" rx="6" fill="#7a6259"/>
            <rect x="136" y="54" width="26" height="76" rx="6" fill="#4b342c"/>

            <!-- Score Pill Card on Right -->
            <rect x="192" y="42" width="128" height="86" rx="14" fill="#f3eee2" stroke="#ded5c7" stroke-width="1.2"/>
            <circle cx="222" cy="72" r="14" fill="#e8f5e9"/>
            <path d="M216 72l4 4 8-8" stroke="#2e7d32" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <text x="244" y="68" fill="#7a6259" font-family="Inter, sans-serif" font-size="9" font-weight="700">SKOR KPI</text>
            <text x="244" y="85" fill="#4b342c" font-family="Inter, sans-serif" font-size="17" font-weight="800">92.4%</text>
            <rect x="208" y="102" width="96" height="8" rx="4" fill="#e8e1d1"/>
            <rect x="208" y="102" width="78" height="8" rx="4" fill="#2e7d32"/>
          </svg>
        </div>
      </div>

      <p class="brand-subtitle" style="position: relative; z-index: 2;">PT MEGA JAYA &nbsp;/&nbsp; SDM & KINERJA</p>
    </section>

    <section class="login-form-wrapper">
      <svg class="login-wave-top" viewBox="0 0 430 140" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 0H185C150 48 92 78 0 112V0Z" fill="#dcb9a1" opacity="0.45"/>
        <path d="M0 0H120C95 36 52 58 0 80V0Z" fill="#c79e82" opacity="0.35"/>
      </svg>

      <svg class="login-wave-bottom" viewBox="0 0 430 110" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 64C120 26 260 92 430 34V110H0V64Z" fill="#dcb9a1" opacity="0.35"/>
        <path d="M0 84C150 48 290 102 430 56V110H0V84Z" fill="#4b342c" opacity="0.85"/>
      </svg>

      <div class="login-stage">
        <div class="mobile-login-brand">
          <div class="sidebar-logo-mark" style="width: 48px; height: 48px; border-radius: 13px; background-color: var(--bg-dark); color: var(--text-light); font-size: 17px;">MJ</div>
          <span class="brand-divider-v"></span>
          <div>
            <p class="brand-title" style="font-size: 22px; line-height: 1.1; color: var(--text-dark);">Mega Jaya</p>
            <p class="text-xs text-muted" style="margin-top: 2px;">Sistem Informasi SDM & Kinerja</p>
          </div>
        </div>

        @yield('before-card')

        <div class="login-card-outer">
          <div class="login-card-inner">
            @yield('content')
          </div>
        </div>

        <div class="login-footer-divider">Mega Jaya</div>
      </div>
    </section>
  </div>

  <script>
    document.querySelectorAll('.password-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const input = this.parentElement.querySelector('input');
        const eyeOpen = this.querySelector('.icon-eye-open');
        const eyeClosed = this.querySelector('.icon-eye-closed');
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        if (eyeOpen && eyeClosed) {
          eyeOpen.classList.toggle('hidden', isHidden);
          eyeClosed.classList.toggle('hidden', !isHidden);
        }
      });
    });
  </script>
</body>
</html>
