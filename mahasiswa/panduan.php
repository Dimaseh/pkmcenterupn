<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (!isset($_SESSION['user'])) {
  header('Location: ../login.php');
  exit;
}

$guideUser = $_SESSION['user'];
$guideIsPembimbing = $guideUser['role'] == 'dosen' && isset($guideUser['peran_dosen']) && in_array('pembimbing', $guideUser['peran_dosen']);
if ($guideUser['role'] != 'mahasiswa' && !$guideIsPembimbing) {
  header('Location: ../login.php');
  exit;
}
$guideName = isset($guideUser['nama']) ? $guideUser['nama'] : ($guideIsPembimbing ? 'Dosen Pembimbing' : 'Mahasiswa');
$guideIdentity = isset($guideUser['identitas']) ? $guideUser['identitas'] : $guideUser['id'];

require_once __DIR__ . '/../api/config.php';
$guideSchedule = array();
$guideScheduleQuery = "SELECT js.label, js.tanggal_mulai, js.tanggal_selesai
                       FROM jadwal_seleksi js
                       JOIN periode pe ON pe.id_periode = js.id_periode
                       WHERE pe.status = 'aktif'
                       ORDER BY js.urutan ASC LIMIT 6";
$guideScheduleResult = mysqli_query($conn, $guideScheduleQuery);
if ($guideScheduleResult) {
  while ($scheduleRow = mysqli_fetch_assoc($guideScheduleResult)) {
    $guideSchedule[] = $scheduleRow;
  }
}

$guideTimeline = array(
  array('icon'=>'💡','title'=>'Pendaftaran & Penyusunan','desc'=>'Mahasiswa mendaftar dan menyusun proposal PKM sesuai skema yang dipilih dengan panduan dari dosen pembimbing.'),
  array('icon'=>'📤','title'=>'Unggah Proposal','desc'=>'Kirim dokumen proposal melalui tautan Google Drive. Pastikan seluruh bagian proposal sudah lengkap.'),
  array('icon'=>'📋','title'=>'Penilaian Internal','desc'=>'Dosen reviewer menilai setiap proposal dan memberikan catatan perbaikan bila diperlukan.'),
  array('icon'=>'✏️','title'=>'Revisi Proposal','desc'=>'Mahasiswa melakukan perbaikan berdasarkan catatan reviewer dan mengunggah ulang link proposal yang telah direvisi.'),
  array('icon'=>'⚖️','title'=>'Penjurian Internal oleh Dosen','desc'=>'Dosen melakukan penilaian akhir terhadap proposal yang telah menyelesaikan tahap revisi.'),
  array('icon'=>'📢','title'=>'Pengumuman Hasil','desc'=>'Pengumuman resmi hasil seleksi internal PKM.')
);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Panduan PKM — PKM Center UPNYK" />
  <title>Panduan PKM — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .pembimbing-sidebar { background: var(--navy); color: #fff; }
    .pembimbing-sidebar .sidebar-header { border-bottom:1px solid rgba(255,255,255,0.10); }
    .pembimbing-sidebar .sidebar-brand-name,
    .pembimbing-sidebar .sidebar-brand-sub,
    .pembimbing-sidebar .sidebar-link,
    .pembimbing-sidebar .sidebar-user-name,
    .pembimbing-sidebar .sidebar-user-role,
    .pembimbing-sidebar .nav-icon { color: #fff; }
    .pembimbing-sidebar .sidebar-link { color: rgba(255,255,255,0.72); }
    .pembimbing-sidebar .sidebar-link:hover { background: rgba(255,255,255,0.10); color:#fff; }
    .pembimbing-sidebar .sidebar-link.active { background: rgba(255,255,255,0.15); color:#fff; }
    .pembimbing-sidebar .sidebar-link.active::before { background: var(--gold); }
    .pembimbing-sidebar .sidebar-user { background: rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.08); }
    .pembimbing-sidebar .sidebar-sep { background: rgba(255,255,255,0.08); }

    .panduan-header {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--r-xl);
      padding: 32px;
      margin-bottom: 24px;
      box-shadow: var(--s-sm);
    }
    
    .panduan-title {
      font-size: 28px;
      font-weight: 800;
      color: var(--navy);
      margin-bottom: 20px;
    }
    
    .panduan-text {
      font-size: 15px;
      color: var(--text-body);
      line-height: 1.8;
      margin-bottom: 16px;
    }
    
    .panduan-list {
      list-style-type: decimal;
      margin-left: 24px;
      margin-bottom: 24px;
      color: var(--navy);
      font-weight: 500;
      line-height: 1.8;
    }

    .panduan-list li {
      margin-bottom: 8px;
    }
    
    .panduan-note {
      font-size: 15px;
      color: var(--navy);
    }
    
    /* Responsive Table Panduan */
    @media (max-width: 767px) {
      .panduan-table-wrap table { min-width: unset !important; }
      .panduan-table-wrap thead { display: none; }
      .panduan-table-wrap table, .panduan-table-wrap tbody, .panduan-table-wrap tr, .panduan-table-wrap td { display: block; width: 100%; }
      .panduan-table-wrap tr { margin-bottom: 16px; border: 1px solid #1a5a9c; border-radius: 8px; overflow: hidden; background: #0b5dae; }
      .panduan-table-wrap td { 
        text-align: left !important; 
        padding: 12px 12px 12px 40% !important; 
        border: none !important; 
        border-bottom: 1px solid #1a5a9c !important; 
        position: relative; 
      }
      .panduan-table-wrap td:last-child { border-bottom: none !important; text-align: right !important; padding-left: 12px !important; }
      .panduan-table-wrap td::before { 
        content: attr(data-label); 
        font-weight: bold; 
        position: absolute; 
        left: 12px; 
        top: 12px; 
        color: #FFB703; 
        width: 35%; 
        text-align: left; 
      }
      .panduan-table-wrap td:last-child::before { display: none; }
    }
  
    /* Timeline Jadwal Seleksi */
    .timeline-steps {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-top: 24px;
      position: relative;
    }
    .timeline-steps::before {
      content: '';
      position: absolute;
      top: 38px;
      left: calc(100% / 6);
      right: calc(100% / 6);
      height: 2px;
      background: repeating-linear-gradient(90deg, var(--border) 0, var(--border) 8px, transparent 8px, transparent 16px);
      z-index: 0;
    }
    .timeline-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: var(--r-xl);
      padding: 28px 24px;
      text-align: center;
      position: relative;
      z-index: 1;
      transition: all var(--ease);
    }
    .timeline-card:hover {
      border-color: var(--navy-light);
      box-shadow: var(--s-md);
      transform: translateY(-4px);
    }
    .timeline-card.featured {
      border-color: var(--navy);
      background: var(--navy);
    }
    .timeline-step-number {
      width: 52px;
      height: 52px;
      border-radius: 50%;
      background: var(--navy-light);
      color: var(--navy);
      font-size: 1.125rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 16px;
      border: 3px solid var(--white);
      box-shadow: var(--s-sm);
      position: relative;
      z-index: 1;
    }
    .timeline-card-icon {
      font-size: 28px;
      margin-bottom: 14px;
      display: block;
    }
    .timeline-card-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 8px;
    }
    .timeline-card.featured .timeline-card-title,
    .timeline-card.featured .timeline-card-desc {
      color: var(--white);
    }
    .timeline-card.featured .timeline-card-desc {
      color: rgba(255,255,255,0.75);
    }
    .timeline-card-desc {
      font-size: 13px;
      color: var(--text-body);
      line-height: 1.6;
    }
    .timeline-card-date {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid var(--border);
      font-size: 12px;
      color: var(--text-muted);
      font-weight: 600;
    }
    .timeline-card.featured .timeline-card-date {
      border-top-color: rgba(255,255,255,0.15);
      color: rgba(255,255,255,0.6);
    }
    @media (max-width: 992px) {
      .timeline-steps {
        grid-template-columns: repeat(2, 1fr);
      }
      .timeline-steps::before { display: none; }
    }
    @media (max-width: 640px) {
      .timeline-steps { grid-template-columns: 1fr; }
    }
  </style>
</head>

<body class="dashboard-body">

  <!-- Mobile Overlay -->
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>

  <div class="app-shell">

    <!-- ====================================================
         SIDEBAR
         ==================================================== -->
    <aside class="sidebar<?php echo $guideIsPembimbing ? ' pembimbing-sidebar' : ''; ?>" id="sidebar">
      <div class="sidebar-inner">

        <!-- Logo -->
        <div class="sidebar-header">
          <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo"
            onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
          <div class="sidebar-brand">
            <div class="sidebar-brand-name">PKM Center</div>
            <div class="sidebar-brand-sub"><?php echo $guideIsPembimbing ? 'Panel Pembimbing' : 'UPNYK 2026'; ?></div>
          </div>
        </div>

        <!-- Navigation -->
        <nav class="sidebar-nav">

          <a href="<?php echo $guideIsPembimbing ? '../pembimbing/index.php' : 'indexmhs.php'; ?>" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="link-text">Dashboard</span>
          </a>

          <?php if ($guideIsPembimbing): ?>
          <a href="../pembimbing/mahasiswa.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <span class="link-text">Proposal Mahasiswa</span>
          </a>
          <?php endif; ?>

          <?php if (!$guideIsPembimbing): ?><a href="proposal-tambah.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span class="link-text">Tambah Proposal</span>
          </a><?php endif; ?>

          <?php if (!$guideIsPembimbing): ?><a href="indexmhs.php#daftar" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span class="link-text">Proposal Saya</span>
            <span class="sidebar-badge" id="proposalBadge">0</span>
          </a><?php endif; ?>

          <a href="panduan.php" class="sidebar-link active">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span class="link-text">Panduan PKM</span>
          </a>

          <?php if (!$guideIsPembimbing): ?><a href="indexmhs.php#pengumuman" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
            </svg>
            <span class="link-text">Pengumuman</span>
          </a><?php endif; ?>

          <div class="sidebar-sep"></div>

          <a href="<?php echo $guideIsPembimbing ? '../pembimbing/ubah-sandi.php' : 'ubah-sandi.php'; ?>" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg>
            <span class="link-text">Ubah kata sandi</span>
          </a>

          <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="link-text"><?php echo $guideIsPembimbing ? 'Logout' : 'Keluar'; ?></span>
          </a>

        </nav>

        <!-- User -->
        <div class="sidebar-footer">
          <div class="sidebar-user">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($guideName); ?>&background=1B3A6B&color=fff&size=64"
              class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($guideName); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($guideIdentity); ?> · <?php echo $guideIsPembimbing ? 'Pembimbing' : 'Mahasiswa'; ?></div>
            </div>
          </div>
        </div>

      </div>
    </aside>

    <!-- ====================================================
         MAIN CONTENT
         ==================================================== -->
    <div class="main-content" id="main">

      <!-- TOPBAR -->
      <header class="topbar">
        <div class="topbar-left">
          <!-- Mobile hamburger -->
          <button class="btn-hamburger" id="hamburger" onclick="openMobile()" title="Menu">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <!-- Desktop collapse toggle -->
          <button class="btn-sidebar-toggle" id="desktopToggle" onclick="toggleSidebar()" title="Sembunyikan sidebar">
            <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <nav class="breadcrumb">
            <a href="<?php echo $guideIsPembimbing ? '../pembimbing/index.php' : 'indexmhs.php'; ?>">PKM Center</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Panduan PKM</span>
          </nav>
        </div>
        <div class="topbar-right">
          <button class="topbar-icon-btn" onclick="toast('info','Notifikasi','Belum ada notifikasi baru.')"
            title="Notifikasi">
            <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
          </button>
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($guideName); ?></span>
              <span class="topbar-user-role"><?php echo $guideIsPembimbing ? 'Pembimbing' : 'Mahasiswa'; ?></span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($guideName); ?>&background=1B3A6B&color=fff&size=64"
              class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <!-- PAGE CONTENT -->
      <main class="page-content">
        
        <div class="panduan-header animate-up">
          <h1 class="panduan-title">Panduan Umum Pelaksanaan Program Kreativitas Mahasiswa</h1>
          
          <p class="panduan-text">
            Panduan Umum PKM adalah dokumen resmi yang memuat ketentuan dasar terkait penyelenggaraan Program Kreativitas Mahasiswa di seluruh perguruan tinggi Indonesia. Panduan ini menjadi acuan utama dalam:
          </p>
          
          <ol class="panduan-list">
            <li>Tata cara pengusulan proposal PKM</li>
            <li>Ketentuan administrasi dan teknis proposal</li>
            <li>Proses seleksi di tingkat universitas maupun nasional</li>
            <li>Mekanisme pelaksanaan kegiatan PKM</li>
            <li>Tahapan monitoring, evaluasi, hingga pelaporan</li>
            <li>Prosedur menuju Pekan Ilmiah Mahasiswa Nasional (PIMNAS)</li>
          </ol>
          
          <p class="panduan-note">
            <strong>Catatan:</strong> Mahasiswa wajib memahami isi Panduan Umum PKM sebelum mengajukan proposal agar proposal memenuhi standar nasional.
          </p>

          <div style="margin-top: 28px;">
            <a href="https://drive.google.com/file/d/18CvN0LjfNWdyUIQ6hLHEuqUpBTrK3Jk6/view" target="_blank" style="display: inline-flex; align-items: center; gap: 10px; background-color: #FFB703; color: #002B5B; font-weight: 700; font-size: 15px; padding: 12px 24px; border-radius: 8px; text-decoration: none; transition: all 0.2s; box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.15)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 3C3.89543 3 3 3.89543 3 5V19C3 20.1046 3.89543 21 5 21H19C20.1046 21 21 20.1046 21 19V5C21 3.89543 20.1046 3 19 3H5Z" fill="#E21B1B"/>
                <!-- P -->
                <path d="M7 8V16H8.5V13.5H9.5C10.8807 13.5 12 12.3807 12 11C12 9.61929 10.8807 8 9.5 8H7ZM8.5 9.5H9.5C10.0523 9.5 10.5 9.94772 10.5 10.5C10.5 11.0523 10.0523 11.5 9.5 11.5H8.5V9.5Z" fill="white"/>
                <!-- D -->
                <path d="M12.5 8V16H14.5C16.433 16 18 14.433 18 12.5C18 10.567 16.433 8 14.5 8H12.5ZM14 9.5H14.5C15.6046 9.5 16.5 10.3954 16.5 11.5C16.5 12.6046 15.6046 13.5 14.5 13.5H14V9.5Z" fill="white"/>
                <!-- F -->
                <path d="M19 8H22V9.5H20.5V11H22V12.5H20.5V16H19V8Z" fill="white"/>
              </svg>
              Unduh Panduan Umum PKM 2026
            </a>
          </div>
        </div>

        <div class="panduan-header animate-up" style="animation-delay: 0.1s;">
          <h2 class="panduan-title" style="font-size:24px;">Panduan Perbidang Program Kreativitas Mahasiswa</h2>
          
          <p class="panduan-text">
            Selain Panduan Umum, setiap skema atau bidang PKM memiliki pedoman teknis masing-masing yang memuat aturan, format proposal, dan kriteria khusus sesuai jenis kegiatan. Berikut adalah daftar Panduan Perbidang PKM yang dapat diunduh:
          </p>

          <div class="panduan-table-wrap" style="margin-top:20px; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1);">
            <table style="width:100%; border-collapse:collapse; min-width:800px; font-size:14px;">
              <thead style="background:#163966; color:#fff; text-align:center;">
                <tr>
                  <th style="padding:14px; border:1px solid #235c9e; width:5%; font-weight:600;">NO</th>
                  <th style="padding:14px; border:1px solid #235c9e; width:15%; font-weight:600;">JENIS PKM</th>
                  <th style="padding:14px; border:1px solid #235c9e; width:65%; font-weight:600;">PENJELASAN UMUM</th>
                  <th style="padding:14px; border:1px solid #235c9e; width:15%; font-weight:600;">PANDUAN</th>
                </tr>
              </thead>
              <tbody style="background:#0b5dae; color:#fff;">
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">1</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-RE</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-RE bertujuan untuk melatih mahasiswa dalam mengungkap hubungan sebab-akibat, aksi-reaksi, rancang bangun, eksplorasi, materi alternatif, desain produk atraktif, rancangan dasar dan sejenisnya atau identifikasi senyawa kimia aktif.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1Qn1cyIFpl1Q4KFmBIV-Ttp_ZcRnbIrll/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">2</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-RSH</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-RSH bertujuan untuk melatih mahasiswa dalam mengungkap hubungan sebab-akibat, penelitian deskriptif tentang perilaku sosial, ekonomi, pendidikan, seni dan budaya masyarakat baik terkait dengan kearifan lokal maupun perilaku kontemporer.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1f6isjjNicxzwjYf_QhvkbtbgxScxivN7/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">3</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-K</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-K bertujuan untuk menumbuhkan pemahaman dan keterampilan mahasiswa dalam menghasilkan komoditas unik serta merintis kewirausahaan yang berorientasi pada laba. Unsur utama yang ditetapkan adalah tingkat intelektual dan kreativitasnya. Pelaku utama adalah mahasiswa, sementara pihak lainnya hanya sebagai faktor pendukung.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1ufefdHaDl7yhCW4W5pKvyCZl62rOFAIR/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">4</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-PM</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-PM bertujuan untuk menumbuhkan empati mahasiswa kepada persoalan yang dihadapi masyarakat melalui penerapan iptek yang menjadi solusi tepat bagi persoalan atau kebutuhan masyarakat yang tidak berorientasi pada laba.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/17P5jjdfzu0JdwLDTzfxJOgiyxNPiN6Fx/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">5</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-PI</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-PI bertujuan untuk membuka wawasan iptek mahasiswa terhadap persoalan yang dihadapi dunia usaha (usaha mikro sampai perusahaan besar) atau masyarakat yang berorientasi pada laba. Implementasi solusi iptek harus merupakan respon persoalan prioritas yang disampaikan mitra.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1Pseh-Ft49zrzkdIraBlh4qB3HMyS_0WP/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">6</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-KC</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-KC bertujuan membentuk kemampuan mahasiswa mengkreasikan sesuatu yang baru dan fungsional atas dasar karsa dan nalarnya. Karya cipta tersebut bisa saja belum memberikan kemanfaatan langsung bagi pihak lain. PKM-KC tidak meniru produk yang sudah ada baik di dalam maupun luar negeri, kecuali memodifikasi prinsip dan/atau fungsinya.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/11fZZcLak0fpSIpj0F3jUhjRD-WiAmOXE/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">7</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-KI</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-KI bertujuan untuk menumbuhkan kepekaan mahasiswa terhadap problematika faktual di masyarakat atau dunia usaha, dan sekaligus mengasah kreativitas mahasiswa untuk menghasilkan karya fungsional inovatif yang solutif berbasis iptek. Luaran utama berupa produk skala penuh (skala 1:1), jadi bukan merupakan prototipe.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1368tmdiu1x452NyTpRFZv39GOOwcaXf-/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">8</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-VGK</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-VGK bertujuan untuk memotivasi partisipasi mahasiswa dalam mengelola imajinasi, persepsi dan nalar, memikirkan tata kelola yang konstruktif sebagai upaya pencapaian tujuan Asta Cita di Indonesia maupun solusi keprihatinan bangsa Indonesia.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1RTGZtZFOY-nEwwLdsq5COVvB1PpyAAle/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">9</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-GFT</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-GFT bertujuan untuk meningkatkan daya imajinasi mahasiswa dalam merespon tantangan zaman, umumnya berupa konsep perubahan dan/atau pengembangan dari berbagai aspek berbangsa, bersifat futuristik, jangka panjang, tetapi berpotensi untuk direalisasikan.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1RTGZtZFOY-nEwwLdsq5COVvB1PpyAAle/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
                <tr>
                  <td data-label="NO" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:bold;">10</td>
                  <td data-label="JENIS PKM" style="padding:12px; border:1px solid #1a5a9c; text-align:center; font-weight:500;">PKM-AI</td>
                  <td data-label="PENJELASAN" style="padding:12px; border:1px solid #1a5a9c; line-height:1.6;">PKM-AI bertujuan untuk memberi pengalaman mahasiswa menghasilkan karya tulis ilmiah. Bidang ini merupakan program penulisan artikel ilmiah yang bersumber dari hasil kegiatan akademik lainnya dalam bidang pendidikan, penelitian, atau pengabdian kepada masyarakat (misalnya studi kasus, praktik lapangan, KKN, PKM pendanaan yang tidak lolos PIMNAS, magang, dan lain-lain) yang merupakan hasil kerja kelompok.</td>
                  <td style="padding:12px; border:1px solid #1a5a9c; text-align:center;">
                    <a href="https://drive.google.com/file/d/1Jljer0jcD9CNv5Sz0AlwqfvnvornA3u5/view" target="_blank" style="color:#fff; text-decoration:none; font-weight:600; display:inline-block; padding:4px 8px; border:1px solid rgba(255,255,255,0.3); border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="animate-up" style="animation-delay: 0.2s;">
          <h2 style="font-size: 20px; font-weight: 700; color: var(--navy); margin-bottom: 8px;">Jadwal Seleksi</h2>
          <p style="font-size: 14px; color: var(--text-body); margin-bottom: 16px;">Tahapan seleksi internal Program Kreativitas Mahasiswa.</p>
          
          <div class="timeline-steps">
            <?php foreach ($guideTimeline as $i => $step):
              $scheduled = isset($guideSchedule[$i]) ? $guideSchedule[$i] : null;
              $stepTitle = $scheduled && $scheduled['label'] ? $scheduled['label'] : $step['title'];
              $startDate = $scheduled && $scheduled['tanggal_mulai'] ? $scheduled['tanggal_mulai'] : '';
              $endDate = $scheduled && $scheduled['tanggal_selesai'] ? $scheduled['tanggal_selesai'] : '';
            ?>
            <article class="timeline-card <?php echo $i === 2 ? 'featured ' : ''; ?>reveal">
              <div class="timeline-step-number"><?php echo $i + 1; ?></div>
              <span class="timeline-card-icon"><?php echo $step['icon']; ?></span>
              <h3 class="timeline-card-title"><?php echo htmlspecialchars($stepTitle); ?></h3>
              <p class="timeline-card-desc"><?php echo htmlspecialchars($step['desc']); ?></p>
              <div class="timeline-card-date">
                <?php if ($startDate): ?>
                  <?php echo date('d M Y', strtotime($startDate)); ?>
                  <?php if ($endDate && $endDate !== $startDate): ?>
                    - <?php echo date('d M Y', strtotime($endDate)); ?>
                  <?php endif; ?>
                <?php else: ?>Belum diatur<?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        </div>

      </main>

      <footer class="page-footer">
        © 2026 PKM Center UPN Veteran Yogyakarta
      </footer>

    </div>
  </div>



  <!-- Toast Container -->
  <div class="toast-wrap" id="toastWrap"></div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // Update badge
      if (typeof PKMDB !== 'undefined') {
        const data = PKMDB.getByMahasiswa(PKMDB.CURRENT_MHS_ID) || [];
        const bdg = document.getElementById('proposalBadge');
        if (bdg) bdg.textContent = data.length;
      }
    });

    /* ============================================================
       SIDEBAR & UTILS
    ============================================================ */
    const LS_KEY = 'pkm_sidebar';
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('main');
    const overlay = document.getElementById('overlay');

    function setCollapsed(c) {
      sidebar.classList.toggle('collapsed', c);
      main.classList.toggle('sidebar-collapsed', c);
      try { localStorage.setItem(LS_KEY, c ? '1' : '0'); } catch (e) { }
    }

    function toggleSidebar() {
      setCollapsed(!sidebar.classList.contains('collapsed'));
    }

    try { if (localStorage.getItem(LS_KEY) === '1') setCollapsed(true); } catch (e) { }

    function openMobile() {
      sidebar.classList.add('mobile-open');
      overlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeMobile() {
      sidebar.classList.remove('mobile-open');
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    }

    /* TOAST */
    const TOAST_ICONS = {
      info: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
    };
    function toast(type, title, message) {
      const id = 'toast-' + Date.now();
      const el = document.createElement('div');
      el.className = `toast t-${type}`; el.id = id;
      el.innerHTML = `<div class="toast-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">${TOAST_ICONS[type]||TOAST_ICONS.info}</svg></div><div class="toast-msg"><div class="toast-title">${title}</div><div class="toast-text">${message}</div></div><button class="toast-close" onclick="document.getElementById('${id}')?.remove()"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>`;
      document.getElementById('toastWrap').appendChild(el);
      setTimeout(() => document.getElementById(id)?.remove(), 4000);
    }
  </script>

</body>
</html>



