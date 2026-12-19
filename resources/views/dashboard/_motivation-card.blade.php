<div class="motivation-card">
  <div>
    <h3 class="text-lg font-bold" style="line-height: 1.3;">Terus Dukung Kinerja Terbaik!</h3>
    <p class="text-xs text-muted" style="margin-top: 6px; line-height: 1.5;">
      Bersama kita wujudkan evaluasi yang objektif, transparan, dan performa tim yang semakin baik.
    </p>
    <a href="{{ $ctaUrl ?? route('kpi.index') }}" class="btn btn-primary btn-sm" style="margin-top: 14px;">{{ $ctaLabel ?? 'Lihat Indikator KPI →' }}</a>
  </div>
  <div aria-hidden="true" style="flex-shrink: 0;">
    <svg width="72" height="72" viewBox="0 0 72 72" fill="none">
      <circle cx="36" cy="36" r="32" fill="#fcfaf6" opacity="0.65"/>
      <path d="M24 20h24v12c0 7.7-5.4 14-12 14s-12-6.3-12-14V20z" fill="#dcb9a1" stroke="#4b342c" stroke-width="2"/>
      <path d="M24 24h-6c0 6 3 10 6 10M48 24h6c0 6-3 10-6 10" stroke="#4b342c" stroke-width="2" stroke-linecap="round"/>
      <path d="M36 46v8M28 54h16" stroke="#4b342c" stroke-width="2.2" stroke-linecap="round"/>
      <polygon points="36,25 38,30 43,30 39,33 40.5,38 36,35 31.5,38 33,33 29,30 34,30" fill="#4b342c"/>
    </svg>
  </div>
</div>
