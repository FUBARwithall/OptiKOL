<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-type="software" data-radius="soft" data-ground="sage" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<title>OptiKOL: Seleksi KOL dan alur kampanye dalam satu sistem</title>
<meta name="description" content="Hitung peringkat kreator dengan 4 kriteria MOORA, kelola deliverable task VT, dan audit kepatuhan brief H+7 secara otomatis.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@400..700&family=JetBrains+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('landing-assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('landing-assets/ui/cards.css') }}">
<link rel="stylesheet" href="{{ asset('landing-assets/motion/motion.css') }}">
<link rel="stylesheet" href="{{ asset('landing-assets/backgrounds/backgrounds.css') }}">
<link rel="stylesheet" href="{{ asset('landing-assets/layout/layout.css') }}">
<style>
:root {
  --p-bg: #f7f9f8; --p-surface: #ebf0ee; --p-ink: #06525c; --p-muted: #2f737d;
  --p-accent: #06525c; --p-accent-ink: #f7f9f8; --p-action: #06525c; --p-action-ink: #f7f9f8;
  --p-inv-bg: #06525c; --p-inv-surface: #205d66; --p-inv-ink: #f7f9f8; --p-inv-muted: #c1d0d2;
  --p-inv-accent: #f7f9f8; --p-inv-accent-ink: #06525c; --p-inv-action: #f7f9f8; --p-inv-action-ink: #06525c;
  --font-display: "Host Grotesk", system-ui, sans-serif;
  --font-text: "Host Grotesk", system-ui, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 500;
  --display-tracking: -0.035em;
  --display-tracking-xl: -0.04em;
}

.mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}

main > :is(section, .section):not(.hero) {
  height: auto !important;
  min-height: 100svh;
}

footer.closing {
  height: auto !important;
  min-height: 0 !important;
  padding-top: 72px !important;
  padding-bottom: 48px !important;
}

footer.closing > .wrap {
  grid-template-rows: auto auto;
  row-gap: 48px;
}

.close__word {
  font-size: clamp(56px, 12vw, 176px);
  line-height: 0.92;
  padding-bottom: 4px;
}

.hero--centred .hero__window {
  background: linear-gradient(180deg, #dde8e4 0%, #ebf0ee 100%);
  border: 1px solid rgb(6 82 92 / .12);
  border-bottom: 0;
}

.ok-win {
  background: #ffffff;
  border: 1px solid rgb(6 82 92 / .12);
  border-bottom: 0;
  border-radius: 14px 14px 0 0;
  box-shadow: 0 24px 60px -24px rgb(6 82 92 / .24);
  overflow: hidden;
}

.ok-win__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 11px 16px;
  border-bottom: 1px solid rgb(6 82 92 / .09);
  background: #f7f9f8;
  font-size: 12px;
  color: var(--p-muted);
}

.ok-win__dots {
  display: flex;
  align-items: center;
  gap: 6px;
}

.ok-win__dots i {
  width: 8px;
  height: 8px;
  border-radius: 99px;
  background: rgb(6 82 92 / .2);
  display: block;
}

.ok-win__title {
  color: var(--p-ink);
  font-weight: 500;
}

.ok-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  text-align: left;
}

.ok-table th {
  padding: 10px 16px;
  font: 500 11px/1.2 var(--font-mono);
  text-transform: uppercase;
  letter-spacing: .04em;
  color: var(--p-muted);
  border-bottom: 1px solid rgb(6 82 92 / .08);
  background: #fbfcfc;
}

.ok-table td {
  padding: 12px 16px;
  border-bottom: 1px solid rgb(6 82 92 / .07);
  color: #0f2f35;
  vertical-align: middle;
}

.ok-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 9px;
  border-radius: 99px;
  font: 500 11px/1.2 var(--font-mono);
  background: #ebf0ee;
  color: #06525c;
  white-space: nowrap;
}

.ok-badge--active {
  background: #06525c;
  color: #f7f9f8;
}

/* App Frame Section (#seleksi) */
.ok-app {
  display: grid;
  grid-template-columns: 300px minmax(0, 1fr);
  background: #ffffff;
  border: 1px solid rgb(6 82 92 / .12);
  border-radius: var(--r-card);
  overflow: hidden;
  box-shadow: 0 24px 56px -32px rgb(6 82 92 / .18);
}

.ok-app__side {
  padding: 24px;
  background: #f2f6f5;
  border-right: 1px solid rgb(6 82 92 / .1);
  display: grid;
  gap: 18px;
  align-content: start;
}

.ok-app__main {
  padding: 24px;
  display: grid;
  gap: 18px;
  align-content: start;
}

.ok-weight {
  display: grid;
  gap: 6px;
}

.ok-weight__row {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  color: var(--p-ink);
}

.ok-bar {
  height: 6px;
  border-radius: 99px;
  background: rgb(6 82 92 / .12);
  overflow: hidden;
}

.ok-bar > i {
  display: block;
  height: 100%;
  border-radius: 99px;
  background: var(--p-ink);
}

.ok-bundle-box {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 12px;
  background: #ebf0ee;
}

/* Workflow Bento (#workflow) */
.ok-bento {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  gap: 20px;
  align-items: stretch;
}

.ok-bento > .card {
  display: flex;
  flex-direction: column;
}

.ok-bento__wide {
  grid-column: span 7;
}

.ok-bento__side {
  grid-column: span 5;
}

.ok-panel-ui {
  margin-top: auto;
  padding-top: 16px;
}

.ok-panel-ui__inner {
  background: #ffffff;
  border: 1px solid rgb(6 82 92 / .1);
  border-radius: 12px;
  padding: 16px;
  display: grid;
  gap: 10px;
}

.ok-task-row {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 12px;
  align-items: center;
  padding: 10px 12px;
  border-radius: 10px;
  background: #f7f9f8;
  border: 1px solid rgb(6 82 92 / .08);
  font-size: 13px;
}

.ok-review-note {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  background: #f7f9f8;
  border: 1px solid rgb(6 82 92 / .08);
  font-size: 13px;
}

.ok-timecode {
  padding: 2px 7px;
  border-radius: 6px;
  background: #06525c;
  color: #f7f9f8;
  font: 500 11px/1.4 var(--font-mono);
  flex-shrink: 0;
}

/* Dark Band Audit (#audit) */
.ok-audit-grid {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  gap: 20px;
  align-items: stretch;
}

.ok-audit-flow {
  grid-column: span 5;
  display: grid;
  grid-template-rows: repeat(3, 1fr);
  gap: 12px;
}

.ok-audit-card {
  grid-column: span 7;
  background: var(--p-inv-surface);
  border: 1px solid rgb(247 249 248 / .14);
  border-radius: var(--r-card);
  padding: 24px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 18px;
}

.ok-step-box {
  padding: 16px 18px;
  border-radius: 12px;
  background: rgb(247 249 248 / .06);
  border: 1px solid rgb(247 249 248 / .12);
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 4px;
}

.ok-audit-checks {
  display: grid;
  gap: 8px;
  padding-top: 14px;
  border-top: 1px solid rgb(247 249 248 / .12);
}

.ok-audit-check {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
  color: var(--p-inv-muted);
}

.ok-score-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.ok-score-tile {
  padding: 14px;
  border-radius: 10px;
  background: rgb(6 82 92 / .55);
  border: 1px solid rgb(247 249 248 / .12);
}

.ok-score-tile strong {
  display: block;
  font: 500 24px/1.1 var(--font-display);
  color: #f7f9f8;
  margin-top: 6px;
}

@media (max-width: 1023px) {
  main > :is(section, .section):not(.hero),
  footer.closing {
    height: auto !important;
    min-height: 0 !important;
  }
  .ok-app {
    grid-template-columns: 1fr;
  }
  .ok-app__side {
    border-right: 0;
    border-bottom: 1px solid rgb(6 82 92 / .1);
  }
  .ok-bento__wide,
  .ok-bento__side,
  .ok-audit-flow,
  .ok-audit-card {
    grid-column: span 12;
  }
}

@media (max-width: 639px) {
  .ok-hide-sm {
    display: none;
  }
  .ok-score-row {
    grid-template-columns: 1fr;
  }
  .ok-table th,
  .ok-table td {
    padding: 10px 10px;
    font-size: 12px;
  }
}
</style>
</head>
<body id="top">
<!-- type: software
     deal: hero centred, nav nav-centre, close close-word, footer footer-columns, rhythm space, buttons tonal, mark arc -->

<header class="nav nav--centre">
  <div class="wrap nav__bar">
    <a class="nav__logo" href="#top">
      <span class="mark" data-mark="arc" aria-hidden="true"></span>
      OptiKOL
    </a>

    <nav class="nav__links" aria-label="Utama">
      <div class="nav__item"><a class="nav__link" href="#seleksi">Seleksi KOL</a></div>
      <div class="nav__item"><a class="nav__link" href="#workflow">Task &amp; Portal</a></div>
      <div class="nav__item"><a class="nav__link" href="#audit">Audit H+7</a></div>
    </nav>

    <div class="nav__actions">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn--primary">Buka Dashboard</a>
      @else
        @if (Route::has('login'))
          <a href="{{ route('login') }}" class="nav__link">Masuk</a>
        @endif
        @if (Route::has('register'))
          <a href="{{ route('register') }}" class="btn btn--primary">Daftar Akun</a>
        @endif
      @endauth
    </div>

    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
        <path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
    </button>
  </div>
</header>

<main>
  {{-- Screen 1: Centred Hero + Rising Live Product Window --}}
  <section class="hero hero--centred" aria-labelledby="hero-h">
    <div class="wrap">
      <div class="hero-text">
        <div class="hero__c">
          <a class="pill" href="#seleksi"><span>Sistem Pendukung Keputusan KOL</span></a>
          <h1 id="hero-h">Seleksi KOL dan alur kampanye</h1>
          <p class="hero__lead">Hitung peringkat kreator dengan 4 kriteria MOORA, kelola deliverable task VT, dan audit kepatuhan brief H+7 secara otomatis.</p>
          <div class="btn-row">
            @auth
              <a href="{{ route('dashboard') }}" class="btn btn--primary">Buka Dashboard</a>
            @else
              <a href="{{ route('login') }}" class="btn btn--primary">Masuk ke Platform</a>
              @if (Route::has('register'))
                <a href="{{ route('register') }}" class="btn btn--secondary">Buat Akun Baru</a>
              @endif
            @endauth
          </div>
        </div>

        <div class="hero__window" role="img" aria-label="Tabel peringkat MOORA untuk kampanye peluncuran produk">
          <div class="ly-piece ok-win" aria-hidden="true">
            <div class="ok-win__bar">
              <div class="ok-win__dots"><i></i><i></i><i></i></div>
              <span class="ok-win__title">Campaign: Peluncuran Everyday Backpack 25L</span>
              <span class="mono ok-hide-sm">Plafon Rp 15.000.000</span>
            </div>
            <table class="ok-table">
              <thead>
                <tr>
                  <th>Kreator</th>
                  <th class="ok-hide-sm">Niche Persona</th>
                  <th class="ok-hide-sm">Rate Card</th>
                  <th class="ok-hide-sm">Est. CPM</th>
                  <th>ER</th>
                  <th>Skor MOORA</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><strong>@radityaditya</strong> <span class="mono" style="color:var(--p-muted);font-size:11px;">TikTok</span></td>
                  <td class="ok-hide-sm">Travel &amp; Outdoor</td>
                  <td class="mono ok-hide-sm">Rp 4.200.000</td>
                  <td class="mono ok-hide-sm">Rp 13.800</td>
                  <td class="mono">4.92%</td>
                  <td><span class="ok-badge ok-badge--active">0.864 · #1</span></td>
                </tr>
                <tr>
                  <td><strong>@nadia.commute</strong> <span class="mono" style="color:var(--p-muted);font-size:11px;">TikTok</span></td>
                  <td class="ok-hide-sm">Daily Commuter</td>
                  <td class="mono ok-hide-sm">Rp 2.800.000</td>
                  <td class="mono ok-hide-sm">Rp 15.100</td>
                  <td class="mono">4.45%</td>
                  <td><span class="ok-badge">0.819 · #2</span></td>
                </tr>
                <tr>
                  <td><strong>@fajar.gear</strong> <span class="mono" style="color:var(--p-muted);font-size:11px;">Instagram</span></td>
                  <td class="ok-hide-sm">Tech &amp; Gear Reviewer</td>
                  <td class="mono ok-hide-sm">Rp 3.500.000</td>
                  <td class="mono ok-hide-sm">Rp 16.400</td>
                  <td class="mono">3.88%</td>
                  <td><span class="ok-badge">0.781 · #3</span></td>
                </tr>
                <tr>
                  <td><strong>@sinta.style</strong> <span class="mono" style="color:var(--p-muted);font-size:11px;">TikTok</span></td>
                  <td class="ok-hide-sm">Fashion &amp; Styling</td>
                  <td class="mono ok-hide-sm">Rp 2.500.000</td>
                  <td class="mono ok-hide-sm">Rp 17.900</td>
                  <td class="mono">3.64%</td>
                  <td><span class="ok-badge">0.742 · #4</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- Screen 2: App-Frame (MOORA DSS & Budget Bundle) --}}
  <section class="section" id="seleksi" aria-labelledby="seleksi-h">
    <div class="wrap">
      <div class="section-head">
        <span class="t-label">01 · DSS &amp; Bundle Anggaran</span>
        <h2 id="seleksi-h">Pemeringkatan MOORA berbasis data aktual</h2>
        <p class="t-lead">Sesuaikan bobot kriteria untuk setiap kampanye lalu susun kombinasi kreator paling efisien sesuai plafon biaya.</p>
      </div>

      <div class="ok-app">
        <aside class="ok-app__side">
          <div>
            <div class="t-label">Bobot Kriteria Aktif</div>
            <p style="font-size:13px;color:var(--p-muted);margin-top:4px;">Normalisasi vektor otomatis dari metrik sosial kreator.</p>
          </div>

          <div class="ok-weight">
            <div class="ok-weight__row"><span>Kecocokan Persona</span><strong class="mono">30%</strong></div>
            <div class="ok-bar"><i style="width:75%"></i></div>
          </div>
          <div class="ok-weight">
            <div class="ok-weight__row"><span>Efisiensi CPM (Cost)</span><strong class="mono">25%</strong></div>
            <div class="ok-bar"><i style="width:62%"></i></div>
          </div>
          <div class="ok-weight">
            <div class="ok-weight__row"><span>Engagement Rate</span><strong class="mono">25%</strong></div>
            <div class="ok-bar"><i style="width:62%"></i></div>
          </div>
          <div class="ok-weight">
            <div class="ok-weight__row"><span>Rehire Score Historis</span><strong class="mono">20%</strong></div>
            <div class="ok-bar"><i style="width:50%"></i></div>
          </div>
        </aside>

        <div class="ok-app__main">
          <div class="ok-bundle-box">
            <div>
              <div class="t-label">Rekomendasi Bundle Optimal</div>
              <div style="font-size:15px;font-weight:500;color:var(--p-ink);margin-top:2px;">3 kreator terpilih dalam plafon Rp 10.500.000</div>
            </div>
            <span class="ok-badge ok-badge--active">Est. 685.000 Views</span>
          </div>

          <table class="ok-table">
            <thead>
              <tr>
                <th>Kreator Terpilih</th>
                <th class="ok-hide-sm">Produk Fokus</th>
                <th class="ok-hide-sm">Avg Views</th>
                <th>Rate Agreed</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>@radityaditya</strong></td>
                <td class="ok-hide-sm">Everyday Backpack 25L</td>
                <td class="mono ok-hide-sm">304.200</td>
                <td class="mono">Rp 4.200.000</td>
                <td><span class="ok-badge ok-badge--active">Contracted</span></td>
              </tr>
              <tr>
                <td><strong>@nadia.commute</strong></td>
                <td class="ok-hide-sm">Waterproof Sling Bag</td>
                <td class="mono ok-hide-sm">185.400</td>
                <td class="mono">Rp 2.800.000</td>
                <td><span class="ok-badge">SoW Sent</span></td>
              </tr>
              <tr>
                <td><strong>@fajar.gear</strong></td>
                <td class="ok-hide-sm">Tech Organizer Pouch</td>
                <td class="mono ok-hide-sm">195.800</td>
                <td class="mono">Rp 3.500.000</td>
                <td><span class="ok-badge">Negotiating</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  {{-- Screen 3: Multi-Task VT & Creator Portal --}}
  <section class="section" id="workflow" aria-labelledby="workflow-h">
    <div class="wrap">
      <div class="section-head">
        <span class="t-label">02 · Eksekusi &amp; Creator Portal</span>
        <h2 id="workflow-h">Kontrol produksi dari SoW hingga konten tayang</h2>
        <p class="t-lead">Pecah kontrak kreator menjadi beberapa task VT terpisah dengan tenggat, konsep kreatif, dan review video ber-timestamp.</p>
      </div>

      <div class="ok-bento">
        <article class="card ok-bento__wide">
          <div class="t-label">Multi-Task Deliverables</div>
          <h3 class="t-card" style="margin-top:6px;">Lacak progres tiap video dalam satu deal kreator</h3>
          <p style="font-size:14px;color:var(--p-muted);margin-top:6px;">Setiap task memiliki brief, platform, tenggat, dan status review masing-masing tanpa mencampur riwayat revisi.</p>

          <div class="ok-panel-ui">
            <div class="ok-panel-ui__inner">
              <div class="ok-task-row">
                <span class="ok-badge ok-badge--active">Task #1</span>
                <div><strong>VT Review Kompartemen Laptop</strong><div style="font-size:12px;color:var(--p-muted);">TikTok · Tenggat 12 Des</div></div>
                <span class="ok-badge">Approved</span>
              </div>
              <div class="ok-task-row">
                <span class="ok-badge">Task #2</span>
                <div><strong>VT Uji Tahan Percikan Air</strong><div style="font-size:12px;color:var(--p-muted);">TikTok · Tenggat 18 Des</div></div>
                <span class="ok-badge">In Review (v2)</span>
              </div>
              <div class="ok-task-row">
                <span class="ok-badge">Task #3</span>
                <div><strong>Reels Outfit Komuter Harian</strong><div style="font-size:12px;color:var(--p-muted);">Instagram · Tenggat 24 Des</div></div>
                <span class="ok-badge">Pending Draft</span>
              </div>
            </div>
          </div>
        </article>

        <article class="card ok-bento__side">
          <div class="t-label">Timestamped Video Review</div>
          <h3 class="t-card" style="margin-top:6px;">Catatan revisi tepat di detik video</h3>
          <p style="font-size:14px;color:var(--p-muted);margin-top:6px;">Tim internal memberi feedback per detik, lalu kreator mengunggah versi baru lewat Creator Portal.</p>

          <div class="ok-panel-ui">
            <div class="ok-panel-ui__inner">
              <div class="ok-review-note">
                <span class="ok-timecode">00:04</span>
                <div><strong>Hook visual terlalu gelap</strong><div style="font-size:12px;color:var(--p-muted);">Selesai diperbaiki pada Draft v2</div></div>
              </div>
              <div class="ok-review-note">
                <span class="ok-timecode">00:19</span>
                <div><strong>Sebutkan fitur saku tahan air</strong><div style="font-size:12px;color:var(--p-muted);">Menunggu konfirmasi reviewer</div></div>
              </div>
              <div class="ok-review-note">
                <span class="ok-timecode">00:34</span>
                <div><strong>Tampilkan CTA keranjang kuning</strong><div style="font-size:12px;color:var(--p-muted);">Terverifikasi sesuai SoW</div></div>
              </div>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>

  {{-- Screen 4: Dark Band — H+7 Tracking & Gemini AI Audit --}}
  <section class="section ground-inverse" id="audit" aria-labelledby="audit-h">
    <div class="wrap">
      <div class="section-head">
        <span class="t-label">03 · Tracking H+7 &amp; Evaluasi AI</span>
        <h2 id="audit-h">Audit performa dan kepatuhan brief pasca-tayang</h2>
        <p class="t-lead">Tarik metrik aktual 7 hari setelah konten tayang via Apify, lalu evaluasi sentimen komentar dan kelayakan rehire bersama Gemini AI.</p>
      </div>

      <div class="ok-audit-grid">
        <div class="ok-audit-flow">
          <div class="ok-step-box">
            <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">LANGKAH 01</span>
            <strong style="color:#f7f9f8;">Live URL Terdaftar</strong>
            <span style="font-size:13px;color:var(--p-inv-muted);">Jadwal scrape H+7 dibuat otomatis saat kreator mengirim tautan konten tayang.</span>
          </div>
          <div class="ok-step-box">
            <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">LANGKAH 02</span>
            <strong style="color:#f7f9f8;">Pengambilan Metrik Apify</strong>
            <span style="font-size:13px;color:var(--p-inv-muted);">Views, likes, komentar, share, dan sampel komentar publik ditarik ke database.</span>
          </div>
          <div class="ok-step-box">
            <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">LANGKAH 03</span>
            <strong style="color:#f7f9f8;">Evaluasi Gemini AI</strong>
            <span style="font-size:13px;color:var(--p-inv-muted);">Menghasilkan skor kepatuhan brief, sentimen audiens, dan rekomendasi rehire.</span>
          </div>
        </div>

        <div class="ok-audit-card">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div>
              <div class="mono" style="font-size:11px;color:var(--p-inv-muted);">HASIL AUDIT H+7 · @RADITYADITYA</div>
              <div style="font-size:16px;font-weight:500;color:#f7f9f8;margin-top:2px;">VT Review Everyday Backpack 25L</div>
            </div>
            <span class="ok-badge" style="background:#f7f9f8;color:#06525c;">Direkomendasikan Rehire</span>
          </div>

          <div class="ok-score-row">
            <div class="ok-score-tile">
              <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">BRIEF COMPLIANCE</span>
              <strong class="mono">92 / 100</strong>
            </div>
            <div class="ok-score-tile">
              <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">REHIRE SCORE</span>
              <strong class="mono">4.6 / 5.0</strong>
            </div>
            <div class="ok-score-tile">
              <span class="mono" style="font-size:11px;color:var(--p-inv-muted);">SENTIMEN POSITIF</span>
              <strong class="mono">84.2%</strong>
            </div>
          </div>

          <p style="font-size:13px;color:var(--p-inv-muted);line-height:1.6;">
            Seluruh poin wajib SoW tersampaikan di 25 detik pertama. Mayoritas komentar menanyakan kapasitas laptop 15 inci dan tautan pembelian produk.
          </p>

          <div class="ok-audit-checks">
            <div class="ok-audit-check">
              <span>Hook &amp; penyebutan produk di 25 detik awal</span>
              <strong class="mono" style="color:#f7f9f8;">Terpenuhi</strong>
            </div>
            <div class="ok-audit-check">
              <span>Demonstrasi kompartemen laptop &amp; bahan tahan air</span>
              <strong class="mono" style="color:#f7f9f8;">Terpenuhi</strong>
            </div>
            <div class="ok-audit-check">
              <span>Ajakan klik keranjang &amp; kesesuaian caption</span>
              <strong class="mono" style="color:#f7f9f8;">Terpenuhi</strong>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer closing">
  <div class="wrap">
    <div class="closing__cta">
      <div class="section-head section-head--split">
        <div>
          <h2>Mulai kelola kampanye KOL lebih terukur</h2>
          <p class="t-lead" style="margin-top:8px;">Masuk dengan akun tim atau daftarkan akun baru untuk mengakses workspace OptiKOL.</p>
        </div>
        <div class="btn-row">
          @auth
            <a href="{{ route('dashboard') }}" class="btn btn--primary">Buka Dashboard</a>
          @else
            <a href="{{ route('login') }}" class="btn btn--primary">Masuk ke Platform</a>
          @endauth
        </div>
      </div>
      <div class="close__word" aria-hidden="true">OptiKOL</div>
    </div>

    <div class="closing__links">
      <div class="grid">
        <div class="footer__col span-6">
          <a class="nav__logo" href="#top">
            <span class="mark" data-mark="arc" aria-hidden="true"></span>
            OptiKOL
          </a>
          <p class="footer__lede" style="margin-top:10px;">
            Sistem pendukung keputusan pemilihan KOL dan manajemen workflow kampanye end-to-end.
          </p>
        </div>
        <div class="footer__col span-3">
          <p class="t-label">Alur Sistem</p>
          <ul class="footer__list">
            <li><a href="#seleksi">Seleksi MOORA</a></li>
            <li><a href="#workflow">Task VT &amp; Portal</a></li>
            <li><a href="#audit">Tracking &amp; Audit H+7</a></li>
          </ul>
        </div>
        <div class="footer__col span-3">
          <p class="t-label">Akses Akun</p>
          <ul class="footer__list">
            @auth
              <li><a href="{{ route('dashboard') }}">Buka Dashboard</a></li>
            @else
              <li><a href="{{ route('login') }}">Masuk</a></li>
              @if (Route::has('register'))
                <li><a href="{{ route('register') }}">Daftar Akun</a></li>
              @endif
            @endauth
          </ul>
        </div>
      </div>

      <div class="footer__legal">
        <span>OptiKOL · KOL Decision &amp; Campaign Platform</span>
        <span>Laravel · Livewire · PostgreSQL</span>
      </div>
    </div>
  </div>
</footer>

<script type="module" src="{{ asset('landing-assets/system.js') }}"></script>
<script type="module" src="{{ asset('landing-assets/motion/motion.js') }}"></script>
</body>
</html>
