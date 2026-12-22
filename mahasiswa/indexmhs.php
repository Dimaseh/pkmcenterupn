<?php
// mahasiswa/indexmhs.php
// File ini adalah dashboard utama untuk aktor mahasiswa.
// Alur logikanya:
// 1. cek apakah user sudah login
// 2. pastikan role user adalah mahasiswa
// 3. ambil data proposal mahasiswa
// 4. hitung statistik proposal
// 5. tampilkan dashboard dan daftar proposal

session_start();

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SESSION['user']['role'] != 'mahasiswa') {
    header('Location: ../login.php');
    exit;
}

require_once '../api/config.php';
syncProposalStatusesBySchedule($conn);

function normalizeStatusProposal($status): string
{
    $status = trim((string) $status);
    return $status !== '' ? $status : 'draft';
}

function getStatusConfiguration(): array
{
    return array(
        'draft'       => array('cls' => 'badge-draft',    'label' => 'Draft'),
        'diajukan'    => array('cls' => 'badge-diajukan', 'label' => 'Diajukan'),
        'lolos_t1'    => array('cls' => 'badge-lolos',    'label' => 'Lolos T1 ✅'),
        'direview_t2' => array('cls' => 'badge-direview', 'label' => 'Review T2'),
        'revisi_t2'   => array('cls' => 'badge-revisi',   'label' => 'Revisi T2 🔄'),
        'review_t3'   => array('cls' => 'badge-direview', 'label' => 'Review T3 ⚖️'),
        'lolos'       => array('cls' => 'badge-lolos',    'label' => 'Lolos Final 🏆'),
        'tolak'       => array('cls' => 'badge-tolak',    'label' => 'Tidak Lolos')
    );
}

function getStatusBadgeData(string $status): array
{
    $statusConfig = getStatusConfiguration();
    return $statusConfig[$status] ?? array('cls' => 'badge-draft', 'label' => ucfirst(str_replace('_', ' ', $status)));
}

function getProposalDataByStudent(mysqli $conn, string $mahasiswaId): array
{
    $queryProposal = "SELECT p.id, p.judul, p.tanggal_pengajuan, p.created_at,
                            sk.nama_skema AS skema, sp.kode_status AS status,
                            d.nama_lengkap AS reviewer
                      FROM proposal p
                      LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
                      LEFT JOIN status_proposal sp ON sp.id = p.id_status
                      LEFT JOIN dosen d ON d.nuptk = p.nuptk_reviewer
                      WHERE p.nim_pengusul = ?
                      ORDER BY p.created_at DESC";

    $statement = $conn->prepare($queryProposal);
    $proposals = array();

    if ($statement) {
        $statement->bind_param('s', $mahasiswaId);
        $statement->execute();
        $result = $statement->get_result();

        while ($proposalRow = $result->fetch_assoc()) {
            $proposals[] = $proposalRow;
        }

        $statement->close();
    }

    return $proposals;
}

function countProposalStatuses(array $proposals): array
{
    $statusSummary = array(
        'draft' => 0,
        'diajukan' => 0,
        'lolos_t1' => 0,
        'direview_t2' => 0,
        'revisi_t2' => 0,
        'review_t3' => 0,
        'lolos' => 0,
        'tolak' => 0
    );

    foreach ($proposals as $proposal) {
        $statusProposal = normalizeStatusProposal($proposal['status'] ?? '');

        if (isset($statusSummary[$statusProposal])) {
            $statusSummary[$statusProposal] += 1;
        }
    }

    return $statusSummary;
}

$user = $_SESSION['user'];
$mahasiswaId = $user['identitas'] ?? '';
$userName = $user['nama'] ?? '';
$userNim = $user['identitas'] ?? '';
$userProdi = $user['prodi'] ?? '';

$proposals = getProposalDataByStudent($conn, $mahasiswaId);
$statusSummary = countProposalStatuses($proposals);
$totalProposal = count($proposals);
$total = $totalProposal;

$cntDraft = $statusSummary['draft'];
$cntReview = $statusSummary['direview_t2'] + $statusSummary['review_t3'];
$cntRevisi = $statusSummary['revisi_t2'];
$cntLolos = $statusSummary['lolos_t1'] + $statusSummary['lolos'];
$cntTolak = $statusSummary['tolak'];

// =========================================================================
// MENGAMBIL DATA PENGUMUMAN UNTUK DITAMPILKAN DI SIDEBAR
// =========================================================================
$announcementQuery = "SELECT judul, isi, tanggal FROM pengumuman ORDER BY tanggal DESC, id DESC LIMIT 5";
$announcementResult = mysqli_query($conn, $announcementQuery);
$pengumuman = array();
if ($announcementResult) {
    while ($announcementRow = mysqli_fetch_assoc($announcementResult)) {
        $pengumuman[] = $announcementRow;
    }
}

// =========================================================================
// MENGAMBIL DATA JADWAL SELEKSI UNTUK DITAMPILKAN (HANYA PERIODE AKTIF)
// =========================================================================
$jadwal = array();
$selectionScheduleQuery = "SELECT js.label, js.tanggal_mulai, js.tanggal_selesai
                          FROM jadwal_seleksi js
                          JOIN periode pe ON pe.id_periode = js.id_periode
                          WHERE pe.status = 'aktif'
                          ORDER BY js.urutan ASC";
$selectionScheduleResult = mysqli_query($conn, $selectionScheduleQuery);
if ($selectionScheduleResult) {
    while ($scheduleRow = mysqli_fetch_assoc($selectionScheduleResult)) {
        $jadwal[] = $scheduleRow;
    }
}

// =========================================================================
// KONFIGURASI TAMPILAN STATUS (Warna dan Nama Label)
// =========================================================================
$STATUS_CFG = getStatusConfiguration();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard Saya — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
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
          <a href="indexmhs.php" class="sidebar-link active">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="link-text">Dashboard</span>
          </a>
          <a href="proposal-tambah.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="link-text">Tambah Proposal</span>
          </a>
          <a href="#daftar" class="sidebar-link" onclick="scrollTo('daftar',event)">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span class="link-text">Proposal Saya</span>
            <span class="sidebar-badge"><?php echo $total; ?></span>
          </a>
          <a href="panduan.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <span class="link-text">Panduan PKM</span>
          </a>
          <a href="#pengumuman" class="sidebar-link" onclick="scrollTo('pengumuman',event)">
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
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($userName); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($userName); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($userNim); ?> · Mahasiswa</div>
            </div>
          </div>
        </div>
      </div>
    </aside>

    <!-- MAIN -->
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb"><a href="indexmhs.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Dashboard</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($userName); ?></span>
              <span class="topbar-user-role"><?php echo htmlspecialchars($userNim); ?> · Mahasiswa</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($userName); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <!-- Greeting -->
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Halo, <?php 
              $pecah_nama = explode(' ', $userName);
              echo htmlspecialchars($pecah_nama[0]); 
            ?> 👋</div>
            <div class="greeting-sub">Pantau proposal PKM kamu dan lanjutkan proses pengajuan di sini.</div>
          </div>
          <div class="greeting-actions">
            <a href="proposal-tambah.php" class="btn btn-primary">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
              Ajukan Proposal Baru
            </a>
            <a href="#daftar" class="btn btn-outline-navy" onclick="scrollTo('daftar',event)">Lihat Proposal Saya</a>
          </div>
        </div>

        <!-- Stat Cards -->
        <div class="stat-grid animate-up">
          <div class="stat-card"><div class="stat-icon ic-total"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $total; ?></div><div class="stat-label">Total Proposal</div></div><div class="stat-accent" style="background:var(--navy)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-draft"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntDraft; ?></div><div class="stat-label">Draft</div></div><div class="stat-accent" style="background:var(--c-draft)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-review"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntReview; ?></div><div class="stat-label">Direview</div></div><div class="stat-accent" style="background:var(--c-review)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-revisi"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntRevisi; ?></div><div class="stat-label">Perlu Revisi</div></div><div class="stat-accent" style="background:var(--c-revisi)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-lolos"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntLolos; ?></div><div class="stat-label">Lolos</div></div><div class="stat-accent" style="background:var(--c-lolos)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-tolak"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntTolak; ?></div><div class="stat-label">Tidak Lolos</div></div><div class="stat-accent" style="background:var(--c-tolak)"></div></div>
        </div>

        <!-- Proposal Table -->
        <div class="card animate-up" id="daftar">
          <div class="card-header">
            <div class="card-title">📄 Proposal Saya</div>
            <div class="filter-bar">
              <div class="search-wrap">
                <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" class="search-input" id="searchInput" placeholder="Cari judul..." oninput="filterTable()">
              </div>
              <select class="filter-select" id="statusFilter" onchange="filterTable()">
                <option value="">Semua Status</option>
                <?php foreach ($STATUS_CFG as $k => $v): ?>
                <option value="<?php echo $k; ?>"><?php echo $v['label']; ?></option>
                <?php endforeach; ?>
              </select>
              <a href="proposal-tambah.php" class="btn btn-primary btn-sm">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah
              </a>
            </div>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($proposals): ?>
            <table class="data-table" id="proposalTable">
              <thead>
                <tr>
                  <th class="col-no">No</th>
                  <th>Judul Proposal</th>
                  <th class="col-skema" style="text-align:center">Skema</th>
                  <th class="col-date">Tanggal</th>
                  <th class="col-status">Status</th>
                  <th class="col-aksi">Aksi</th>
                </tr>
              </thead>
              <tbody id="tableBody">
                <?php foreach ($proposals as $i => $p):
                  if (isset($p['status']) && $p['status'] != '') { $s = $p['status']; } else { $s = 'draft'; }
                  if (isset($STATUS_CFG[$s])) { $sc = $STATUS_CFG[$s]; } else { $sc = array('cls'=>'badge-draft','label'=>$s); }
                  
                  if ($p['tanggal_pengajuan'] != '') {
                      $tgl = date('d M Y', strtotime($p['tanggal_pengajuan']));
                  } else {
                      $tgl = date('d M Y', strtotime($p['created_at']));
                  }
                  
                  $judul = htmlspecialchars($p['judul']);
                  if ($s == 'draft') { $canEdit = true; } else { $canEdit = false; }
                  if ($s == 'draft') { $canDelete = true; } else { $canDelete = false; }
                  
                  if (isset($p['reviewer']) && $p['reviewer'] != '') { $reviewer = $p['reviewer']; } else { $reviewer = '—'; }
                ?>
                <tr data-judul="<?php echo strtolower(htmlspecialchars($p['judul'])); ?>" data-status="<?php echo $s; ?>">
                  <td class="col-no"><span class="row-num"><?php echo $i+1; ?></span></td>
                  <td>
                    <div class="judul-wrap">
                      <span class="judul-text" title="<?php echo $judul; ?>"><?php echo $judul; ?></span>
                      <span class="judul-sub">Reviewer: <?php echo htmlspecialchars($reviewer); ?></span>
                    </div>
                  </td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($p['skema']); ?></span></td>
                  <td class="col-date" style="font-size:12px;color:var(--text-400)"><?php echo $tgl; ?></td>
                  <td class="col-status"><span class="badge <?php echo $sc['cls']; ?>"><?php echo $sc['label']; ?></span></td>
                  <td class="col-aksi">
                    <div class="table-actions">
                      <a href="proposal-detail.php?id=<?php echo $p['id']; ?>" class="btn btn-secondary btn-sm">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Detail
                      </a>
                      <?php if ($canEdit): ?>
                      <a href="proposal-tambah.php?edit=<?php echo $p['id']; ?>" class="btn btn-warning btn-sm">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit
                      </a>
                      <?php endif; ?>
                      <?php if ($canDelete): ?>
                      <button class="btn btn-outline-danger btn-sm" onclick="openDelete(<?php echo $p['id']; ?>,'<?php echo addslashes(mb_substr($p['judul'],0,40)); ?>')">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                      </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state" id="emptyState">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div>
              <div class="empty-title">Belum ada proposal</div>
              <div class="empty-text">Kamu belum mengajukan proposal PKM. Mulai sekarang!</div>
              <a href="proposal-tambah.php" class="btn btn-primary btn-sm">+ Ajukan Proposal Pertama</a>
            </div>
            <?php endif; ?>
            <!-- Empty state saat filter tidak cocok -->
            <div class="empty-state" id="filterEmpty" style="display:none">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></div>
              <div class="empty-title">Tidak ditemukan</div>
              <div class="empty-text">Tidak ada proposal yang cocok dengan filter.</div>
            </div>
          </div>
          <div class="pagination">
            <div class="pagination-info" id="paginInfo">Menampilkan <?php echo $total; ?> proposal</div>
          </div>
        </div>

        <!-- Info bawah: Pengumuman + Jadwal -->
        <div class="info-bottom" id="pengumuman">
          <!-- Pengumuman -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">📢 Pengumuman</div>
              <a href="../index.html#pengumuman" class="btn btn-ghost btn-sm" style="font-size:11.5px;color:var(--navy)">Lihat semua</a>
            </div>
            <div style="padding:4px 18px 12px">
              <?php if ($pengumuman): ?>
              <?php $annColors = array('var(--navy)','var(--c-lolos)','var(--gold)','var(--c-draft)','var(--c-review)'); ?>
              <?php foreach ($pengumuman as $i => $ann): ?>
              <div class="ann-item">
                <div class="ann-dot" style="background:<?php echo $annColors[$i%count($annColors)]; ?>"></div>
                <div>
                  <div class="ann-date"><?php echo date('d M Y', strtotime($ann['tanggal'])); ?></div>
                  <div class="ann-title"><?php echo htmlspecialchars($ann['judul']); ?></div>
                  <?php if ($ann['isi'] != ''): ?>
                    <div style="font-size:12px;color:var(--text-500);margin-top:2px">
                        <?php 
                        $isi_pendek = mb_substr($ann['isi'], 0, 120);
                        echo htmlspecialchars($isi_pendek); 
                        if (mb_strlen($ann['isi']) > 120) {
                            echo '...';
                        }
                        ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
              <?php else: ?>
              <div style="font-size:13px;color:var(--text-400);text-align:center;padding:20px 0">Belum ada pengumuman.</div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Jadwal Penting -->
          <div class="card">
            <div class="card-header"><div class="card-title">⏰ Jadwal Penting</div></div>
            <div style="padding:4px 18px 12px">
              <?php if ($jadwal): ?>
              <?php
              $BLN = array('JAN','FEB','MAR','APR','MEI','JUN','JUL','AGU','SEP','OKT','NOV','DES');
              $now = new DateTime(); 
              $now->setTime(0,0,0);
              
              foreach ($jadwal as $j):
                if (isset($j['tanggal_mulai']) && $j['tanggal_mulai'] != '') {
                    $isoM = $j['tanggal_mulai'];
                } else {
                    $isoM = '';
                }
                
                if (isset($j['tanggal_selesai']) && $j['tanggal_selesai'] != '') {
                    $isoA = $j['tanggal_selesai'];
                } else {
                    $isoA = $isoM;
                }
                
                if ($isoM != '') {
                    $dtM = new DateTime($isoM);
                    $dayNum = $dtM->format('j');
                    $monIdx = (int)$dtM->format('n') - 1;
                    $monStr = $BLN[$monIdx];
                } else {
                    $dayNum = '--';
                    $monStr = '---';
                }
                
                $badge = '';
                if ($isoA != '') {
                  $dtA = new DateTime($isoA);
                  $diff_obj = $dtA->diff($now);
                  $diff = $diff_obj->days;
                  if ($dtA < $now) {
                      $diff = -$diff;
                  }
                  
                  if ($diff < 0) {
                      $badge = '<span style="font-size:11px;font-weight:600;color:var(--text-400);background:#F1F5F9;padding:3px 10px;border-radius:99px;border:1px solid var(--border)">Selesai</span>';
                  } elseif ($diff == 0) {
                      $badge = '<span style="font-size:11px;font-weight:700;color:#fff;background:#EF4444;padding:3px 10px;border-radius:99px">Hari Ini!</span>';
                  } elseif ($diff <= 3) {
                      $badge = '<span style="font-size:11px;font-weight:700;color:#fff;background:#EF4444;padding:3px 10px;border-radius:99px">' . $diff . ' hari lagi</span>';
                  } elseif ($diff <= 14) {
                      $badge = '<span style="font-size:11px;font-weight:700;color:#92400E;background:#FEF3C7;padding:3px 10px;border-radius:99px">' . $diff . ' hari lagi</span>';
                  } else {
                      $badge = '<span style="font-size:11px;font-weight:600;color:var(--navy);background:var(--navy-bg);padding:3px 10px;border-radius:99px">' . $diff . ' hari lagi</span>';
                  }
                }
              ?>
              <div class="deadline-item">
                <div class="dl-date-box"><div class="dl-day"><?php echo $dayNum; ?></div><div class="dl-month"><?php echo $monStr; ?></div></div>
                <div class="dl-info">
                  <div class="dl-title" style="font-size:13px;font-weight:600"><?php echo htmlspecialchars($j['label']); ?></div>
                  <div class="dl-sub"><?php 
                  if ($isoM != '') {
                      $tglM = date('d M Y', strtotime($isoM));
                      if (isset($j['tanggal_selesai']) && $j['tanggal_selesai'] != '' && $j['tanggal_selesai'] != $isoM) {
                          $tglS = date('d M Y', strtotime($j['tanggal_selesai']));
                          echo $tglM . ' - ' . $tglS;
                      } else {
                          echo $tglM;
                      }
                  } else {
                      echo '<span style="color:var(--text-300);font-style:italic">Belum diatur</span>';
                  }
                  ?></div>
                </div>
                <?php echo $badge; ?>
              </div>
              <?php endforeach; ?>
              <?php else: ?>
              <div style="font-size:13px;color:var(--text-400);text-align:center;padding:20px 0">Jadwal belum tersedia.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Hapus -->
  <div class="modal-backdrop" id="modalDelete">
    <div class="modal">
      <div class="modal-header">
        <div class="modal-icon danger"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></div>
        <div><div class="modal-title">Hapus Proposal?</div><div class="modal-sub" id="deleteSub">Tindakan ini tidak dapat dibatalkan.</div></div>
      </div>
      <div class="modal-body"><p class="modal-text">Semua data proposal akan terhapus secara permanen.</p></div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeModal('modalDelete')">Batal</button>
        <button class="btn btn-danger" id="btnDoDelete">
          <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
          Hapus
        </button>
      </div>
    </div>
  </div>

  <div class="toast-wrap" id="toastWrap"></div>
  <script>
    // Sidebar
    const LS_KEY='pkm_sidebar',sidebar=document.getElementById('sidebar'),mainEl=document.getElementById('main'),overlayEl=document.getElementById('overlay');
    function setCollapsed(c){sidebar.classList.toggle('collapsed',c);mainEl.classList.toggle('sidebar-collapsed',c);try{localStorage.setItem(LS_KEY,c?'1':'0');}catch(e){}}
    function toggleSidebar(){setCollapsed(!sidebar.classList.contains('collapsed'));}
    try{if(localStorage.getItem(LS_KEY)==='1')setCollapsed(true);}catch(e){}
    function openMobile(){sidebar.classList.add('mobile-open');overlayEl.classList.add('show');document.body.style.overflow='hidden';}
    function closeMobile(){sidebar.classList.remove('mobile-open');overlayEl.classList.remove('show');document.body.style.overflow='';}
    function openModal(id){document.getElementById(id)?.classList.add('open');}
    function closeModal(id){document.getElementById(id)?.classList.remove('open');}
    function scrollTo(id,e){if(e)e.preventDefault();document.getElementById(id)?.scrollIntoView({behavior:'smooth',block:'start'});if(window.innerWidth<768)closeMobile();}

    // Filter tabel (client-side — data sudah dirender PHP)
    function filterTable(){
      const q=(document.getElementById('searchInput').value||'').toLowerCase();
      const s=document.getElementById('statusFilter').value;
      const rows=document.querySelectorAll('#tableBody tr');
      let visible=0;
      for (let i = 0; i < rows.length; i++) {
        const r = rows[i];
        const judul = r.getAttribute('data-judul') || '';
        const status = r.getAttribute('data-status') || '';
        
        let show = true;
        if (q != '' && !judul.includes(q)) {
            show = false;
        }
        if (s != '' && status != s) {
            show = false;
        }
        
        if (show) {
            r.style.display = '';
            visible++;
        } else {
            r.style.display = 'none';
        }
      }
      document.getElementById('paginInfo').textContent='Menampilkan '+visible+' proposal';
      const fe=document.getElementById('filterEmpty');
      const tbl=document.getElementById('proposalTable');
      if(fe&&tbl){
          if (visible === 0 && rows.length > 0) {
              fe.style.display = 'flex';
          } else {
              fe.style.display = 'none';
          }
      }
    }

    // Hapus proposal (via API)
    let deleteId=null;
    function openDelete(id,judul){
        deleteId=id;
        document.getElementById('deleteSub').textContent=judul+'...';
        openModal('modalDelete');
    }
    
    const btnDoDelete = document.getElementById('btnDoDelete');
    if (btnDoDelete) {
        btnDoDelete.addEventListener('click', function() {
          if (!deleteId) return;
          
          fetch('../api/mahasiswa.php?action=delete', {
              method: 'POST',
              headers: {'Content-Type': 'application/json'},
              body: JSON.stringify({id: deleteId})
          })
          .then(function(response) {
              return response.json();
          })
          .then(function(d) {
              if (d.error) {
                  toast('danger', 'Gagal', d.message);
              } else {
                  closeModal('modalDelete');
                  toast('success', 'Berhasil', 'Proposal berhasil dihapus.');
                  setTimeout(function() {
                      location.reload();
                  }, 1200);
              }
          })
          .catch(function(e) {
              toast('danger', 'Gagal', 'Terjadi kesalahan sistem.');
          });
        });
    }

    // Toast
    const TOAST_ICONS = {
        success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        danger: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
        info: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
    };
    function toast(type, title, message) {
        const id = 'toast-' + Date.now();
        const el = document.createElement('div');
        el.className = 'toast t-' + type;
        el.id = id;
        
        let icon = TOAST_ICONS.info;
        if (TOAST_ICONS[type]) {
            icon = TOAST_ICONS[type];
        }
        
        el.innerHTML = '<div class="toast-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">' + icon + '</svg></div><div class="toast-msg"><div class="toast-titl">' + title + '</div><div class="toast-text">' + (message || '') + '</div></div><button class="toast-close" onclick="document.getElementById(\'' + id + '\').remove()"><svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>';
        document.getElementById('toastWrap').appendChild(el);
        setTimeout(function() {
            const t = document.getElementById(id);
            if (t) {
                t.remove();
            }
        }, 4500);
    }
  </script>
</body>
</html>
