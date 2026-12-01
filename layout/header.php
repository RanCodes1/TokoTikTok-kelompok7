<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($judul_halaman ?? 'TikTok Shop by Nenikartika') ?></title>
  
  <!-- Google Fonts: Source Sans 3 -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Chart.js CDN (untuk Dashboard & Grafik Laporan) -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  
  <style>
    :root {
      --navy-dark: #0a1128;
      --navy-main: #101d42;
      --navy-subtle: #1c2d5a;
      --yellow-accent: #f59e0b;
      --yellow-line: #fbbf24;
      --bg-light: #f8fafc;
      --card-bg: #ffffff;
      --border-color: #e2e8f0;
      
      /* Status Colors */
      --st-kuning: #d97706;
      --st-kuning-bg: #fef3c7;
      --st-biru: #0284c7;
      --st-biru-bg: #e0f2fe;
      --st-oranye: #ea580c;
      --st-oranye-bg: #ffedd5;
      --st-indigo: #4338ca;
      --st-indigo-bg: #e0e7ff;
      --st-hijau: #15803d;
      --st-hijau-bg: #dcfce7;
      --st-merah: #dc2626;
      --st-merah-bg: #fee2e2;
    }
    
    body {
      font-family: 'Source Sans 3', 'Source Sans Pro', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: var(--bg-light);
      color: #0f172a;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      -webkit-font-smoothing: antialiased;
    }
    
    /* ── Navbar ── */
    .navbar-custom {
      background-color: var(--navy-dark);
      border-bottom: 1px solid rgba(255, 255, 255, 0.07);
      padding-top: 0.9rem;
      padding-bottom: 0.9rem;
    }
    
    /* Brand: TikTokShop + by Nenikartika */
    .brand-title {
      font-size: 1.5rem;
      font-weight: 800;
      color: #ffffff;
      letter-spacing: -0.4px;
      line-height: 1;
    }
    .brand-sub {
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--yellow-line);
      margin-left: 5px;
      letter-spacing: 0.1px;
      line-height: 1;
      white-space: nowrap;
    }
    
    .nav-link {
      font-weight: 600;
      font-size: 0.95rem;
      color: #cbd5e1 !important;
      padding: 0.45rem 0.95rem !important;
      border-radius: 4px;
      transition: all 0.18s ease;
    }
    .nav-link:hover, .nav-link.active {
      color: #ffffff !important;
      background-color: rgba(255, 255, 255, 0.08);
    }
    
    /* ── Hierarki Judul ── */
    .display-title {
      color: var(--navy-dark);
      font-weight: 800;
      letter-spacing: -0.5px;
    }
    .display-sub {
      color: #334155 !important;
      font-weight: 600;
      font-size: 1rem;
    }

    /* ── Card: Kotak rapi tegas ── */
    .card {
      border: 1px solid var(--border-color);
      border-radius: 4px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
      background-color: var(--card-bg);
    }

    /* ── Diskon Badge: Kotak tegas ── */
    .badge-diskon {
      background-color: var(--navy-dark);
      color: #ffffff;
      border-radius: 4px;
      padding: 0.28rem 0.65rem;
      font-weight: 700;
      font-size: 0.82rem;
      border-left: 3px solid var(--yellow-line);
      display: inline-block;
    }

    /* ── Tag Kategori Solid: Kotak tegas ── */
    .tag-kat-solid {
      border-radius: 4px;
      padding: 0.25rem 0.65rem;
      font-weight: 700;
      font-size: 0.78rem;
      color: #ffffff !important;
      letter-spacing: 0.3px;
      display: inline-block;
    }
    .tag-kat-kaos   { background-color: #1e3a8a; }
    .tag-kat-kemeja { background-color: #0f766e; }
    .tag-kat-celana { background-color: #4338ca; }
    .tag-kat-jaket  { background-color: #1e293b; border: 1px solid #475569; }
    .tag-kat-dress  { background-color: #831843; }
    .tag-kat-lain   { background-color: #334155; }

    /* ── Status Badge Transaksi: Kotak rapi ── */
    .badge-st-menunggu {
      background-color: var(--st-kuning-bg);
      color: var(--st-kuning);
      border: 1px solid #fcd34d;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }
    .badge-st-diproses {
      background-color: var(--st-biru-bg);
      color: var(--st-biru);
      border: 1px solid #7dd3fc;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }
    .badge-st-dikemas {
      background-color: var(--st-oranye-bg);
      color: var(--st-oranye);
      border: 1px solid #fdba74;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }
    .badge-st-dikirim {
      background-color: var(--st-indigo-bg);
      color: var(--st-indigo);
      border: 1px solid #c7d2fe;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }
    .badge-st-selesai {
      background-color: var(--st-hijau-bg);
      color: var(--st-hijau);
      border: 1px solid #86efac;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }
    .badge-st-batal {
      background-color: var(--st-merah-bg);
      color: var(--st-merah);
      border: 1px solid #fca5a5;
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.82rem;
      padding: 0.25rem 0.65rem;
      display: inline-block;
    }

    /* ── Tombol ── */
    .btn {
      border-radius: 4px;
      font-weight: 700;
      font-size: 0.93rem;
      letter-spacing: 0.15px;
      transition: all 0.15s ease-in-out;
    }
    .btn-navy {
      background-color: var(--navy-dark);
      color: #ffffff;
      border: 1px solid var(--navy-dark);
    }
    .btn-navy:hover {
      background-color: var(--navy-main);
      color: #ffffff;
    }

    /* ── Label Section Header ── */
    .section-label {
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.7px;
      text-transform: uppercase;
      color: #64748b;
      margin-bottom: 0.75rem;
    }

    /* ── Stepper Linear Berwarna ── */
    .stepper-container {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      position: relative;
      margin: 1.6rem 0 0.5rem;
    }
    .stepper-container::before {
      content: '';
      position: absolute;
      top: 17px;
      left: 25px;
      right: 25px;
      height: 3px;
      background: #e2e8f0;
      z-index: 1;
    }
    .stepper-line-active {
      position: absolute;
      top: 17px;
      left: 25px;
      height: 3px;
      background: #10b981;
      z-index: 2;
      transition: width 0.3s ease;
    }
    .step-item {
      position: relative;
      z-index: 3;
      text-align: center;
      flex: 1;
    }
    .step-circle {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: #ffffff;
      border: 2.5px solid #cbd5e1;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 8px auto;
      font-weight: 700;
      font-size: 0.9rem;
      color: #64748b;
      transition: all 0.2s;
    }

    /* Definisi warna per tahapan stepper */
    /* Tahap 0: Menunggu Pembayaran (Kuning/Amber) */
    .step-color-0.pending .step-circle { border-color: #fcd34d; color: #d97706; background-color: #fffbeb; }
    .step-color-0.pending .step-label { color: #b45309; }
    .step-color-0.active .step-circle { border-color: #d97706; background-color: #d97706; color: #ffffff; box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.25); }
    .step-color-0.active .step-label { color: #b45309; font-weight: 800; }
    .step-color-0.completed .step-circle { border-color: #d97706; background-color: #d97706; color: #ffffff; }
    .step-color-0.completed .step-label { color: #b45309; font-weight: 700; }

    /* Tahap 1: Diproses (Biru) */
    .step-color-1.pending .step-circle { border-color: #7dd3fc; color: #0284c7; background-color: #f0f9ff; }
    .step-color-1.pending .step-label { color: #0369a1; }
    .step-color-1.active .step-circle { border-color: #0284c7; background-color: #0284c7; color: #ffffff; box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.25); }
    .step-color-1.active .step-label { color: #0369a1; font-weight: 800; }
    .step-color-1.completed .step-circle { border-color: #0284c7; background-color: #0284c7; color: #ffffff; }
    .step-color-1.completed .step-label { color: #0369a1; font-weight: 700; }

    /* Tahap 2: Dikemas (Oranye) */
    .step-color-2.pending .step-circle { border-color: #fdba74; color: #ea580c; background-color: #fff7ed; }
    .step-color-2.pending .step-label { color: #c2410c; }
    .step-color-2.active .step-circle { border-color: #ea580c; background-color: #ea580c; color: #ffffff; box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.25); }
    .step-color-2.active .step-label { color: #c2410c; font-weight: 800; }
    .step-color-2.completed .step-circle { border-color: #ea580c; background-color: #ea580c; color: #ffffff; }
    .step-color-2.completed .step-label { color: #c2410c; font-weight: 700; }

    /* Tahap 3: Dikirim (Indigo) */
    .step-color-3.pending .step-circle { border-color: #a5b4fc; color: #4338ca; background-color: #eef2ff; }
    .step-color-3.pending .step-label { color: #3730a3; }
    .step-color-3.active .step-circle { border-color: #4338ca; background-color: #4338ca; color: #ffffff; box-shadow: 0 0 0 4px rgba(67, 56, 202, 0.25); }
    .step-color-3.active .step-label { color: #3730a3; font-weight: 800; }
    .step-color-3.completed .step-circle { border-color: #4338ca; background-color: #4338ca; color: #ffffff; }
    .step-color-3.completed .step-label { color: #3730a3; font-weight: 700; }

    /* Tahap 4: Selesai (Hijau) */
    .step-color-4.pending .step-circle { border-color: #86efac; color: #15803d; background-color: #f0fdf4; }
    .step-color-4.pending .step-label { color: #166534; }
    .step-color-4.active .step-circle { border-color: #15803d; background-color: #15803d; color: #ffffff; box-shadow: 0 0 0 4px rgba(21, 128, 61, 0.25); }
    .step-color-4.active .step-label { color: #166534; font-weight: 800; }
    .step-color-4.completed .step-circle { border-color: #15803d; background-color: #15803d; color: #ffffff; }
    .step-color-4.completed .step-label { color: #166534; font-weight: 700; }

    .step-label {
      font-size: 0.82rem;
      font-weight: 600;
      margin-top: 3px;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4">
  <div class="container">
    <a class="navbar-brand d-flex align-items-baseline gap-0" href="/tiktok-shop/">
      <span class="brand-title">TikTokShop</span>
      <span class="brand-sub">by Nenikartika</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item">
          <a class="nav-link" href="/tiktok-shop/">Beranda</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/tiktok-shop/produk/">Produk &amp; Varian</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/tiktok-shop/pesanan/">Pesanan</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/tiktok-shop/laporan/">Laporan &amp; Dashboard</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mb-5">
