<?php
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
$user    = $_SESSION['user'];
$dosenId = $user['id'];
$nama    = $user['nama'];

if (isset($_GET['q'])) {
    $q = trim($_GET['q']);
} else {
    $q = '';
}
if (isset($_GET['skema'])) {
    $skema = trim($_GET['skema']);
} else {
    $skema = '';
}
if (isset($_GET['periode'])) {
    $periode = (int)$_GET['periode'];
} else {
    $periode = 0;
}
if (isset($_GET['status'])) {
    $status = trim($_GET['status']);
} else {
    $status = '';
}

// Riwayat: proposal yang sudah selesai (lolos/tolak) dan ada review dari dosen ini
$sql = "SELECT p.id, p.judul, sk.nama_skema AS skema, sp.kode_status AS status,
               m.nama AS mhs_nama, m.nim AS mhs_nim,
               r.catatan, r.keputusan, r.skor, r.tanggal_review, r.tahap,
               pe.nama_periode
        FROM proposal p
        JOIN status_proposal sp ON sp.id=p.id_status
        JOIN skema_pkm sk ON sk.id=p.id_skema
        JOIN mahasiswa m ON m.nim=p.nim_pengusul
        LEFT JOIN periode pe ON pe.id_periode = p.id_periode
        INNER JOIN review_proposal r ON r.id_proposal=p.id AND r.nuptk_dosen='$dosenId' AND r.keputusan IS NOT NULL
        WHERE p.nuptk_reviewer='$dosenId'
          AND (sp.kode_status = 'lolos' OR sp.kode_status = 'tolak')";

if ($q != '') {
    $q_aman = mysqli_real_escape_string($conn, $q);
    $sql = $sql . " AND (p.judul LIKE '%$q_aman%' OR m.nama LIKE '%$q_aman%' OR m.nim LIKE '%$q_aman%')";
}
if ($skema != '') {
    $skema_aman = mysqli_real_escape_string($conn, $skema);
    $sql = $sql . " AND sk.nama_skema = '$skema_aman'";
}
if ($periode > 0) {
    $sql = $sql . " AND p.id_periode = '$periode'";
}
if ($status != '') {
    $status_aman = mysqli_real_escape_string($conn, $status);
    $sql = $sql . " AND sp.kode_status = '$status_aman'";
}
$sql = $sql . " ORDER BY r.tanggal_review DESC";

$q_periode = "SELECT id_periode, nama_periode, tahun FROM periode ORDER BY tahun DESC";
$h_periode = mysqli_query($conn, $q_periode);
$periodeRows = array();
if ($h_periode) {
    while ($row_periode = mysqli_fetch_assoc($h_periode)) {
        $periodeRows[] = $row_periode;
    }
}

$hasil = mysqli_query($conn, $sql);
$rows = array();
while ($baris = mysqli_fetch_assoc($hasil)) {
    $rows[] = $baris;
}

$STATUS = array(
    'lolos'  => array('cls'=>'badge-lolos','label'=>'Lolos Final 🏆'),
    'tolak'  => array('cls'=>'badge-tolak','label'=>'Tidak Lolos')
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Riwayat Penilaian — PKM Center UPNYK</title>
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
          <nav class="breadcrumb"><a href="index.php">Beranda</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Riwayat Penilaian</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Reviewer</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>
      <main class="page-content">
        <div class="page-header">
          <div class="page-title">🕐 Riwayat Penilaian</div>
          <div class="page-subtitle">Daftar proposal yang sudah Anda nilai beserta keputusan akhirnya.</div>
        </div>
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">Daftar Penilaian</div>
            <form method="GET" style="display:contents">
              <div class="filter-bar">
                <div class="search-wrap">
                  <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input type="text" name="q" class="search-input" placeholder="Cari judul atau nama mahasiswa..." value="<?php echo htmlspecialchars($q); ?>">
                </div>
                <select name="skema" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Skema</option>
                  <?php $daftar_skema = array('PKM-RE','PKM-RSH','PKM-K','PKM-PM','PKM-KC','PKM-PI','PKM-VGK','PKM-KI','PKM-AI','PKM-GFT'); foreach ($daftar_skema as $s): ?>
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
                  <option value="lolos" <?php if ($status == 'lolos') echo 'selected'; ?>>Lolos Final</option>
                  <option value="tolak" <?php if ($status == 'tolak') echo 'selected'; ?>>Tidak Lolos</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </div>
            </form>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if (count($rows) > 0): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Judul Proposal</th><th>Mahasiswa</th><th class="col-skema" style="text-align:center">Skema</th><th>Keputusan</th><th>Nilai</th><th class="col-date">Tanggal</th><th class="col-aksi">Aksi</th></tr></thead>
              <tbody>
                <?php 
                $i = 0;
                foreach ($rows as $row):
                  $i++;
                  if ($row['keputusan'] == 'lolos') {
                      $kpCls = '#10B981';
                  } else {
                      $kpCls = '#EF4444';
                  }
                  
                  if (isset($row['keputusan']) && $row['keputusan'] != '') {
                      $keputusan_label = strtoupper($row['keputusan']);
                  } else {
                      $keputusan_label = '—';
                  }
                  
                  $judul = $row['judul'];
                  if (mb_strlen($judul) > 55) {
                      $judul = mb_substr($judul, 0, 55) . '...';
                  }
                  
                  $catatan = '';
                  if (isset($row['catatan']) && $row['catatan'] != '') {
                      $catatan = $row['catatan'];
                      if (mb_strlen($catatan) > 70) {
                          $catatan = mb_substr($catatan, 0, 70) . '...';
                      }
                  }
                ?>
                <tr>
                  <td class="col-no"><span class="row-num"><?php echo $i; ?></span></td>
                  <td>
                    <div style="font-weight:600;font-size:13px"><?php echo htmlspecialchars($judul); ?></div>
                    <?php if ($catatan != ''): ?>
                    <div style="font-size:11px;color:var(--text-400);margin-top:2px;font-style:italic">"<?php echo htmlspecialchars($catatan); ?>"</div>
                    <?php endif; ?>
                    <div style="font-size:10.5px;color:var(--text-400);margin-top:2px">Tahap <?php echo htmlspecialchars($row['tahap']); ?></div>
                  </td>
                  <td style="font-size:12px"><?php echo htmlspecialchars($row['mhs_nama']); ?><br><span style="color:var(--text-400)"><?php echo htmlspecialchars($row['mhs_nim']); ?></span></td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($row['skema']); ?></span></td>
                  <td><span style="background:<?php echo $kpCls; ?>22;color:<?php echo $kpCls; ?>;font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px"><?php echo htmlspecialchars($keputusan_label); ?></span></td>
                  <td style="font-size:13px;font-weight:700;color:var(--navy)"><?php 
                      if ($row['skor']) { 
                          echo htmlspecialchars($row['skor']) . '/700'; 
                      } else { 
                          echo '—'; 
                      } 
                  ?></td>
                  <td class="col-date" style="font-size:12px;color:var(--text-400)"><?php 
                      if ($row['tanggal_review']) { 
                          echo date('d M Y', strtotime($row['tanggal_review'])); 
                      } else { 
                          echo '—'; 
                      } 
                  ?></td>
                  <td><a href="review-detail.php?id=<?php echo $row['id']; ?>&mode=history" class="btn btn-secondary btn-sm">Detail</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
              <div class="empty-title">Belum ada riwayat penilaian</div>
              <div class="empty-text">Penilaian yang sudah selesai akan tampil di sini.</div>
            </div>
            <?php endif; ?>
          </div>
          <div class="pagination"><div class="pagination-info"><?php echo count($rows); ?> riwayat</div></div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <div class="toast-wrap" id="toastWrap"></div>
  <?php include '_shared_footer.php'; ?>
</body>
</html>
