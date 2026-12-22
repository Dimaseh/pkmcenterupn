<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin', 'admin_pkm'));
 $isAdminPkm = $_SESSION['user']['admin_role'] === 'admin_pkm';
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['user']['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../api/config.php';

if (isset($_SESSION['user']['nama'])) { $adminNama = $_SESSION['user']['nama']; } else { $adminNama = 'Admin PKM'; }
$activePage = 'data-usulan';
$notice = isset($_GET['notice']) ? $_GET['notice'] : '';
$noticeType = '';
$noticeMessage = '';
if ($notice == 'status_saved') {
  $noticeType = 'success';
  $noticeMessage = 'Status proposal berhasil diperbarui.';
} elseif ($notice == 'invalid_status') {
  $noticeType = 'warning';
  $noticeMessage = 'Status yang dipilih tidak valid.';
} elseif ($notice == 'database') {
  $noticeType = 'warning';
  $noticeMessage = 'Perubahan gagal disimpan. Silakan coba lagi.';
} elseif ($notice == 'delete_failed') {
  $noticeType = 'warning';
  $noticeMessage = 'Proposal gagal dihapus.';
}

// ── Handle POST: ubah status ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'ubah_status') {
        if (!$isAdminPkm) {
          http_response_code(403);
          exit('Akses tidak diizinkan.');
        }
        if (isset($_POST['proposal_id'])) { $pid = (int)$_POST['proposal_id']; } else { $pid = 0; }
        if (isset($_POST['new_status'])) { $status = trim($_POST['new_status']); } else { $status = ''; }
        
        $allowed = $isAdminPkm ? array('lolos_t1', 'tolak') : array('diajukan','lolos_t1','tolak','direview_t2','revisi_t2','review_t3','lolos');
        $is_allowed = false;
        foreach ($allowed as $a) {
            if ($a == $status) { $is_allowed = true; }
        }
        
        if ($pid <= 0 || !$is_allowed) {
          header('Location: data-usulan.php?notice=invalid_status');
          exit;
        }

        if ($isAdminPkm) {
          $q_current = "SELECT sp.kode_status FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.id='$pid' LIMIT 1";
          $h_current = mysqli_query($conn, $q_current);
          $current = $h_current ? mysqli_fetch_assoc($h_current) : false;
          if (!$current || $current['kode_status'] !== 'diajukan') {
            header('Location: data-usulan.php?notice=invalid_status');
            exit;
          }
        }

        $status_esc = mysqli_real_escape_string($conn, $status);
        $q_s = "SELECT id FROM status_proposal WHERE kode_status = '$status_esc' LIMIT 1";
        $h_s = mysqli_query($conn, $q_s);
        $r_s = $h_s ? mysqli_fetch_assoc($h_s) : false;

        if (!$r_s || !isset($r_s['id'])) {
          header('Location: data-usulan.php?notice=database');
          exit;
        }

        $sid = (int)$r_s['id'];
        $q_upd = "UPDATE proposal SET id_status = '$sid' WHERE id = '$pid'";
        if (!mysqli_query($conn, $q_upd)) {
          header('Location: data-usulan.php?notice=database');
          exit;
        }
        header('Location: data-usulan.php?notice=status_saved');
        exit;
    } elseif ($_POST['action'] == 'hapus_proposal') {
        if ($isAdminPkm) {
          http_response_code(403);
          exit('Akses tidak diizinkan.');
        }
        if (isset($_POST['proposal_id'])) { $pid = (int)$_POST['proposal_id']; } else { $pid = 0; }
        if ($pid <= 0 || !mysqli_query($conn, "DELETE FROM proposal WHERE id = '$pid'")) {
          header('Location: data-usulan.php?notice=delete_failed');
          exit;
        }
        header('Location: data-usulan.php');
        exit;
    }
}

// ── Query proposals ───────────────────────────────────────────────
if (isset($_GET['status'])) { $filterStatus = trim($_GET['status']); } else { $filterStatus = ''; }
if (isset($_GET['skema'])) { $filterSkema = trim($_GET['skema']); } else { $filterSkema = ''; }
if (isset($_GET['periode'])) { $filterPeriode = (int)$_GET['periode']; } else { $filterPeriode = 0; }
if (isset($_GET['q'])) { $searchQ = trim($_GET['q']); } else { $searchQ = ''; }

$where = "sp.kode_status != 'draft'";

if ($filterStatus == 'sedang_direview') {
  $where = $where . " AND sp.kode_status IN ('direview_t2', 'review_t3')";
} elseif ($filterStatus != '') {
    $st_esc = mysqli_real_escape_string($conn, $filterStatus);
    $where = $where . " AND sp.kode_status = '$st_esc'"; 
}
if ($filterSkema != '') { 
    $sk_esc = mysqli_real_escape_string($conn, $filterSkema);
    $where = $where . " AND sk.nama_skema = '$sk_esc'"; 
}
if ($filterPeriode > 0) {
  $where = $where . " AND p.id_periode = '$filterPeriode'";
}
if ($searchQ != '') {
    $q_esc = mysqli_real_escape_string($conn, $searchQ);
    $where = $where . " AND (p.judul LIKE '%$q_esc%' OR m.nama LIKE '%$q_esc%' OR m.nim LIKE '%$q_esc%')";
}

$sql = "SELECT p.id, p.judul, p.tanggal_pengajuan, p.nama_kelompok,
               sk.nama_skema AS skema, sp.kode_status AS status,
               pe.nama_periode,
               m.nama AS mhs_nama, m.nim AS mhs_nim,
               d.nama_lengkap AS reviewer_nama
        FROM proposal p
        JOIN status_proposal sp ON sp.id = p.id_status
        JOIN skema_pkm sk ON sk.id = p.id_skema
        LEFT JOIN periode pe ON pe.id_periode = p.id_periode
        JOIN mahasiswa m ON m.nim = p.nim_pengusul
        LEFT JOIN dosen d ON d.nuptk = p.nuptk_reviewer
        WHERE " . $where . "
        ORDER BY p.created_at DESC";

$h_prop = mysqli_query($conn, $sql);
$proposals = array();
if ($h_prop) {
    while ($b = mysqli_fetch_assoc($h_prop)) {
        $proposals[] = $b;
    }
}

$totalProposal = count($proposals);

$q_periode = "SELECT id_periode, nama_periode, tahun, status FROM periode ORDER BY tahun DESC";
$h_periode = mysqli_query($conn, $q_periode);
$periodeRows = array();
if ($h_periode) {
  while ($r = mysqli_fetch_assoc($h_periode)) {
    $periodeRows[] = $r;
  }
}

// Badge stats
$q_stats = "SELECT sp.kode_status AS s, COUNT(*) AS c FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status!='draft' GROUP BY sp.kode_status";
$h_stats = mysqli_query($conn, $q_stats);
$stats = array();
if ($h_stats) {
    while ($r = mysqli_fetch_assoc($h_stats)) {
        $stats[$r['s']] = (int)$r['c'];
    }
}

// Status label + badge class
$STATUS = array(
    'diajukan'    => array('cls'=>'badge-diajukan','label'=>'Diajukan'),
    'lolos_t1'    => array('cls'=>'badge-lolos',   'label'=>'Lolos T1 ✅'),
    'direview_t2' => array('cls'=>'badge-direview','label'=>'Review T2'),
    'revisi_t2'   => array('cls'=>'badge-revisi',  'label'=>'Revisi T2 🔄'),
    'review_t3'   => array('cls'=>'badge-direview','label'=>'Review T3 ⚖️'),
    'lolos'       => array('cls'=>'badge-lolos',   'label'=>'Lolos Final 🏆'),
    'tolak'       => array('cls'=>'badge-tolak',   'label'=>'Tidak Lolos')
);
function badgeCls($s, $map) {
    if (isset($map[$s]['cls'])) {
        return $map[$s]['cls'];
    } else {
        return 'badge-draft';
    }
}
function badgeLabel($s, $map) {
    if (isset($map[$s]['label'])) {
        return $map[$s]['label'];
    } else {
        return $s;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Data Usulan — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .filter-active-badge{display:none;align-items:center;gap:6px;font-size:12px;font-weight:600;color:var(--navy);background:var(--navy-bg);padding:5px 12px;border-radius:var(--r-full);border:1px solid rgba(27,58,107,.2)}
    .filter-active-badge.show{display:flex}
    .sidebar-accordion-body{display:none;margin:4px 0}
    .sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}
    .sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}
    .sidebar-accordion-toggle{cursor:pointer;user-select:none}
    .review-t1-table th,.review-t1-table td{padding-left:8px;padding-right:8px}
    .review-t1-table .col-no{width:36px}
    .review-t1-table .col-skema{width:78px}
    .review-t1-table .col-date{width:88px}
    .review-t1-table .col-status{width:108px}
    .review-t1-table .col-aksi{width:104px}
    .jadwal-edit-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px}
    @media(max-width:600px){.jadwal-edit-grid{grid-template-columns:1fr}}
  </style>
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
          <nav class="breadcrumb">
            <a href="index.php">PKM Center</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Data Usulan</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span>
              <span class="topbar-user-role">Operator</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <?php if ($noticeMessage != ''): ?>
        <div class="info-box <?php echo $noticeType == 'success' ? 'success' : 'warning'; ?>" style="margin-bottom:16px">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="<?php echo $noticeType == 'success' ? 'M5 13l4 4L19 7' : 'M12 9v2m0 4h.01M5.06 19h13.88c1.54 0 2.5-1.67 1.73-3L13.73 4a2 2 0 00-3.46 0L3.33 16c-.77 1.33.19 3 1.73 3z'; ?>"/></svg>
          <span><?php echo htmlspecialchars($noticeMessage); ?></span>
        </div>
        <?php endif; ?>
        <!-- Tabel Proposal -->
        <div class="card animate-up" id="daftar">
          <div class="card-header">
            <div>
              <div class="card-title">📄 Semua Proposal Masuk</div>
              <?php if ($filterStatus || $filterSkema || $filterPeriode > 0 || $searchQ): ?>
              <div class="filter-active-badge show">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M11 12h2m-2 4h2"/></svg>
                Filter aktif
                <a href="data-usulan.php" style="color:var(--navy);line-height:0">
                  <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </a>
              </div>
              <?php endif; ?>
            </div>
            <div class="filter-bar">
              <form method="GET" style="display:contents">
                <div class="search-wrap">
                  <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input type="text" name="q" class="search-input" placeholder="Cari judul, nama, NIM..." value="<?php echo htmlspecialchars($searchQ); ?>">
                </div>
                <select name="skema" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Skema</option>
                  <?php $skemas = array('PKM-RE','PKM-RSH','PKM-K','PKM-PM','PKM-KC','PKM-PI','PKM-VGK','PKM-KI','PKM-AI','PKM-GFT'); 
                  foreach ($skemas as $sk): ?>
                  <option <?php if ($filterSkema == $sk) { echo 'selected'; } ?>><?php echo $sk; ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="periode" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Periode</option>
                  <?php foreach ($periodeRows as $periode): ?>
                  <option value="<?php echo $periode['id_periode']; ?>" <?php if ($filterPeriode == $periode['id_periode']) { echo 'selected'; } ?>><?php echo htmlspecialchars($periode['nama_periode']); ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="status" class="filter-select" onchange="this.form.submit()">
                  <option value="">Semua Status</option>
                  <option value="sedang_direview" <?php if ($filterStatus == 'sedang_direview') { echo 'selected'; } ?>>Sedang Direview (T2 &amp; T3)</option>
                  <?php foreach ($STATUS as $key => $val): ?>
                  <option value="<?php echo $key; ?>" <?php if ($filterStatus == $key) { echo 'selected'; } ?>><?php echo $val['label']; ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </form>
            </div>
          </div>

          <div class="table-wrapper table-wrap-mobile">
            <?php if ($proposals): ?>
            <table class="data-table<?php echo $isAdminPkm ? ' review-t1-table' : ''; ?>" id="proposalTable">
              <thead>
                <tr>
                  <th class="col-no">No</th>
                  <th>Ketua / NIM</th>
                  <th>Judul Proposal</th>
                  <th class="col-skema" style="text-align:center">Skema</th>
                  <th>Periode</th>
                  <th class="col-date">Tanggal</th>
                  <th class="col-status">Status</th>
                  <th class="col-aksi">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($proposals as $i => $p): ?>
                <tr>
                  <td class="col-no"><span class="row-num"><?php echo $i+1; ?></span></td>
                  <td>
                    <div class="judul-wrap">
                      <span class="judul-text"><?php echo htmlspecialchars($p['mhs_nama']); ?></span>
                      <?php if ($p['nama_kelompok']): ?>
                      <span class="judul-sub" style="color:var(--navy);font-weight:600">Tim: <?php echo htmlspecialchars($p['nama_kelompok']); ?></span>
                      <?php else: ?>
                      <span class="judul-sub">NIM: <?php echo htmlspecialchars($p['mhs_nim']); ?></span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <div class="judul-wrap">
                      <span class="judul-text" title="<?php echo htmlspecialchars($p['judul']); ?>"><?php 
                      $j_pendek = mb_substr($p['judul'],0,55);
                      echo htmlspecialchars($j_pendek);
                      if (mb_strlen($p['judul'])>55) { echo '...'; } 
                      ?></span>
                      <span class="judul-sub">Reviewer: <?php if (isset($p['reviewer_nama']) && $p['reviewer_nama'] != '') { echo htmlspecialchars($p['reviewer_nama']); } else { echo '—'; } ?></span>
                    </div>
                  </td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($p['skema']); ?></span></td>
                  <td style="font-size:12px;color:var(--text-500)"><?php echo isset($p['nama_periode']) && $p['nama_periode'] != '' ? htmlspecialchars($p['nama_periode']) : '—'; ?></td>
                  <td class="col-date" style="font-size:12px;color:var(--text-400)"><?php echo $p['tanggal_pengajuan'] ? date('d M Y', strtotime($p['tanggal_pengajuan'])) : '—'; ?></td>
                  <td class="col-status"><span class="badge <?php echo badgeCls($p['status'],$STATUS); ?>"><?php echo badgeLabel($p['status'],$STATUS); ?></span></td>
                  <td class="col-aksi">
                    <div class="table-actions">
                      <a href="proposal-detail.php?id=<?php echo $p['id']; ?>" class="btn btn-secondary btn-sm">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <?php echo $isAdminPkm ? 'Review' : 'Detail'; ?>
                      </a>
                      <?php if (!$isAdminPkm): ?>
                      <button class="btn btn-outline-danger btn-sm" onclick="openHapus(<?php echo $p['id']; ?>,'<?php echo addslashes(mb_substr($p['judul'],0,35)); ?>')">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Hapus
                      </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div>
              <div class="empty-title">Tidak ada proposal ditemukan</div>
              <div class="empty-text">Ubah filter atau kata kunci pencarian.</div>
            </div>
            <?php endif; ?>
          </div>
          <div class="pagination">
            <div class="pagination-info">Menampilkan <?php echo count($proposals); ?> proposal</div>
          </div>
        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Hapus Proposal -->
  <div class="modal-backdrop" id="modalHapus">
    <div class="modal">
      <div class="modal-header">
        <div class="modal-icon" style="background:#fee2e2;color:#ef4444">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div>
          <div class="modal-title">Hapus Proposal</div>
          <div class="modal-sub">Data yang dihapus tidak dapat dikembalikan</div>
        </div>
      </div>
      <form method="POST" action="data-usulan.php">
        <input type="hidden" name="action" value="hapus_proposal">
        <input type="hidden" name="proposal_id" id="hapusProposalId">
        <div class="modal-body">
          <p style="margin:0;font-size:14px;color:var(--text-600)">Apakah Anda yakin ingin menghapus proposal <strong id="hapusModalSub"></strong>?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalHapus')">Batal</button>
          <button type="submit" class="btn" style="background:#ef4444;color:#fff;border-color:#ef4444">Ya, Hapus</button>
        </div>
      </form>
    </div>
  </div>

  <?php include '_footer.php'; ?>
  <script>
    function openHapus(id, judul) {
      document.getElementById('hapusProposalId').value = id;
      document.getElementById('hapusModalSub').textContent = judul + '…';
      openModal('modalHapus');
    }

  </script>
</body>
</html>
