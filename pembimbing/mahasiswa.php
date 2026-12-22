<?php
// pembimbing/mahasiswa.php
// Halaman ini menampilkan daftar proposal mahasiswa yang sedang dibimbing.
// Logika filter dan query tetap sama, tetapi penulisannya dibuat lebih jelas agar mudah dibaca.

session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

$userData = $_SESSION['user'];
$idDosen = $userData['id'];
$nama = $userData['nama'];
$peranDosen = isset($userData['peran_dosen']) ? $userData['peran_dosen'] : array();

if (!in_array('pembimbing', $peranDosen)) {
    header('Location: ../reviewer/index.php');
    exit;
}

require_once '../api/config.php';

$safeDosenId = mysqli_real_escape_string($conn, $idDosen);
$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$filterSkema = isset($_GET['skema']) ? trim($_GET['skema']) : '';
$filterPeriode = isset($_GET['periode']) ? (int) $_GET['periode'] : 0;
$searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';

$whereClause = "p.nuptk_dosen_pembimbing = '$safeDosenId' AND sp.kode_status != 'draft'";

if ($filterStatus == 'aktif') {
  $whereClause .= " AND sp.kode_status IN ('diajukan', 'direview_t2', 'review_t3', 'review_t2')";
} elseif ($filterStatus == 'selesai') {
  $whereClause .= " AND sp.kode_status IN ('lolos', 'tolak', 'lolos_final', 'tidak_lolos')";
} elseif ($filterStatus != '') {
    $safeFilterStatus = mysqli_real_escape_string($conn, $filterStatus);
    $whereClause .= " AND sp.kode_status = '$safeFilterStatus'";
}

if ($filterSkema != '') {
    $safeFilterSkema = mysqli_real_escape_string($conn, $filterSkema);
    $whereClause .= " AND sk.nama_skema = '$safeFilterSkema'";
}

if ($filterPeriode > 0) {
    $whereClause .= " AND p.id_periode = '$filterPeriode'";
}

if ($searchTerm != '') {
    $safeSearchTerm = mysqli_real_escape_string($conn, $searchTerm);
    $whereClause .= " AND (p.judul LIKE '%$safeSearchTerm%' OR m.nama LIKE '%$safeSearchTerm%' OR m.nim LIKE '%$safeSearchTerm%')";
}

$queryProposalMahasiswa = "SELECT m.nama AS nama_mhs, m.nim, m.email, m.hp, p.id AS id_proposal, p.judul, sk.nama_skema AS skema,
                                  sp.kode_status AS status, pe.nama_periode
                           FROM proposal p
                           LEFT JOIN mahasiswa m ON m.nim = p.nim_pengusul
                           LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
                           LEFT JOIN status_proposal sp ON sp.id = p.id_status
                           LEFT JOIN periode pe ON pe.id_periode = p.id_periode
                           WHERE $whereClause
                           ORDER BY p.updated_at DESC";

$hasilProposalMahasiswa = mysqli_query($conn, $queryProposalMahasiswa);
$daftarMahasiswa = array();

if ($hasilProposalMahasiswa) {
    while ($barisProposal = mysqli_fetch_assoc($hasilProposalMahasiswa)) {
        $daftarMahasiswa[] = $barisProposal;
    }
}

$queryPeriode = "SELECT id_periode, nama_periode, tahun FROM periode ORDER BY tahun DESC";
$hasilPeriode = mysqli_query($conn, $queryPeriode);
$periodeRows = array();

if ($hasilPeriode) {
    while ($barisPeriode = mysqli_fetch_assoc($hasilPeriode)) {
        $periodeRows[] = $barisPeriode;
    }
}

$daftarSkema = array('PKM-RE', 'PKM-RSH', 'PKM-K', 'PKM-PM', 'PKM-KC', 'PKM-PI', 'PKM-VGK', 'PKM-KI', 'PKM-AI', 'PKM-GFT');
$opsiStatus = array(
    'diajukan' => 'Diajukan',
    'lolos_t1' => 'Lolos T1',
    'direview_t2' => 'Review T2',
    'revisi_t2' => 'Perlu Revisi',
    'review_t3' => 'Penjurian T3',
    'lolos' => 'Lolos Final',
    'tolak' => 'Tidak Lolos'
);

function statusLabelMahasiswa($status) {
    $labels = array(
        'diajukan' => 'Diajukan',
        'direview_t2' => 'Review T2',
        'review_t2' => 'Review T2',
        'revisi_t2' => 'Perlu Revisi',
        'review_t3' => 'Penjurian T3',
        'lolos' => 'Lolos',
        'tolak' => 'Tidak Lolos',
        'lolos_final' => 'Lolos Final',
        'tidak_lolos' => 'Tidak Lolos'
    );

    return isset($labels[$status]) ? $labels[$status] : ($status ?: '—');
}

function statusBadgeMahasiswa($status) {
    $classes = array(
        'diajukan' => 'badge-diajukan',
        'lolos_t1' => 'badge-lolos',
        'direview_t2' => 'badge-direview',
        'review_t2' => 'badge-direview',
        'revisi_t2' => 'badge-revisi',
        'review_t3' => 'badge-direview',
        'lolos' => 'badge-lolos',
        'tolak' => 'badge-tolak'
    );

    return isset($classes[$status]) ? $classes[$status] : 'badge-draft';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Proposal Mahasiswa</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.2" rel="stylesheet">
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
    .filter-active-badge { display:inline-flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; font-weight:600; color:var(--navy); background:var(--navy-bg); padding:5px 12px; border-radius:var(--r-full); border:1px solid rgba(27,58,107,.2); }
  </style>
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <aside class="sidebar pembimbing-sidebar" id="sidebar">
      <div class="sidebar-inner">
        <div class="sidebar-header">
          <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo" onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
          <div class="sidebar-brand">
            <div class="sidebar-brand-name">PKM Center</div>
            <div class="sidebar-brand-sub">Panel Pembimbing</div>
          </div>
        </div>
        <nav class="sidebar-nav">
          <a href="index.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="link-text">Dashboard</span>
          </a>
          <a href="mahasiswa.php" class="sidebar-link active">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <span class="link-text">Proposal Mahasiswa</span>
          </a>
          <a href="panduan.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <span class="link-text">Panduan PKM</span>
          </a>
          <div class="sidebar-sep"></div>
          <a href="ubah-sandi.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg>
            <span class="link-text">Ubah kata sandi</span>
          </a>
          <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            <span class="link-text">Logout</span>
          </a>
        </nav>
        <div class="sidebar-footer">
          <div class="sidebar-user">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($nama); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($idDosen); ?> · Pembimbing</div>
            </div>
          </div>
        </div>
      </div>
    </aside>

    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb"><a href="index.php">Dashboard</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Proposal Mahasiswa</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Pembimbing</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <div class="page-header">
          <div class="page-title">Proposal Mahasiswa</div>
          <div class="page-subtitle">Daftar proposal mahasiswa yang sedang Anda bimbing.</div>
        </div>

        <div class="card animate-up">
          <div class="card-header">
            <div>
              <div class="card-title">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="vertical-align:-2px;margin-right:5px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Daftar Mahasiswa
              </div>
              <?php if ($filterStatus || $filterSkema || $filterPeriode > 0 || $searchTerm): ?>
              <div class="filter-active-badge">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M11 12h2m-2 4h2"/></svg>
                Filter aktif
                <a href="mahasiswa.php" style="color:var(--navy);line-height:0" aria-label="Reset filter"><svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg></a>
              </div>
              <?php endif; ?>
            </div>
            <div class="filter-bar">
              <form method="GET" style="display:contents">
                <div class="search-wrap">
                  <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input type="text" name="q" class="search-input" placeholder="Cari judul, nama, NIM..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                </div>
                <select name="skema" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Skema</option>
                  <?php foreach ($daftarSkema as $opsiSkema): ?>
                  <option value="<?php echo htmlspecialchars($opsiSkema); ?>" <?php if ($filterSkema == $opsiSkema) { echo 'selected'; } ?>><?php echo htmlspecialchars($opsiSkema); ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="periode" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Periode</option>
                  <?php foreach ($periodeRows as $periode): ?>
                  <option value="<?php echo (int)$periode['id_periode']; ?>" <?php if ($filterPeriode == (int)$periode['id_periode']) { echo 'selected'; } ?>><?php echo htmlspecialchars($periode['nama_periode']); ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="status" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Status</option>
                  <option value="aktif" <?php if ($filterStatus == 'aktif') { echo 'selected'; } ?>>Sedang Berjalan</option>
                  <option value="selesai" <?php if ($filterStatus == 'selesai') { echo 'selected'; } ?>>Selesai</option>
                  <?php foreach ($opsiStatus as $kunciStatus => $labelStatus): ?>
                  <option value="<?php echo $kunciStatus; ?>" <?php if ($filterStatus == $kunciStatus) { echo 'selected'; } ?>><?php echo $labelStatus; ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </form>
            </div>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($daftarMahasiswa): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Mahasiswa</th>
                  <th>Judul Proposal</th>
                  <th>Skema</th>
                  <th>Periode</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarMahasiswa as $indexBaris => $barisMahasiswa): ?>
                <tr>
                  <td><?php echo $indexBaris + 1; ?></td>
                  <td><strong><?php echo htmlspecialchars($barisMahasiswa['nama_mhs']); ?></strong><br><small><?php echo htmlspecialchars($barisMahasiswa['nim']); ?></small></td>
                  <td><?php echo htmlspecialchars($barisMahasiswa['judul']); ?></td>
                  <td><span class="badge-skema"><?php echo htmlspecialchars($barisMahasiswa['skema']); ?></span></td>
                  <td style="font-size:12px;color:var(--text-500)"><?php echo $barisMahasiswa['nama_periode'] ? htmlspecialchars($barisMahasiswa['nama_periode']) : '—'; ?></td>
                  <td><span class="badge <?php echo statusBadgeMahasiswa($barisMahasiswa['status']); ?>"><?php echo htmlspecialchars(statusLabelMahasiswa($barisMahasiswa['status'])); ?></span></td>
                  <td><a href="proposal-detail.php?id=<?php echo (int)$barisMahasiswa['id_proposal']; ?>" class="btn btn-secondary btn-sm">Detail</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-title">Belum ada proposal mahasiswa</div>
              <div class="empty-subtitle">Mahasiswa yang mencantumkan NUPTK Anda akan muncul di sini.</div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <script>
    function openMobile(){document.getElementById('sidebar').classList.add('mobile-open');document.getElementById('overlay').classList.add('show')}
    function closeMobile(){document.getElementById('sidebar').classList.remove('mobile-open');document.getElementById('overlay').classList.remove('show')}
    function toggleSidebar(){var s=document.getElementById('sidebar'); if(s){s.classList.toggle('collapsed');}}
  </script>
</body>
</html>
