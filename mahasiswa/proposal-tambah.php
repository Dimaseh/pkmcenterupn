<?php
function requireMahasiswaSession(): array
{
    session_start();

    if (!isset($_SESSION['user'])) {
        header('Location: ../login.php');
        exit;
    }

    $user = $_SESSION['user'];
    if (($user['role'] ?? '') !== 'mahasiswa') {
        header('Location: ../login.php');
        exit;
    }

    return $user;
}

function getSessionValue(array $user, string $key, $default = '')
{
    return $user[$key] ?? $default;
}

$user = requireMahasiswaSession();

$mahasiswaId = getSessionValue($user, 'identitas');
$mahasiswaNama = getSessionValue($user, 'nama');
$mahasiswaNim = getSessionValue($user, 'identitas');
$mahasiswaProdi = getSessionValue($user, 'prodi');
$mahasiswaFakultas = getSessionValue($user, 'fakultas');
$mahasiswaEmail = getSessionValue($user, 'email');
$mahasiswaHp = getSessionValue($user, 'hp');

// =========================================================================
// MENGAMBIL DATA PROGRAM STUDI DARI DATABASE
// =========================================================================
require_once '../api/config.php';

// Ambil semua program studi untuk pilihan pada form pengajuan proposal.
$queryDaftarProdi = "SELECT id, nama, fakultas FROM prodi ORDER BY fakultas, nama";
$hasilDaftarProdi = mysqli_query($conn, $queryDaftarProdi);

$barisDaftarProdi = array();
if ($hasilDaftarProdi) {
    while ($barisProdi = mysqli_fetch_assoc($hasilDaftarProdi)) {
        $barisDaftarProdi[] = $barisProdi;
    }
}

// Kelompokkan program studi berdasarkan fakultas agar pilihan di form lebih mudah dibaca.
$daftarProdiPerFakultas = array();
foreach ($barisDaftarProdi as $barisProdi) {
    $namaFakultas = $barisProdi['fakultas'];

    if (!isset($daftarProdiPerFakultas[$namaFakultas])) {
        $daftarProdiPerFakultas[$namaFakultas] = array();
    }

    $daftarProdiPerFakultas[$namaFakultas][] = $barisProdi['nama'];
}

// =========================================================================
// MENGECEK MODE EDIT (jika URL memiliki parameter ?edit=ID)
// =========================================================================
if (isset($_GET['edit'])) {
    $idProposalEdit = (int)$_GET['edit'];
} else {
    $idProposalEdit = 0;
}

// =========================================================================
// MENGECEK DUPLIKASI PROPOSAL (mencegah mahasiswa mengajukan proposal baru saat proposal lama masih diproses)
// =========================================================================
$formDiblokir = false;
$statusBlokir = '';

if ($idProposalEdit == 0) {
    $queryCekProposal = "SELECT p.id, sp.kode_status FROM proposal p JOIN status_proposal sp ON sp.id = p.id_status WHERE p.nim_pengusul = '$mahasiswaId'";
    $hasilCekProposal = mysqli_query($conn, $queryCekProposal);

    if ($hasilCekProposal) {
        while ($barisCekProposal = mysqli_fetch_assoc($hasilCekProposal)) {
            if ($barisCekProposal['kode_status'] != 'draft') {
                $formDiblokir = true;
                $statusBlokir = $barisCekProposal['kode_status'];
            } else {
                header('Location: proposal-tambah.php?edit=' . $barisCekProposal['id']);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Tambah Proposal PKM — PKM Center UPNYK" />
  <title>Tambah Proposal — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .member-card { background: var(--page-bg); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0; margin-bottom: 12px; overflow: hidden; }
    .member-card-header { display: flex; align-items: center; justify-content: space-between; padding: 9px 14px; background: var(--white); border-bottom: 1px solid var(--border); }
    .member-num { background: var(--navy-bg); color: var(--navy); font-size: 10.5px; font-weight: 700; padding: 2px 9px; border-radius: var(--r-full); }
    .member-remove { background: none; border: none; cursor: pointer; color: var(--c-tolak); font-size: 11.5px; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 600; display: flex; align-items: center; gap: 4px; padding: 2px 0; }
    .member-remove:hover { opacity: 0.75; }
    .member-card-body { padding: 14px; }
    .member-fields-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; }
    .member-fields-grid .form-group { margin: 0; }
    .step-panel { display: none; }
    .step-panel.active { display: block; animation: fadeUp 0.25s ease; }
    .action-bar { display: flex; justify-content: space-between; align-items: center; padding: 13px 18px; border-top: 1px solid var(--border-soft); background: var(--page-bg); gap: 10px; flex-wrap: wrap; }
    .skema-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 9px; margin-top: 6px; }
    .skema-option { border: 2px solid var(--border); border-radius: var(--r-md); padding: 12px 8px; cursor: pointer; text-align: center; transition: var(--ease); background: var(--white); user-select: none; }
    .skema-option:hover { border-color: var(--navy); background: var(--navy-bg); }
    .skema-option.selected { border-color: var(--navy); background: var(--navy-bg); }
    .skema-option.selected .skema-name { color: var(--navy); }
    .skema-emoji { font-size: 22px; margin-bottom: 5px; line-height: 1.2; }
    .skema-name { font-size: 12.5px; font-weight: 700; color: var(--text-700); }
    .skema-desc { font-size: 10.5px; color: var(--text-400); margin-top: 2px; }
    .confirmation-row { display: flex; padding: 10px 0; border-bottom: 1px solid var(--border-soft); gap: 14px; }
    .confirmation-row:last-child { border-bottom: none; }
    .conf-label { font-size: 12px; color: var(--text-400); font-weight: 600; min-width: 140px; flex-shrink: 0; text-transform: uppercase; letter-spacing: 0.04em; }
    .conf-value { font-size: 13px; color: var(--text-900); font-weight: 500; }
    .char-count { font-size: 11.5px; color: var(--text-400); text-align: right; margin-top: 4px; }
  </style>
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-inner">
        <div class="sidebar-header">
          <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo" onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
          <div class="sidebar-brand"><div class="sidebar-brand-name">PKM Center</div><div class="sidebar-brand-sub">UPNYK 2026</div></div>
        </div>
        <nav class="sidebar-nav">
          <a href="indexmhs.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="link-text">Dashboard</span>
          </a>
          <a href="proposal-tambah.php" class="sidebar-link active">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="link-text">Tambah Proposal</span>
          </a>
          <a href="indexmhs.php#daftar" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span class="link-text">Proposal Saya</span>
          </a>
          <a href="panduan.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <span class="link-text">Panduan PKM</span>
          </a>
          <a href="indexmhs.php#pengumuman" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
            <span class="link-text">Pengumuman</span>
          </a>
          <div class="sidebar-sep"></div>
          <a href="ubah-sandi.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg>
            <span class="link-text">Ubah kata sandi</span>
          </a>
          <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            <span class="link-text">Keluar</span>
          </a>
        </nav>
        <div class="sidebar-footer">
          <div class="sidebar-user">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($mahasiswaNama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($mahasiswaNama); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($mahasiswaNim); ?> · Mahasiswa</div>
            </div>
          </div>
        </div>
      </div>
    </aside>
    <!-- MAIN -->
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" id="hamburger" onclick="openMobile()">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <button class="btn-sidebar-toggle" id="desktopToggle" onclick="toggleSidebar()">
            <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <nav class="breadcrumb">
            <a href="indexmhs.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Tambah Proposal</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($mahasiswaNama); ?></span>
              <span class="topbar-user-role">Mahasiswa</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($mahasiswaNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <?php if ($formDiblokir): ?>
          <div class="card" style="text-align: center; padding: 60px 20px; max-width: 600px; margin: 40px auto; border-top: 4px solid var(--clr-red-500);">
            <div style="font-size: 64px; margin-bottom: 20px;">⚠️</div>
            <h2 style="color: var(--clr-gray-800); margin-bottom: 12px; font-size: 24px;">Akses Ditolak</h2>
            <p style="color: var(--clr-gray-500); font-size: 15px; margin-bottom: 30px; line-height: 1.6;">
              Anda sudah memiliki proposal yang sedang diproses saat ini (Status: <strong style="color: var(--clr-red-600);"><?php echo htmlspecialchars(strtoupper(str_replace('_', ' ', $statusBlokir))); ?></strong>).<br>
              Untuk mencegah duplikasi data, Anda tidak dapat mengajukan proposal baru sampai proses sebelumnya selesai.
            </p>
            <a href="indexmhs.php" class="btn btn-primary" style="display: inline-flex; justify-content: center; min-width: 180px; padding: 12px 24px;">Kembali ke Dashboard</a>
          </div>
        <?php else: ?>
        <div class="page-header">
          <div class="page-title"><?php echo $idProposalEdit ? 'Edit Proposal PKM' : 'Tambah Proposal PKM'; ?></div>
          <div class="page-subtitle">Lengkapi semua informasi proposal Anda. Data dapat disimpan sebagai draft kapan saja.</div>
        </div>

        <!-- Stepper -->
        <div class="stepper" id="stepper">
          <div class="step-item active" id="step-item-1"><div class="step-circle" id="step-circle-1">1</div><div class="step-label">Data Proposal</div></div>
          <div class="timeline-line"></div>
          <div class="step-item" id="step-item-2"><div class="step-circle" id="step-circle-2">2</div><div class="step-label">Anggota Tim</div></div>
          <div class="timeline-line"></div>
          <div class="step-item" id="step-item-3"><div class="step-circle" id="step-circle-3">3</div><div class="step-label">Unggah Berkas</div></div>
          <div class="timeline-line"></div>
          <div class="step-item" id="step-item-4"><div class="step-circle" id="step-circle-4">4</div><div class="step-label">Konfirmasi</div></div>
        </div>

        <div class="card">
          <!-- ===== STEP 1 ===== -->
          <div class="step-panel active" id="panel-1">
            <div class="card-header"><div><div class="card-title">📋 Data Proposal</div><div style="font-size:12.5px;color:var(--clr-gray-400);margin-top:2px">Langkah 1 dari 4 — Informasi dasar proposal PKM</div></div></div>
            <div class="card-body">
              <div class="form-group">
                <label class="form-label">Judul Proposal <span class="required">*</span></label>
                <input type="text" id="judul" class="form-control" maxlength="200" placeholder="Masukkan judul proposal yang jelas dan spesifik..." oninput="countChar(this,'judulCount',200)">
                <div class="char-count"><span id="judulCount">0</span>/200 karakter</div>
                <div class="form-helper">Judul harus mencerminkan isi proposal secara ringkas dan jelas.</div>
                <div class="form-error" id="err-judul"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Judul proposal wajib diisi.</div>
              </div>
              <div class="form-group">
                <label class="form-label">Skema PKM <span class="required">*</span></label>
                <div class="skema-grid" id="skemaGrid">
                  <div class="skema-option" onclick="selectSkema(this,'PKM-RE')"><div class="skema-emoji">🔬</div><div class="skema-name">PKM-RE</div><div class="skema-desc">Riset Eksakta</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-RSH')"><div class="skema-emoji">📚</div><div class="skema-name">PKM-RSH</div><div class="skema-desc">Riset Humaniora</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-K')"><div class="skema-emoji">💼</div><div class="skema-name">PKM-K</div><div class="skema-desc">Kewirausahaan</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-PM')"><div class="skema-emoji">🤝</div><div class="skema-name">PKM-PM</div><div class="skema-desc">Pengabdian Masyarakat</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-KC')"><div class="skema-emoji">💡</div><div class="skema-name">PKM-KC</div><div class="skema-desc">Karsa Cipta</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-PI')"><div class="skema-emoji">📊</div><div class="skema-name">PKM-PI</div><div class="skema-desc">Penerapan Iptek</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-AI')"><div class="skema-emoji">✍️</div><div class="skema-name">PKM-AI</div><div class="skema-desc">Artikel Ilmiah</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-GFT')"><div class="skema-emoji">🎯</div><div class="skema-name">PKM-GFT</div><div class="skema-desc">Gagasan Futuristik</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-KI')"><div class="skema-emoji">🛠️</div><div class="skema-name">PKM-KI</div><div class="skema-desc">Karya Inovatif</div></div>
                  <div class="skema-option" onclick="selectSkema(this,'PKM-VGK')"><div class="skema-emoji">📹</div><div class="skema-name">PKM-VGK</div><div class="skema-desc">Video Gagasan</div></div>
                </div>
                <input type="hidden" id="skema" value="">
                <div class="form-error" id="err-skema"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Pilih skema PKM terlebih dahulu.</div>
              </div>
              <div class="form-group">
                <label class="form-label">Dosen Pembimbing <span class="required">*</span></label>
                <input type="text" id="dosen" class="form-control" maxlength="50" placeholder="Contoh: Dr. Budi Santoso, M.T." oninput="document.getElementById('dosenCount').textContent=this.value.length">
                <div class="char-count"><span id="dosenCount">0</span>/50 karakter</div>
                <div class="form-error" id="err-dosen"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Dosen pembimbing wajib diisi.</div>
              </div>
              <div class="form-group">
                <label class="form-label">NUPTK Dosen Pembimbing <span class="required">*</span></label>
                <input type="text" id="nuptkDosen" class="form-control" inputmode="numeric" pattern="[0-9]*" maxlength="19" placeholder="Masukkan NUPTK dosen pembimbing" oninput="this.value=this.value.replace(/\D/g,'').slice(0,19)">
              </div>
              <div class="form-group">
                <label class="form-label">Abstrak / Ringkasan <span class="required">*</span></label>
                <textarea id="abstrak" class="form-control" rows="5" maxlength="500" placeholder="Tuliskan ringkasan singkat proposal PKM Anda..." oninput="countChar(this,'abstrakCount',500)"></textarea>
                <div class="char-count"><span id="abstrakCount">0</span>/500 karakter</div>
                <div class="form-error" id="err-abstrak"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Abstrak wajib diisi (minimal 50 karakter).</div>
              </div>
            </div>
            <div class="action-bar">
              <a href="indexmhs.php" class="btn btn-secondary"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> Batal</a>
              <div style="display:flex;gap:10px">
                <button class="btn btn-secondary" onclick="saveDraft()"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Simpan Draft</button>
                <button class="btn btn-primary" onclick="nextStep(1)">Lanjut: Anggota Tim <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg></button>
              </div>
            </div>
          </div>

          <!-- ===== STEP 2 ===== -->
          <div class="step-panel" id="panel-2">
            <div class="card-header"><div><div class="card-title">👥 Anggota Tim</div><div style="font-size:12.5px;color:var(--clr-gray-400);margin-top:2px">Langkah 2 dari 4 — Data ketua dan anggota kelompok</div></div></div>
            <div class="card-body">
              <div class="info-box info" style="margin-bottom:20px">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Kelompok PKM minimal terdiri dari<strong>4 Anggota(termasuk ketua) </strong> dan maksimal<strong> 5 anggota</strong></span>
              </div>
              <div class="form-group" style="margin-bottom:24px">
                <label class="form-label">Nama Kelompok <span class="required">*</span></label>
                <input type="text" id="namaKelompok" class="form-control" maxlength="50" placeholder="Contoh: Tim Srikandi, PKM Center Team" oninput="document.getElementById('kelompokCount').textContent=this.value.length">
                <div class="char-count"><span id="kelompokCount">0</span>/50 karakter</div>
                <div class="form-error" id="err-kelompok"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Nama Kelompok wajib diisi.</div>
              </div>

              <!-- Ketua (auto-fill dari session) -->
              <div style="margin-bottom:16px">
                <div style="font-size:12.5px;font-weight:700;color:var(--clr-primary);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:10px">👑 Ketua Tim</div>
                <div class="member-card" style="border-color:var(--clr-primary);border-width:2px">
                  <div class="member-card-header" style="border-color:rgba(5,86,175,0.2)">
                    <span class="member-num" style="background:rgba(5,86,175,0.1);color:var(--clr-primary)">👑 Ketua</span>
                    <span style="font-size:11.5px;color:var(--clr-gray-400);font-weight:600">Terisi dari akun login</span>
                  </div>
                  <div class="member-card-body">
                    <div class="member-fields-grid">
                      <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" id="ketuaNama" class="form-control" value="<?php echo htmlspecialchars($mahasiswaNama); ?>" readonly style="background:var(--page-bg);cursor:not-allowed;font-weight:600">
                      </div>
                      <div class="form-group">
                        <label class="form-label">NIM</label>
                        <input type="text" id="ketuaNim" class="form-control" value="<?php echo htmlspecialchars($mahasiswaNim); ?>" readonly style="background:var(--page-bg);cursor:not-allowed;font-weight:600">
                      </div>
                      <div class="form-group">
                        <label class="form-label">Fakultas</label>
                        <select id="ketuaFakultas" class="form-control" onchange="updateProdi('ketuaFakultas','ketuaProdi')" disabled style="cursor:not-allowed">
                          <option value="">— Pilih Fakultas —</option>
                        </select>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Program Studi</label>
                        <select id="ketuaProdi" class="form-control" disabled style="cursor:not-allowed">
                          <option value="">— Pilih Program Studi —</option>
                        </select>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Email / WhatsApp</label>
                        <input type="text" id="ketuaKontak" class="form-control" value="<?php echo htmlspecialchars($mahasiswaEmail . ' / ' . $mahasiswaHp); ?>" readonly style="background:var(--page-bg);cursor:not-allowed">
                      </div>
                    </div>
                    <div style="background:rgba(5,86,175,0.08);border:1px solid rgba(5,86,175,0.2);border-radius:8px;padding:8px 12px;font-size:12px;color:var(--clr-primary);display:flex;align-items:center;gap:6px;margin-top:12px">
                      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                      Data terisi otomatis dari akun login Anda.
                    </div>
                  </div>
                </div>
              </div>

              <!-- Anggota List -->
              <div style="margin-bottom:16px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                  <div style="font-size:12.5px;font-weight:700;color:var(--clr-gray-600);text-transform:uppercase;letter-spacing:0.05em">👤 Anggota Tim</div>
                  <button class="btn btn-outline-primary btn-sm" onclick="addMember()" id="btnAddMember">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    Tambah Anggota
                  </button>
                </div>
                <div id="memberList"></div>
              </div>
              <div id="err-minAnggota" style="display:none;align-items:center;gap:8px;background:#FEF2F2;border:1.5px solid #FECACA;border-radius:10px;padding:12px 16px;margin-top:8px;color:#DC2626;font-size:13px;font-weight:600">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Minimal 4 orang per kelompok (termasuk ketua). Tambahkan minimal 3 anggota.
              </div>
            </div>
            <div class="action-bar">
              <button class="btn btn-secondary" onclick="prevStep(2)"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> Kembali</button>
              <div style="display:flex;gap:10px">
                <button class="btn btn-secondary" onclick="saveDraft()"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Simpan Draft</button>
                <button class="btn btn-primary" onclick="nextStep(2)">Lanjut: Unggah Berkas <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg></button>
              </div>
            </div>
          </div>

          <!-- ===== STEP 3 ===== -->
          <div class="step-panel" id="panel-3">
            <div class="card-header"><div><div class="card-title">📎 Berkas Proposal</div><div style="font-size:12.5px;color:var(--clr-gray-400);margin-top:2px">Langkah 3 dari 4 — Tautkan link Google Drive</div></div></div>
            <div class="card-body">
              <div class="info-box warning" style="margin-bottom:20px">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div><strong>Ketentuan Tautan:</strong> Pastikan file proposal (PDF) di Google Drive sudah diatur hak aksesnya menjadi <strong>"Anyone with the link can comment"</strong>.</div>
              </div>
              <div class="form-group">
                <label class="form-label" for="linkGdrive">Tautan Google Drive Proposal <span class="required">*</span></label>
                <div style="display:flex;align-items:center;border:1px solid var(--clr-gray-200);border-radius:var(--radius-md);overflow:hidden">
                  <div style="background:var(--clr-gray-50);padding:12px 14px;border-right:1px solid var(--clr-gray-200);color:var(--clr-gray-400)">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                  </div>
                  <input type="url" id="linkGdrive" class="form-control" style="border:none;border-radius:0" placeholder="https://drive.google.com/file/d/.../view?usp=sharing" oninput="document.getElementById('err-file').style.display='none'">
                </div>
                <div class="form-error" id="err-file" style="margin-top:8px"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Tautan Google Drive wajib diisi.</div>
              </div>
            </div>
            <div class="action-bar">
              <button class="btn btn-secondary" onclick="prevStep(3)"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> Kembali</button>
              <div style="display:flex;gap:10px">
                <button class="btn btn-secondary" onclick="saveDraft()"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Simpan Draft</button>
                <button class="btn btn-primary" onclick="nextStep(3)">Lanjut: Konfirmasi <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg></button>
              </div>
            </div>
          </div>

          <!-- ===== STEP 4: Konfirmasi ===== -->
          <div class="step-panel" id="panel-4">
            <div class="card-header"><div><div class="card-title">☑️ Konfirmasi &amp; Ajukan</div><div style="font-size:12.5px;color:var(--clr-gray-400);margin-top:2px">Langkah 4 dari 4 — Periksa kembali sebelum mengajukan</div></div></div>
            <div class="card-body">

              <!-- Info banner -->
              <div class="info-box success" style="margin-bottom:20px">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Semua data telah terisi. Periksa kembali informasi di bawah sebelum mengajukan proposal secara resmi.</span>
              </div>

              <!-- Section: DATA PROPOSAL -->
              <div style="border:1px solid var(--border,#E2E8F0);border-radius:10px;margin-bottom:16px;overflow:hidden">
                <div style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:var(--page-bg,#F8FAFC);border-bottom:1px solid var(--border,#E2E8F0)">
                  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                  <span style="font-size:12px;font-weight:700;color:var(--text-700,#374151);text-transform:uppercase;letter-spacing:.05em">Data Proposal</span>
                </div>
                <div style="padding:0 16px">
                  <div class="confirmation-row"><div class="conf-label">Judul Proposal</div><div class="conf-value" id="conf-judul">—</div></div>
                  <div class="confirmation-row"><div class="conf-label">Skema PKM</div><div class="conf-value" id="conf-skema">—</div></div>
                  <div class="confirmation-row"><div class="conf-label">Dosen Pembimbing</div><div class="conf-value" id="conf-dosen">—</div></div>
                  <div class="confirmation-row" style="border-bottom:none"><div class="conf-label">Abstrak</div><div class="conf-value" id="conf-abstrak" style="font-style:italic;color:var(--text-500,#6B7280)">—</div></div>
                </div>
              </div>

              <!-- Section: ANGGOTA TIM -->
              <div style="border:1px solid var(--border,#E2E8F0);border-radius:10px;margin-bottom:16px;overflow:hidden">
                <div style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:var(--page-bg,#F8FAFC);border-bottom:1px solid var(--border,#E2E8F0)">
                  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  <span style="font-size:12px;font-weight:700;color:var(--text-700,#374151);text-transform:uppercase;letter-spacing:.05em">Anggota Tim</span>
                </div>
                <div style="padding:0 16px" id="conf-members">—</div>
              </div>

              <!-- Section: BERKAS -->
              <div style="border:1px solid var(--border,#E2E8F0);border-radius:10px;margin-bottom:16px;overflow:hidden">
                <div style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:var(--page-bg,#F8FAFC);border-bottom:1px solid var(--border,#E2E8F0)">
                  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                  <span style="font-size:12px;font-weight:700;color:var(--text-700,#374151);text-transform:uppercase;letter-spacing:.05em">Berkas</span>
                </div>
                <div style="padding:0 16px">
                  <div class="confirmation-row" style="border-bottom:none"><div class="conf-label">File Proposal</div><div class="conf-value" id="conf-file">—</div></div>
                </div>
              </div>

              <!-- Section: Perhatian Penting -->
              <div style="border:1.5px solid #FCD34D;border-radius:10px;background:#FFFBEB;padding:14px 16px">
                <div style="display:flex;align-items:center;gap:7px;margin-bottom:10px">
                  <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#D97706"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                  <span style="font-size:12.5px;font-weight:700;color:#92400E">Perhatian Penting</span>
                </div>
                <ul style="margin:0;padding-left:18px;font-size:12.5px;color:#78350F;line-height:1.8">
                  <li>Proposal yang sudah <strong>Diajukan</strong> tidak dapat diedit kembali.</li>
                  <li>Pastikan semua informasi sudah benar dan lengkap.</li>
                  <li>Setelah diajukan, proposal akan direview oleh dosen reviewer yang ditugaskan.</li>
                </ul>
              </div>

            </div>
            <div class="action-bar">
              <button class="btn btn-secondary" onclick="prevStep(4)"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> Kembali</button>
              <div style="display:flex;gap:10px">
                <button class="btn btn-secondary" onclick="saveDraft()"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Simpan Draft</button>
                <button class="btn btn-primary" id="btnSubmit" onclick="submitProposal()">
                  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                  Ajukan Proposal Sekarang
                </button>
              </div>
            </div>
          </div>
        </div><!-- /card -->
      </main>

      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Simpan Draft -->
  <div class="modal-backdrop" id="draftModal">
    <div class="modal" style="max-width:420px">
      <div class="modal-header">
        <div class="modal-icon" style="background:#EFF6FF;color:#3B82F6"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg></div>
        <div><div class="modal-title">Draft Tersimpan ✅</div><div class="modal-sub" id="draftModalTitle">Proposal disimpan sebagai draft.</div></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeDraftModal()">Tetap di Sini</button>
        <a href="indexmhs.php" class="btn btn-primary">Ke Dashboard</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Modal Sukses Ajukan -->
  <div class="modal-backdrop" id="successModal">
    <div class="modal" style="max-width:420px">
      <div class="modal-header">
        <div class="modal-icon" style="background:#ECFDF5;color:#10B981"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
        <div><div class="modal-title">Proposal Berhasil Diajukan! 🎉</div><div class="modal-sub">Proposal Anda telah dikirim dan menunggu review admin.</div></div>
      </div>
      <div class="modal-footer">
        <a href="indexmhs.php" class="btn btn-primary">Lihat di Dashboard</a>
      </div>
    </div>
  </div>

  <!-- Toast Container -->
  <div id="toastContainer" style="position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px"></div>

  <script>
    // ======================== CONFIG ========================
    const MHS_ID   = <?php echo json_encode($mahasiswaId); ?>;
    const MHS_NAMA = <?php echo json_encode($mahasiswaNama); ?>;
    const MHS_NIM  = <?php echo json_encode($mahasiswaNim); ?>;
    const MHS_PRODI    = <?php echo json_encode($mahasiswaProdi); ?>;
    const MHS_FAKULTAS = <?php echo json_encode($mahasiswaFakultas); ?>;
    const MHS_EMAIL = <?php echo json_encode($mahasiswaEmail); ?>;
    const MHS_HP    = <?php echo json_encode($mahasiswaHp); ?>;
    const EDIT_ID_PHP = <?php echo $idProposalEdit; ?>;

    let EDIT_ID   = EDIT_ID_PHP || null;
    let selectedSkema = '';
    let members   = [];
    let memberData = {};
    let autosaveTimer = null;
    let autosaveWarningShown = false;
    let proposalSubmitted = false;
    const AUTOSAVE_KEY_PREFIX = 'pkm_proposal_autosave_' + MHS_ID + '_';

    const FAKULTAS_DATA = <?php echo json_encode($daftarProdiPerFakultas, JSON_UNESCAPED_UNICODE); ?>;

    // Map nama prodi → id untuk simpan id_prodi ke DB
    const PRODI_ID_MAP = <?php
        $petaIdProdi = array();
        foreach ($barisDaftarProdi as $barisProdi) {
            $idProdi = isset($barisProdi['id']) ? (int)$barisProdi['id'] : 0;
            $petaIdProdi[$barisProdi['nama']] = $idProdi;
        }
        echo json_encode($petaIdProdi, JSON_UNESCAPED_UNICODE);
    ?>;

    // ======================== STEPPER ========================
    let currentStep = 1;

    function goToStep(n) {
      document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
      document.getElementById('panel-' + n).classList.add('active');
      for (let i = 1; i <= 4; i++) {
        const item   = document.getElementById('step-item-' + i);
        const circle = document.getElementById('step-circle-' + i);
        item.classList.toggle('active', i === n);
        item.classList.toggle('completed', i < n);
        circle.textContent = i < n ? '✓' : i;
      }
      currentStep = n;
      window.scrollTo({ top: 0, behavior: 'smooth' });
      scheduleAutosave();
    }

    function nextStep(from) {
      if (from === 1 && !validateStep1()) return;
      if (from === 2 && !validateStep2()) return;
      if (from === 3 && !validateStep3()) return;
      if (from === 3) fillConfirmation();
      goToStep(from + 1);
    }

    function prevStep(from) { goToStep(from - 1); }

    // ======================== VALIDATION ========================
    function validateStep1() {
      const ok1 = !!document.getElementById('judul').value.trim();
      const ok2 = !!selectedSkema;
      const ok3 = !!document.getElementById('dosen').value.trim();
      const ok4 = document.getElementById('abstrak').value.trim().length >= 50;
      document.getElementById('err-judul').style.display   = ok1 ? 'none' : 'flex';
      document.getElementById('err-skema').style.display   = ok2 ? 'none' : 'flex';
      document.getElementById('err-dosen').style.display   = ok3 ? 'none' : 'flex';
      document.getElementById('err-abstrak').style.display = ok4 ? 'none' : 'flex';
      return ok1 && ok2 && ok3 && ok4;
    }

    function validateStep2() {
      const okK = !!document.getElementById('namaKelompok').value.trim();
      const okM = (1 + members.length) >= 4;
      document.getElementById('err-kelompok').style.display   = okK ? 'none' : 'flex';
      document.getElementById('err-minAnggota').style.display = okM ? 'none' : 'flex';
      return okK && okM;
    }

    function validateStep3() {
      const link = document.getElementById('linkGdrive').value.trim();
      const ok = link && link.startsWith('http');
      document.getElementById('err-file').style.display = ok ? 'none' : 'flex';
      return ok;
    }

    // ======================== SKEMA ========================
    function selectSkema(el, val, shouldAutosave = true) {
      document.querySelectorAll('.skema-option').forEach(o => o.classList.remove('selected'));
      if (el) el.classList.add('selected');
      selectedSkema = val;
      document.getElementById('skema').value = val;
      document.getElementById('err-skema').style.display = 'none';
      if (shouldAutosave) scheduleAutosave();
    }

    function countChar(el, countId, max) {
      document.getElementById(countId).textContent = el.value.length;
    }

    // ======================== PRODI DROPDOWN ========================
    function updateProdi(fakultasId, prodiId, defaultProdi = '') {
      const prodiSelect = document.getElementById(prodiId);
      const fak = document.getElementById(fakultasId).value;
      if (!prodiSelect) return;
      prodiSelect.innerHTML = '<option value="">— Pilih Program Studi —</option>';
      if (fak && FAKULTAS_DATA[fak]) {
        FAKULTAS_DATA[fak].forEach(p => {
          const opt = document.createElement('option');
          opt.value = p; opt.textContent = p;
          if (p === defaultProdi) opt.selected = true;
          prodiSelect.appendChild(opt);
        });
      }
    }

    function updateProdiMember(id) {
      const d = memberData[id] || {};
      const fakSel = document.getElementById('fakultas-' + id);
      const prodiSelect = document.getElementById('prodi-' + id);
      if (!prodiSelect || !fakSel) return;
      const fak = fakSel.value;
      prodiSelect.innerHTML = '<option value="">— Pilih Program Studi —</option>';
      if (fak && FAKULTAS_DATA[fak]) {
        FAKULTAS_DATA[fak].forEach(p => {
          prodiSelect.innerHTML += `<option value="${p}">${p}</option>`;
        });
      }
      memberData[id].id_prodi = null;
      memberData[id].prodi    = '';
    }

    // ======================== ANGGOTA ========================
    function addMember() {
      if (members.length >= 4) { showToast('warning', 'Batas Anggota', 'Maksimal 5 orang dalam satu kelompok, termasuk ketua.'); return; }
      saveMemberData();
      const id = Date.now();
      members.push(id);
      memberData[id] = { nama: '', nim: '', id_prodi: null, prodi: '', kontak: '' };
      renderMembers();
      scheduleAutosave();
    }

    function removeMember(id) {
      saveMemberData();
      members = members.filter(m => m !== id);
      delete memberData[id];
      renderMembers();
      scheduleAutosave();
    }

    function saveMemberData() {
      members.forEach(id => {
        const card = document.getElementById('mc-' + id);
        if (!card) return;
        memberData[id] = memberData[id] || {};
        memberData[id].nama    = card.querySelector('input[placeholder="Nama lengkap"]')?.value || '';
        memberData[id].nim     = card.querySelector('input[placeholder="NIM"]')?.value || '';
        const fakSel   = document.getElementById('fakultas-' + id);
        const prodiSel = document.getElementById('prodi-' + id);
        const kontakEl = card.querySelector('input[placeholder="email atau nomor WA"]');
        memberData[id].fakultas = fakSel?.value  || '';
        memberData[id].prodi    = prodiSel?.value || '';
        memberData[id].kontak   = kontakEl?.value || '';
        // Resolve id_prodi dari nama prodi
        const prodiNama = memberData[id].prodi;
        memberData[id].id_prodi = PRODI_ID_MAP[prodiNama] || null;
      });
    }

    function renderMembers() {
      const list = document.getElementById('memberList');
      const btn  = document.getElementById('btnAddMember');
      btn.style.display = members.length >= 4 ? 'none' : '';
      if (members.length === 0) {
        list.innerHTML = `<div style="text-align:center;padding:24px;color:var(--text-400);font-size:13px;background:var(--page-bg);border-radius:var(--r-md);border:1px dashed var(--border)">Belum ada anggota. Klik <strong>"+ Tambah Anggota"</strong>.</div>`;
        return;
      }
      list.innerHTML = members.map((id, i) => {
        const d = memberData[id] || {};
        // Cari nama fakultas dari prodi yang dipilih
        let selectedFak = d.fakultas || '';
        let selectedProdi = d.prodi || '';
        // Jika punya id_prodi tapi belum ada prodi/fakultas, cari dari map
        if (d.id_prodi && !selectedProdi) {
          for (const [n, pid] of Object.entries(PRODI_ID_MAP)) {
            if (pid === d.id_prodi) { selectedProdi = n; break; }
          }
        }
        if (selectedProdi && !selectedFak) {
          for (const [fak, prodis] of Object.entries(FAKULTAS_DATA)) {
            if (prodis.includes(selectedProdi)) { selectedFak = fak; break; }
          }
        }
        const fakOpts   = Object.keys(FAKULTAS_DATA).map(f => `<option value="${f}" ${selectedFak === f ? 'selected' : ''}>${f}</option>`).join('');
        const prodiOpts = (selectedFak && FAKULTAS_DATA[selectedFak])
          ? FAKULTAS_DATA[selectedFak].map(p => `<option value="${p}" ${selectedProdi === p ? 'selected' : ''}>${p}</option>`).join('')
          : '';
        const canRemove = i >= 3;
        return `
          <div class="member-card" id="mc-${id}">
            <div class="member-card-header">
              <span class="member-num">Anggota ${i + 1}</span>
              ${canRemove ? `<button class="member-remove" onclick="removeMember(${id})" type="button"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg> Hapus</button>` : `<span style="font-size:11.5px;color:var(--clr-gray-400);font-weight:600">Anggota Wajib</span>`}
            </div>
            <div class="member-card-body">
              <div class="member-fields-grid">
                <div class="form-group"><label class="form-label">Nama Lengkap</label><input type="text" class="form-control" placeholder="Nama lengkap" value="${d.nama || ''}" oninput="memberData[${id}]=memberData[${id}]||{};memberData[${id}].nama=this.value"></div>
                <div class="form-group"><label class="form-label">NIM</label><input type="text" class="form-control" placeholder="NIM" value="${d.nim || ''}" oninput="memberData[${id}]=memberData[${id}]||{};memberData[${id}].nim=this.value"></div>
                <div class="form-group"><label class="form-label">Fakultas</label>
                  <select class="form-control" id="fakultas-${id}" onchange="memberData[${id}]=memberData[${id}]||{};memberData[${id}].fakultas=this.value;updateProdiMember(${id})">
                    <option value="">— Pilih Fakultas —</option>${fakOpts}
                  </select>
                </div>
                <div class="form-group"><label class="form-label">Program Studi</label>
                  <select class="form-control" id="prodi-${id}" onchange="memberData[${id}]=memberData[${id}]||{};memberData[${id}].prodi=this.value;memberData[${id}].id_prodi=PRODI_ID_MAP[this.value]||null">
                    <option value="">— Pilih Program Studi —</option>${prodiOpts}
                  </select>
                </div>
                <div class="form-group"><label class="form-label">Email / WhatsApp</label><input type="text" class="form-control" placeholder="email atau nomor WA" value="${d.kontak || ''}" oninput="memberData[${id}]=memberData[${id}]||{};memberData[${id}].kontak=this.value"></div>
              </div>
            </div>
          </div>`;
      }).join('');
    }

    function autosaveKey(proposalId = EDIT_ID) {
      return AUTOSAVE_KEY_PREFIX + (proposalId || 'new');
    }

    function showAutosaveWarning() {
      if (autosaveWarningShown) return;
      autosaveWarningShown = true;
      showToast('warning', 'Autosimpan tidak tersedia', 'Penyimpanan browser tidak dapat diakses. Simpan draft secara manual agar data tidak hilang.');
    }

    function captureAutosaveState() {
      saveMemberData();
      return {
        judul: document.getElementById('judul').value,
        skema: selectedSkema,
        dosen: document.getElementById('dosen').value,
        nuptkDosen: document.getElementById('nuptkDosen').value,
        abstrak: document.getElementById('abstrak').value,
        namaKelompok: document.getElementById('namaKelompok').value,
        linkGdrive: document.getElementById('linkGdrive').value,
        currentStep: currentStep,
        members: members.map(id => ({ ...memberData[id] }))
      };
    }

    function saveAutosave() {
      if (proposalSubmitted || !document.getElementById('judul')) return;
      try {
        localStorage.setItem(autosaveKey(), JSON.stringify(captureAutosaveState()));
        const status = document.getElementById('autosaveStatus');
        if (status) status.textContent = 'Tersimpan otomatis di browser ini.';
      } catch (error) {
        showAutosaveWarning();
      }
    }

    function scheduleAutosave() {
      const status = document.getElementById('autosaveStatus');
      if (status) status.textContent = 'Menyimpan otomatis...';
      clearTimeout(autosaveTimer);
      autosaveTimer = setTimeout(saveAutosave, 300);
    }

    function clearAutosave() {
      clearTimeout(autosaveTimer);
      autosaveTimer = null;
      try {
        localStorage.removeItem(autosaveKey());
        localStorage.removeItem(autosaveKey(EDIT_ID_PHP || null));
        localStorage.removeItem(autosaveKey(null));
      } catch (error) {
        showAutosaveWarning();
      }
    }

    function restoreAutosave() {
      let savedState;
      try {
        const storedState = localStorage.getItem(autosaveKey());
        if (!storedState) return false;
        savedState = JSON.parse(storedState);
      } catch (error) {
        showAutosaveWarning();
        return false;
      }

      if (!savedState || typeof savedState !== 'object') return false;

      document.getElementById('judul').value = savedState.judul || '';
      document.getElementById('judulCount').textContent = document.getElementById('judul').value.length;
      document.getElementById('dosen').value = savedState.dosen || '';
      document.getElementById('dosenCount').textContent = document.getElementById('dosen').value.length;
      document.getElementById('nuptkDosen').value = savedState.nuptkDosen || '';
      document.getElementById('abstrak').value = savedState.abstrak || '';
      document.getElementById('abstrakCount').textContent = document.getElementById('abstrak').value.length;
      document.getElementById('namaKelompok').value = savedState.namaKelompok || '';
      document.getElementById('kelompokCount').textContent = document.getElementById('namaKelompok').value.length;
      document.getElementById('linkGdrive').value = savedState.linkGdrive || '';

      const skemaVal = savedState.skema || '';
      if (skemaVal) {
        document.querySelectorAll('.skema-option').forEach(el => {
          if (el.querySelector('.skema-name')?.textContent.trim() === skemaVal) {
            selectSkema(el, skemaVal, false);
          }
        });
      }

      members = [];
      memberData = {};
      (Array.isArray(savedState.members) ? savedState.members.slice(0, 4) : []).forEach((member, index) => {
        const id = Date.now() + index;
        members.push(id);
        memberData[id] = member && typeof member === 'object'
          ? { nama: member.nama || '', nim: member.nim || '', fakultas: member.fakultas || '', id_prodi: member.id_prodi || null, prodi: member.prodi || '', kontak: member.kontak || '' }
          : { nama: '', nim: '', fakultas: '', id_prodi: null, prodi: '', kontak: '' };
      });
      while (members.length < 3) {
        const id = Date.now() + members.length + 10;
        members.push(id);
        memberData[id] = { nama: '', nim: '', fakultas: '', id_prodi: null, prodi: '', kontak: '' };
      }
      renderMembers();

      const savedStep = Number(savedState.currentStep);
      if (savedStep >= 1 && savedStep <= 4) goToStep(savedStep);
      const status = document.getElementById('autosaveStatus');
      if (status) status.textContent = 'Isian sebelumnya dipulihkan dari penyimpanan otomatis.';
      return true;
    }

    document.addEventListener('input', function(event) {
      if (event.target.matches('input, textarea')) scheduleAutosave();
    });
    document.addEventListener('change', function(event) {
      if (event.target.matches('select')) scheduleAutosave();
    });
    window.addEventListener('pagehide', function() {
      clearTimeout(autosaveTimer);
      saveAutosave();
    });

    // ======================== CONFIRMATION ========================
    function escapeConfirmation(value) {
      return String(value || '—').replace(/[&<>'"]/g, function(char) {
        const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' };
        return entities[char];
      });
    }

    function confirmationMemberRow(member, label, isLeader) {
      const nama = escapeConfirmation(member.nama);
      const nim = escapeConfirmation(member.nim);
      const prodi = escapeConfirmation(member.prodi);
      const fakultas = escapeConfirmation(member.fakultas);
      const kontak = escapeConfirmation(member.kontak);
      const roleStyle = isLeader ? 'color:var(--navy,#1B3A6B);' : 'color:var(--text-600,#4B5563);';
      return `<div style="padding:12px 0;border-bottom:1px solid var(--border-soft,#E5E7EB)">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:7px">
          <strong style="font-size:13px;${roleStyle}">${label}</strong>
          <span style="font-size:13px;font-weight:700;color:var(--text-900,#111827)">${nama}</span>
        </div>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px 18px;font-size:12px;color:var(--text-500,#6B7280)">
          <span><strong>NIM:</strong> ${nim}</span>
          <span><strong>Prodi:</strong> ${prodi}</span>
          <span><strong>Fakultas:</strong> ${fakultas}</span>
          <span><strong>Kontak:</strong> ${kontak}</span>
        </div>
      </div>`;
    }

    function fillConfirmation() {
      // Section: DATA PROPOSAL
      document.getElementById('conf-judul').textContent = document.getElementById('judul').value || '—';
      document.getElementById('conf-skema').innerHTML = selectedSkema
        ? `<span style="background:var(--navy-bg,#EFF6FF);color:var(--navy,#1B3A6B);font-weight:700;padding:3px 12px;border-radius:99px">${selectedSkema}</span>` : '—';
      const dosen = document.getElementById('dosen').value;
      const nuptk  = document.getElementById('nuptkDosen').value;
      document.getElementById('conf-dosen').innerHTML = (dosen || '—') + (nuptk ? `<br><span style="font-size:12px;color:var(--text-400,#9CA3AF)">NUPTK: ${nuptk}</span>` : '');
      const ab = document.getElementById('abstrak').value;
      document.getElementById('conf-abstrak').textContent = ab ? ab.slice(0, 150) + (ab.length > 150 ? '...' : '') : '—';

      // Section: ANGGOTA TIM
      saveMemberData();
      const nk = document.getElementById('namaKelompok').value;
      let membersHTML = '';
      if (nk) {
        membersHTML += `<div class="confirmation-row"><div class="conf-label">Nama Kelompok</div><div class="conf-value" style="color:var(--navy,#1B3A6B);font-weight:700">${escapeConfirmation(nk)}</div></div>`;
      }
      const ketua = {
        nama: MHS_NAMA,
        nim: MHS_NIM,
        prodi: MHS_PRODI,
        fakultas: MHS_FAKULTAS,
        kontak: MHS_EMAIL + (MHS_HP ? ' / ' + MHS_HP : '')
      };
      membersHTML += confirmationMemberRow(ketua, '👑 Ketua', true);
      members.forEach(function(id, index) {
        const anggota = memberData[id] || {};
        membersHTML += confirmationMemberRow(anggota, '👤 Anggota ' + (index + 1), false);
      });
      document.getElementById('conf-members').innerHTML = membersHTML;

      // Section: BERKAS
      const link = document.getElementById('linkGdrive').value.trim();
      document.getElementById('conf-file').innerHTML = link
        ? `<a href="${link}" target="_blank" rel="noopener" style="color:var(--clr-primary,#0556AF);font-weight:500;word-break:break-all">${link}</a>` : '<span style="color:var(--text-400)">—</span>';
    }

    // ======================== COLLECT DATA ========================
    function collectPayload(status) {
      saveMemberData();
      const ketua = {
        peran: 'ketua',
        nama: MHS_NAMA,
        nim: MHS_NIM,
        fakultas: MHS_FAKULTAS,
        prodi: MHS_PRODI,
        kontak: MHS_EMAIL + (MHS_HP ? ' / ' + MHS_HP : '')
      };
      const anggotaList = members.map(id => {
        const d = memberData[id] || {};
        return { peran: 'anggota', nama: d.nama || '', nim: d.nim || '', id_prodi: d.id_prodi || null, prodi: d.prodi || '', kontak: d.kontak || '' };
      });
      return {
        id: EDIT_ID || 0,
        mahasiswa_id: MHS_ID,
        judul: document.getElementById('judul').value.trim(),
        skema: selectedSkema,
        dosen: document.getElementById('dosen').value.trim(),
        nuptkDosen: document.getElementById('nuptkDosen').value.trim(),
        abstrak: document.getElementById('abstrak').value.trim(),
        namaKelompok: document.getElementById('namaKelompok').value.trim(),
        linkGdrive: document.getElementById('linkGdrive').value.trim(),
        status: status,
        members: [ketua, ...anggotaList]
      };
    }

    // ======================== SAVE DRAFT ========================
    async function saveDraft() {
      const payload = collectPayload('draft');
      try {
        const res  = await fetch('../api/mahasiswa.php?action=save', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || data.error) throw new Error(data.message || 'Gagal menyimpan draft');
        if (data.id) EDIT_ID = data.id;
        clearAutosave();
        const autosaveStatus = document.getElementById('autosaveStatus');
        if (autosaveStatus) autosaveStatus.textContent = 'Draft berhasil disimpan ke akun Anda.';
        document.getElementById('draftModalTitle').textContent = '"' + (payload.judul || 'Draft').slice(0, 45) + '" berhasil disimpan.';
        document.getElementById('draftModal').classList.add('open');
      } catch (e) {
        showToast('danger', 'Gagal', e.message);
      }
    }

    function closeDraftModal() { document.getElementById('draftModal').classList.remove('open'); }

    // ======================== SUBMIT ========================
    async function submitProposal() {
      const btn = document.getElementById('btnSubmit');
      btn.disabled = true;
      btn.innerHTML = '<span style="opacity:.6">Mengajukan...</span>';
      const payload = collectPayload('diajukan');
      try {
        const res = await fetch('../api/mahasiswa.php?action=save', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(payload)
        });

        // Baca sebagai teks dulu, lalu parse — supaya tahu persis isinya
        const text = await res.text();
        let data = {};
        try { data = JSON.parse(text); } catch(_) {
          console.error('Response bukan JSON:', text);
          throw new Error('Server mengirim respons yang tidak valid. Muat ulang halaman dan login kembali.');
        }

        if (data.success || data.id) {
          if (data.id) EDIT_ID = data.id;
          proposalSubmitted = true;
          clearAutosave();
          document.getElementById('successModal').classList.add('open');
          return;
        }

        throw new Error(data.message || 'Gagal mengajukan proposal');
      } catch (e) {
        showToast('danger', 'Gagal Mengajukan', e.message);
        btn.disabled = false;
        btn.innerHTML = '<svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Ajukan Proposal Sekarang';
      }
    }

    // ======================== TOAST ========================
    function showToast(type, title, message) {
      const icons = {
        success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        danger:  '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
      };
      const id = 'toast-' + Date.now();
      const el = document.createElement('div');
      el.className = `toast toast-${type}`;
      el.id = id;
      el.style.cssText = 'display:flex;align-items:flex-start;gap:10px;background:#fff;border-radius:10px;padding:12px 14px;box-shadow:0 4px 20px rgba(0,0,0,.12);min-width:260px;max-width:340px;';
      el.innerHTML = `
        <div style="flex-shrink:0;color:${type === 'success' ? '#10B981' : type === 'danger' ? '#EF4444' : '#F59E0B'}">
          <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">${icons[type] || icons.success}</svg>
        </div>
        <div style="flex:1"><div style="font-weight:700;font-size:13px">${title}</div><div style="font-size:12px;color:#64748B;margin-top:2px">${message}</div></div>
        <button onclick="document.getElementById('${id}').remove()" style="background:none;border:none;cursor:pointer;color:#94A3B8;font-size:16px;line-height:1;padding:0">×</button>`;
      document.getElementById('toastContainer').appendChild(el);
      setTimeout(() => el && el.remove(), 4500);
    }

    // ======================== SIDEBAR ========================
    const LS_KEY = 'pkm_sidebar';
    const sidebarEl = document.getElementById('sidebar');
    const mainEl    = document.getElementById('main');
    const overlayEl = document.getElementById('overlay');

    function setCollapsed(c) {
      sidebarEl.classList.toggle('collapsed', c);
      mainEl.classList.toggle('sidebar-collapsed', c);
      try { localStorage.setItem(LS_KEY, c ? '1' : '0'); } catch(e) {}
    }
    function toggleSidebar() { setCollapsed(!sidebarEl.classList.contains('collapsed')); }
    try { if (localStorage.getItem(LS_KEY) === '1') setCollapsed(true); } catch(e) {}
    function openMobile() { sidebarEl.classList.add('mobile-open'); overlayEl.classList.add('show'); document.body.style.overflow = 'hidden'; }
    function closeMobile() { sidebarEl.classList.remove('mobile-open'); overlayEl.classList.remove('show'); document.body.style.overflow = ''; }

    // ======================== INIT FAKULTAS DROPDOWN ========================
    function initKetua() {
      const fakSel = document.getElementById('ketuaFakultas');
      if (!fakSel) return;
      Object.keys(FAKULTAS_DATA).forEach(f => {
        const opt = document.createElement('option');
        opt.value = f; opt.textContent = f;
        fakSel.appendChild(opt);
      });
      if (MHS_FAKULTAS) {
        fakSel.value = MHS_FAKULTAS;
        updateProdi('ketuaFakultas', 'ketuaProdi', MHS_PRODI);
      }
    }

    // ======================== EDIT MODE — load proposal from DB ========================
    async function initEditMode() {
      if (!EDIT_ID) return;
      try {
        const res  = await fetch(`../api/mahasiswa.php?action=detail&id=${EDIT_ID}&mahasiswa_id=${MHS_ID}`, {
          credentials: 'same-origin'
        });
        const data = await res.json();
        if (!res.ok || data.error || !data.data) { showToast('danger', 'Gagal', 'Proposal tidak ditemukan.'); return; }
        const p = data.data;

        // Cek status boleh diedit
        if (!['draft', 'revisi', 'revisi_t2'].includes(p.status)) {
          showToast('warning', 'Tidak dapat diedit', 'Proposal dengan status "' + p.status + '" tidak dapat diedit.'); return;
        }

        document.getElementById('judul').value = p.judul || '';
        document.getElementById('judulCount').textContent = (p.judul || '').length;
        document.getElementById('dosen').value = p.dosen || p.nama_dosen_pembimbing || '';
        document.getElementById('dosenCount').textContent = (p.dosen || '').length;
        document.getElementById('nuptkDosen').value = p.nuptkDosen || p.nuptk_dosen_pembimbing || '';
        document.getElementById('abstrak').value = p.abstrak || '';
        document.getElementById('abstrakCount').textContent = (p.abstrak || '').length;
        document.getElementById('namaKelompok').value = p.namaKelompok || p.nama_kelompok || '';
        document.getElementById('kelompokCount').textContent = (p.namaKelompok || '').length;
        document.getElementById('linkGdrive').value = p.linkGdrive || p.link_gdrive || '';

        // Skema
        const skemaVal = p.skema || '';
        if (skemaVal) {
          document.querySelectorAll('.skema-option').forEach(el => {
            if (el.querySelector('.skema-name')?.textContent.trim() === skemaVal) selectSkema(el, skemaVal, false);
          });
        }

        // Anggota — skip ketua (index 0)
        const anggota = (p.anggota || []);
        members = []; memberData = {};
        anggota.forEach((a, i) => {
          const mid = Date.now() + i;
          members.push(mid);
          memberData[mid] = { nama: a.nama || '', nim: a.nim || '', id_prodi: a.id_prodi || null, prodi: a.prodi || '', kontak: a.kontak || '' };
        });
        // Pastikan selalu ada minimal 3 anggota selain ketua
        while (members.length < 3) {
          const mid = Date.now() + members.length + 100;
          members.push(mid);
          memberData[mid] = { nama: '', nim: '', id_prodi: null, prodi: '', kontak: '' };
        }
        renderMembers();
        if (!restoreAutosave()) saveAutosave();
      } catch(e) {
        showToast('danger', 'Error', e.message);
      }
    }

    // ======================== BOOTSTRAP ========================
    initKetua();
    renderMembers();
    // Auto add 3 anggota kosong jika baru
    if (!EDIT_ID) {
      for (let i = 0; i < 3; i++) {
        const mid = Date.now() + i;
        members.push(mid);
        memberData[mid] = { nama: '', nim: '', id_prodi: null, prodi: '', kontak: '' };
      }
      renderMembers();
      restoreAutosave();
    } else {
      initEditMode();
    }
  </script>
</body>
</html>
