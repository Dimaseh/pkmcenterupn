<?php
// reviewer/penugasan.php
// File ini menampilkan daftar proposal aktif yang diberikan kepada reviewer.
// Struktur tetap sama, tetapi variabel dan query dibuat lebih jelas agar alur mudah dibaca.

session_start();

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

require_once '../api/config.php';
syncProposalStatusesBySchedule($conn);

$reviewerData = $_SESSION['user'];
$user = $reviewerData;
$reviewerId = $reviewerData['id'];
$dosenId = $reviewerId;
$reviewerName = $reviewerData['nama'];
$nama = $reviewerName;

$searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';
$selectedSkema = isset($_GET['skema']) ? trim($_GET['skema']) : '';
$selectedPeriode = isset($_GET['periode']) ? (int) $_GET['periode'] : 0;
$selectedStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$showAllAssignments = isset($_GET['semua']) && $_GET['semua'] == '1';

$queryAssignedProposal = "SELECT p.id, p.judul, sk.nama_skema AS skema, sp.kode_status AS status,
                                m.nama AS mhs_nama, m.nim AS mhs_nim, p.tanggal_pengajuan,
                                pe.nama_periode
                         FROM proposal p
                         JOIN status_proposal sp ON sp.id = p.id_status
                         JOIN skema_pkm sk ON sk.id = p.id_skema
                         JOIN mahasiswa m ON m.nim = p.nim_pengusul
                         LEFT JOIN periode pe ON pe.id_periode = p.id_periode
                         WHERE p.nuptk_reviewer = '$reviewerId'";

if (!$showAllAssignments) {
    $queryAssignedProposal .= " AND (sp.kode_status = 'direview_t2' OR sp.kode_status = 'revisi_t2' OR sp.kode_status = 'review_t3')";
}

if ($searchTerm != '') {
    $safeSearchTerm = mysqli_real_escape_string($conn, $searchTerm);
    $queryAssignedProposal .= " AND (p.judul LIKE '%$safeSearchTerm%' OR m.nama LIKE '%$safeSearchTerm%' OR m.nim LIKE '%$safeSearchTerm%')";
}

if ($selectedSkema != '') {
    $safeSelectedSkema = mysqli_real_escape_string($conn, $selectedSkema);
    $queryAssignedProposal .= " AND sk.nama_skema = '$safeSelectedSkema'";
}

if ($selectedPeriode > 0) {
    $queryAssignedProposal .= " AND p.id_periode = '$selectedPeriode'";
}

if ($selectedStatus == 'belum_dinilai') {
  $queryAssignedProposal .= " AND sp.kode_status IN ('direview_t2', 'review_t3')";
} elseif ($selectedStatus != '') {
    $safeSelectedStatus = mysqli_real_escape_string($conn, $selectedStatus);
    $queryAssignedProposal .= " AND sp.kode_status = '$safeSelectedStatus'";
}

$queryAssignedProposal .= " ORDER BY p.updated_at DESC";

$queryPeriode = "SELECT id_periode, nama_periode, tahun FROM periode ORDER BY tahun DESC";
$hasilPeriode = mysqli_query($conn, $queryPeriode);
$periodeRows = array();

if ($hasilPeriode) {
    while ($periodeRow = mysqli_fetch_assoc($hasilPeriode)) {
        $periodeRows[] = $periodeRow;
    }
}

$hasilProposal = mysqli_query($conn, $queryAssignedProposal);
$proposalRows = array();

while ($rowProposal = mysqli_fetch_assoc($hasilProposal)) {
    $proposalRows[] = $rowProposal;
}

$STATUS = array(
  'diajukan' => array('cls' => 'badge-diajukan', 'label' => 'Diajukan'),
  'lolos_t1' => array('cls' => 'badge-lolos', 'label' => 'Lolos T1'),
    'direview_t2' => array('cls' => 'badge-direview', 'label' => 'Tahap 2 — Belum Dinilai'),
    'revisi_t2' => array('cls' => 'badge-revisi', 'label' => 'Revisi T2 🔄'),
  'review_t3' => array('cls' => 'badge-direview', 'label' => 'Tahap 3 — Penjurian ⚖️'),
  'lolos' => array('cls' => 'badge-lolos', 'label' => 'Lolos 🏆'),
  'tolak' => array('cls' => 'badge-tolak', 'label' => 'Tidak Lolos')
);

$successMessage = isset($_GET['success']) ? 'Penilaian berhasil disimpan.' : '';

// Alias kompatibel untuk template lama agar tidak muncul undefined variable
$q = $searchTerm;
$skema = $selectedSkema;
$periode = $selectedPeriode;
$status = $selectedStatus;
$rows = $proposalRows;
$success = $successMessage;
$nama = $reviewerName;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Daftar Tugas Penilaian — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <?php include '_sidebar.php'; ?>
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb"><a href="index.php">Beranda</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Daftar Tugas Penilaian</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Reviewer</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>
      <main class="page-content">
        <?php if ($success): ?>
        <div style="background:#D1FAE5;border:1px solid #6EE7B7;border-radius:8px;padding:12px 16px;font-size:13px;font-weight:600;color:#065F46;margin-bottom:16px;display:flex;align-items:center;gap:8px">
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <?php echo $success; ?>
        </div>
        <?php endif; ?>
        <div class="page-header">
          <div class="page-title">📋 Daftar Tugas Penilaian</div>
          <div class="page-subtitle">Proposal yang perlu Anda tinjau dan nilai.</div>
        </div>
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">Proposal yang Perlu Dinilai</div>
            <form method="GET" style="display:contents">
              <?php if ($showAllAssignments): ?><input type="hidden" name="semua" value="1"><?php endif; ?>
              <div class="filter-bar">
                <div class="search-wrap">
                  <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input type="text" name="q" class="search-input" placeholder="Cari judul atau nama mahasiswa..." value="<?php echo htmlspecialchars($q); ?>">
                </div>
                <select name="skema" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Skema</option>
                  <?php 
                  $daftar_skema = array('PKM-RE','PKM-RSH','PKM-K','PKM-PM','PKM-KC','PKM-PI','PKM-VGK','PKM-KI','PKM-AI','PKM-GFT');
                  foreach ($daftar_skema as $s): 
                  ?>
                  <option value="<?php echo $s; ?>" <?php if ($skema == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="periode" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Periode</option>
                  <?php foreach ($periodeRows as $pRow): ?>
                  <option value="<?php echo (int)$pRow['id_periode']; ?>" <?php if ($periode == (int)$pRow['id_periode']) echo 'selected'; ?>><?php echo htmlspecialchars($pRow['nama_periode']); ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="status" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Status</option>
                  <option value="belum_dinilai" <?php if ($status == 'belum_dinilai') echo 'selected'; ?>>Belum Dinilai (T2 &amp; T3)</option>
                  <option value="direview_t2" <?php if ($status == 'direview_t2') echo 'selected'; ?>>Review T2</option>
                  <option value="revisi_t2" <?php if ($status == 'revisi_t2') echo 'selected'; ?>>Revisi T2</option>
                  <option value="review_t3" <?php if ($status == 'review_t3') echo 'selected'; ?>>Review T3</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </div>
            </form>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if (count($rows) > 0): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Mahasiswa / NIM</th><th>Judul Proposal</th><th class="col-skema" style="text-align:center">Skema</th><th class="col-date">Tanggal Ajuan</th><th class="col-status">Status</th><th class="col-aksi">Aksi</th></tr></thead>
              <tbody>
                <?php 
                $i = 0;
                foreach ($rows as $row): 
                    $i++;
                    
                    if (isset($STATUS[$row['status']]['cls'])) {
                        $badge_cls = $STATUS[$row['status']]['cls'];
                    } else {
                        $badge_cls = 'badge-draft';
                    }
                    
                    if (isset($STATUS[$row['status']]['label'])) {
                        $badge_label = $STATUS[$row['status']]['label'];
                    } else {
                        $badge_label = $row['status'];
                    }
                    
                    $judul = $row['judul'];
                    if (mb_strlen($judul) > 60) {
                        $judul = mb_substr($judul, 0, 60) . '...';
                    }
                ?>
                <tr>
                  <td class="col-no"><span class="row-num"><?php echo $i; ?></span></td>
                  <td style="font-size:12px"><?php echo htmlspecialchars($row['mhs_nama']); ?><br><span style="color:var(--text-400)"><?php echo htmlspecialchars($row['mhs_nim']); ?></span></td>
                  <td style="font-weight:600;font-size:13px"><?php echo htmlspecialchars($judul); ?></td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($row['skema']); ?></span></td>
                  <td class="col-date" style="font-size:12px;color:var(--text-400)"><?php 
                      if ($row['tanggal_pengajuan']) {
                          echo date('d M Y', strtotime($row['tanggal_pengajuan']));
                      } else {
                          echo '—';
                      }
                  ?></td>
                  <td><span class="badge <?php echo $badge_cls; ?>"><?php echo $badge_label; ?></span></td>
                  <td><a href="review-detail.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">Beri Nilai</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></div>
              <div class="empty-title">Tidak ada tugas penilaian</div>
              <div class="empty-text">Belum ada proposal yang perlu Anda nilai<?php 
                  if ($q != '' || $skema != '') {
                      echo ' sesuai filter';
                  }
              ?>.</div>
            </div>
            <?php endif; ?>
          </div>
          <div class="pagination"><div class="pagination-info"><?php echo count($rows); ?> proposal</div></div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <div class="toast-wrap" id="toastWrap"></div>
  <?php include '_shared_footer.php'; ?>
</body>
</html>
