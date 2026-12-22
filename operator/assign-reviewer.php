<?php
// Memulai sesi untuk melacak status login user
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin', 'admin_pkm'));

// Mengecek apakah user sudah login dengan memeriksa keberadaan session 'user'
if (!isset($_SESSION['user'])) {
    // Jika belum login, arahkan kembali ke halaman login
    header('Location: ../login.php');
    exit;
}

// Mengecek apakah role user yang login adalah 'admin' (operator)
if ($_SESSION['user']['role'] != 'admin') {
    // Jika bukan admin, tendang kembali ke halaman login
    header('Location: ../login.php');
    exit;
}

// Mengimpor file konfigurasi database
require_once '../api/config.php';

// Mengambil nama admin dari session, jika tidak ada diset 'Admin PKM'
if (isset($_SESSION['user']['nama'])) { 
    $adminNama = $_SESSION['user']['nama']; 
} else { 
    $adminNama = 'Admin PKM'; 
}

// Mengambil ID admin dari session untuk pencatatan di database
if (isset($_SESSION['user']['id'])) { 
    $adminId = $_SESSION['user']['id']; 
} else { 
    $adminId = 1; 
}

// Menentukan halaman aktif untuk keperluan styling pada menu sidebar
$activePage = 'assign-reviewer';
$notice = isset($_GET['notice']) ? $_GET['notice'] : '';
$noticeType = '';
$noticeMessage = '';
if ($notice == 'assigned') {
  $noticeType = 'success';
  $noticeMessage = 'Reviewer berhasil ditugaskan.';
} elseif ($notice == 'invalid_input') {
  $noticeType = 'warning';
  $noticeMessage = 'Pilih proposal dan dosen reviewer terlebih dahulu.';
} elseif ($notice == 'invalid_status') {
  $noticeType = 'warning';
  $noticeMessage = 'Proposal belum lolos Tahap 1 atau sudah memiliki reviewer.';
} elseif ($notice == 'conflict_of_interest') {
  $noticeType = 'warning';
  $noticeMessage = 'Reviewer tidak boleh menjadi dosen pembimbing proposal tersebut.';
} elseif ($notice == 'invalid_reviewer') {
  $noticeType = 'warning';
  $noticeMessage = 'Akun yang dipilih bukan dosen reviewer yang valid.';
} elseif ($notice == 'status_missing' || $notice == 'database') {
  $noticeType = 'warning';
  $noticeMessage = 'Penugasan reviewer gagal disimpan. Silakan coba lagi.';
}

// ==============================================================
// BLOK PENANGANAN PROSES ASSIGN REVIEWER (KETIKA TOMBOL DITEKAN)
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'assign') {
    
    // Menerima ID proposal dari form (jika ada), dipastikan berupa angka (integer)
    if (isset($_POST['proposal_id'])) { 
        $proposalId = (int)$_POST['proposal_id']; 
    } else { 
        $proposalId = 0; 
    }
    
    // Menerima ID dosen dari form (jika ada), dipastikan berupa angka (integer)
    if (isset($_POST['dosen_id']) && ctype_digit((string)$_POST['dosen_id'])) { 
        $dosenId = (string)$_POST['dosen_id']; 
    } else { 
        $dosenId = ''; 
    }
    
    if ($proposalId <= 0 || $dosenId == '') {
      header('Location: assign-reviewer.php?notice=invalid_input');
      exit;
    }

    $dosenIdAman = mysqli_real_escape_string($conn, $dosenId);
    $q_chk = "SELECT sp.kode_status, p.nuptk_dosen_pembimbing, p.nuptk_reviewer FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.id='$proposalId' LIMIT 1";
    $h_chk = mysqli_query($conn, $q_chk);
    $r_chk = $h_chk ? mysqli_fetch_assoc($h_chk) : false;
    if (!$r_chk || $r_chk['kode_status'] != 'lolos_t1' || $r_chk['nuptk_reviewer'] !== null) {
      header('Location: assign-reviewer.php?notice=invalid_status');
      exit;
    }

    $q_reviewer = "SELECT peran FROM dosen WHERE nuptk='$dosenIdAman' LIMIT 1";
    $h_reviewer = mysqli_query($conn, $q_reviewer);
    $r_reviewer = $h_reviewer ? mysqli_fetch_assoc($h_reviewer) : false;
    if (!$r_reviewer || $r_reviewer['peran'] != 'reviewer') {
      header('Location: assign-reviewer.php?notice=invalid_reviewer');
      exit;
    }
    if ($r_chk['nuptk_dosen_pembimbing'] !== null && (string)$r_chk['nuptk_dosen_pembimbing'] === $dosenId) {
      header('Location: assign-reviewer.php?notice=conflict_of_interest');
      exit;
    }

    $q_s = "SELECT id FROM status_proposal WHERE kode_status='direview_t2' LIMIT 1";
    $h_s = mysqli_query($conn, $q_s);
    $r_s = $h_s ? mysqli_fetch_assoc($h_s) : false;
    if (!$r_s || !isset($r_s['id'])) {
      header('Location: assign-reviewer.php?notice=status_missing');
      exit;
    }

    $newSid = (int)$r_s['id'];
    mysqli_begin_transaction($conn);
    $berhasil = mysqli_query($conn, "UPDATE proposal SET nuptk_reviewer='$dosenIdAman', id_status='$newSid', id_admin_assign='$adminId' WHERE id='$proposalId' AND nuptk_reviewer IS NULL");
    if ($berhasil) {
      $berhasil = mysqli_query($conn, "INSERT INTO review_proposal (id_proposal, nuptk_dosen, id_admin, tahap) VALUES ('$proposalId', '$dosenIdAman', '$adminId', 2)");
    }

    if ($berhasil) {
      mysqli_commit($conn);
      header('Location: assign-reviewer.php?notice=assigned');
    } else {
      mysqli_rollback($conn);
      header('Location: assign-reviewer.php?notice=database');
    }
    exit;
}

// ==============================================================
// BLOK PENGAMBILAN DATA UNTUK DITAMPILKAN DI HALAMAN
// ==============================================================

// 1. Mengambil data proposal yang sudah lolos tahap 1 tapi BELUM memiliki reviewer (nuptk_reviewer IS NULL)
$q_unassigned = "SELECT p.id, p.judul, p.nama_kelompok, sk.nama_skema AS skema, m.nama AS mhs_nama, m.nim AS mhs_nim, p.tanggal_pengajuan 
                 FROM proposal p 
                 JOIN status_proposal sp ON sp.id=p.id_status 
                 JOIN skema_pkm sk ON sk.id=p.id_skema 
                 JOIN mahasiswa m ON m.nim=p.nim_pengusul 
                 WHERE sp.kode_status='lolos_t1' AND p.nuptk_reviewer IS NULL 
                 ORDER BY p.tanggal_pengajuan ASC";
$h_unassigned = mysqli_query($conn, $q_unassigned);

$unassigned = array(); // Menyiapkan array kosong untuk menampung proposal
// Jika query berhasil dijalankan
if ($h_unassigned) {
    // Ambil baris per baris data
    while ($b = mysqli_fetch_assoc($h_unassigned)) {
        $unassigned[] = $b; // Masukkan ke dalam array
    }
}

// 2. Mengambil data seluruh dosen lengkap dengan jumlah proposal aktif yang sedang mereka review
// (hanya menghitung proposal yang statusnya sedang direview tahap 2 atau 3 atau sedang revisi)
$q_dosen = "SELECT d.nuptk AS id, d.nama_lengkap, d.nuptk, pr.nama AS prodi, pr.fakultas, COUNT(p.id) AS jumlah_aktif 
            FROM dosen d
            LEFT JOIN prodi pr ON pr.id = d.id_prodi 
            LEFT JOIN proposal p ON p.nuptk_reviewer=d.nuptk AND p.id_status IN (SELECT id FROM status_proposal WHERE kode_status IN ('direview_t2','revisi_t2','review_t3')) 
            WHERE d.peran='reviewer'
            GROUP BY d.nuptk ORDER BY d.nama_lengkap";
$h_dosen = mysqli_query($conn, $q_dosen);

$dosenList = array(); // Menyiapkan array kosong untuk menampung data dosen
// Jika query berhasil
if ($h_dosen) {
    while ($b = mysqli_fetch_assoc($h_dosen)) {
        $dosenList[] = $b; // Masukkan data setiap dosen ke dalam array
    }
}

// Menetapkan batas maksimal proposal yang boleh di-review oleh satu dosen
$MAX = 15;

// 3. Menghitung total proposal yang SEDANG / SUDAH di-assign ke reviewer
$q_ta = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.nuptk_reviewer IS NOT NULL AND sp.kode_status IN ('direview_t2','revisi_t2','review_t3')";
$h_ta = mysqli_query($conn, $q_ta);
$r_ta = mysqli_fetch_assoc($h_ta);
if ($r_ta && isset($r_ta['cnt'])) { 
    $totalAssigned = (int)$r_ta['cnt']; 
} else { 
    $totalAssigned = 0; 
}

// 4. Menghitung total proposal yang BELUM di-assign (menghitung jumlah elemen array unassigned)
$totalUnassigned = count($unassigned);

// 5. Menghitung total KESELURUHAN proposal di sistem (yang tidak berstatus 'draft')
$q_tp = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status!='draft'";
$h_tp = mysqli_query($conn, $q_tp);
$r_tp = mysqli_fetch_assoc($h_tp);
if ($r_tp && isset($r_tp['cnt'])) { 
    $totalProposal = (int)$r_tp['cnt']; 
} else { 
    $totalProposal = 0; 
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Tugaskan Reviewer — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .reviewer-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px}
    .reviewer-card{border:1px solid var(--border);border-radius:var(--r-xl);padding:20px;background:var(--white);transition:all var(--ease)}
    .reviewer-card:hover{border-color:var(--navy);box-shadow:var(--sh-sm)}
    .rv-avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;margin-bottom:10px}
    .rv-name{font-weight:700;font-size:14px;color:var(--text-900)}
    .rv-prodi{font-size:12px;color:var(--text-400);margin-bottom:12px}
    .rv-bar{height:6px;background:var(--border);border-radius:3px;margin-bottom:12px;overflow:hidden}
    .rv-bar-fill{height:100%;border-radius:3px;transition:width .6s ease}
    .rv-bar-fill.safe{background:var(--navy)}.rv-bar-fill.warn{background:var(--gold)}.rv-bar-fill.full{background:var(--c-tolak)}
    .rv-cap-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
    .rv-cap-label{font-size:11.5px;color:var(--text-500)}.rv-cap-val{font-size:12px;font-weight:700}
    .sidebar-accordion-body{display:none;margin:4px 0}
    .sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}
    .sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}
    .sidebar-accordion-toggle{cursor:pointer;user-select:none}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Tugaskan Reviewer</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div>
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
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Tugaskan Reviewer 👨‍🏫</div>
            <div class="greeting-sub">Pilih dosen reviewer untuk proposal yang telah lolos Tahap 1. Setiap dosen dapat menerima paling banyak <strong><?php echo $MAX; ?> proposal</strong>.</div>
          </div>
        </div>

        <!-- Stat -->
        <div class="stat-grid animate-up" style="grid-template-columns:repeat(3,1fr)">
          <div class="stat-card"><div class="stat-icon ic-total"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $totalProposal; ?></div><div class="stat-label">Total Proposal</div></div><div class="stat-accent" style="background:var(--navy)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-review"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $totalAssigned; ?></div><div class="stat-label">Sudah Ditugaskan</div></div><div class="stat-accent" style="background:var(--c-review)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-draft"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $totalUnassigned; ?></div><div class="stat-label">Belum Ditugaskan</div></div><div class="stat-accent" style="background:var(--c-draft)"></div></div>
        </div>

        <!-- Reviewer Cards -->
        <div class="card animate-up">
          <div class="card-header"><div class="card-title">👤 Daftar Reviewer dan Beban Tugas</div><div style="font-size:12px;color:var(--text-400)">Maksimal <strong><?php echo $MAX; ?></strong> proposal per dosen</div></div>
          <div class="card-body">
            <div class="reviewer-grid">
              <?php foreach ($dosenList as $d):
                $load = (int)$d['jumlah_aktif'];
                $pct  = min(round($load/$MAX*100), 100);
                $cls  = $load >= $MAX ? 'full' : ($load >= 12 ? 'warn' : 'safe');
                $isFull = $load >= $MAX;
              ?>
              <div class="reviewer-card">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($d['nama_lengkap']); ?>&background=1B3A6B&color=fff&size=64" class="rv-avatar" alt="">
                <div class="rv-name"><?php echo htmlspecialchars($d['nama_lengkap']); ?></div>
                <div class="rv-prodi"><?php 
                if ($d['prodi'] != '') { 
                    echo htmlspecialchars($d['prodi']); 
                } else if ($d['fakultas'] != '') { 
                    echo htmlspecialchars($d['fakultas']); 
                } else { 
                    echo '—'; 
                } ?></div>
                <div class="rv-cap-row">
                  <span class="rv-cap-label">Proposal ditangani</span>
                  <span class="rv-cap-val" style="color:<?php if ($isFull) { echo 'var(--c-tolak)'; } else { if ($cls == 'warn') { echo 'var(--gold)'; } else { echo 'var(--navy)'; } } ?>"><?php echo $load; ?>/<?php echo $MAX; ?></span>
                </div>
                <div class="rv-bar"><div class="rv-bar-fill <?php echo $cls; ?>" style="width:<?php echo $pct; ?>%"></div></div>
                <?php 
                $isFull = false;
                if ($load >= $MAX) { $isFull = true; }
                if ($isFull): ?>
                <button class="btn btn-secondary btn-sm" style="width:100%;opacity:.5" disabled>Kapasitas Penuh</button>
                <?php elseif (empty($unassigned)): ?>
                <button class="btn btn-secondary btn-sm" style="width:100%;opacity:.5" disabled>Tidak ada proposal tersedia</button>
                <?php else: ?>
                <button class="btn btn-outline-navy btn-sm" style="width:100%" onclick="openAssign(<?php echo $d['id']; ?>,'<?php echo addslashes($d['nama_lengkap']); ?>')">
                  <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                  Tugaskan Proposal
                </button>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
              <?php if (empty($dosenList)): ?>
              <p style="font-size:13px;color:var(--text-400)">Belum ada dosen reviewer terdaftar.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Proposal Belum Di-assign -->
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">📋 Proposal yang Belum Memiliki Reviewer</div>
            <span class="sidebar-badge" style="position:static;background:var(--c-draft);color:#fff"><?php echo $totalUnassigned; ?></span>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($unassigned): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Ketua / Tim</th><th>Judul Proposal</th><th class="col-skema" style="text-align:center">Skema</th><th class="col-date">Tanggal</th><th class="col-aksi">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($unassigned as $i => $u): ?>
                <tr>
                  <td class="col-no"><span class="row-num"><?php echo $i+1; ?></span></td>
                  <td>
                    <div class="judul-wrap">
                      <span class="judul-text"><?php echo htmlspecialchars($u['mhs_nama']); ?></span>
                      <?php if ($u['nama_kelompok']): ?>
                      <span class="judul-sub" style="color:var(--navy);font-weight:600">Tim: <?php echo htmlspecialchars($u['nama_kelompok']); ?></span>
                      <?php else: ?>
                      <span class="judul-sub">NIM: <?php echo htmlspecialchars($u['mhs_nim']); ?></span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td><span style="font-size:13px;font-weight:600"><?php echo htmlspecialchars(mb_substr($u['judul'],0,55)).(mb_strlen($u['judul'])>55?'...':''); ?></span></td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($u['skema']); ?></span></td>
                  <td class="col-date" style="font-size:12px;color:var(--text-400)"><?php echo $u['tanggal_pengajuan'] ? date('d M Y', strtotime($u['tanggal_pengajuan'])) : '—'; ?></td>
                  <td class="col-aksi">
                    <button class="btn btn-primary btn-sm" onclick="openAssignProposal(<?php echo $u['id']; ?>,'<?php echo addslashes(mb_substr($u['judul'],0,40)); ?>')">
                      <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                      Tugaskan
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
              <div class="empty-title">Semua proposal sudah memiliki reviewer.</div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Assign -->
  <div class="modal-backdrop" id="modalAssign">
    <div class="modal" style="max-width:480px">
      <div class="modal-header">
        <div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg></div>
        <div><div class="modal-title">Tugaskan Reviewer</div><div class="modal-sub" id="assignSub">Pilih proposal dan dosen reviewer</div></div>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="assign">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Proposal <span class="required">*</span></label>
            <select class="form-control" name="proposal_id" id="assignProposalSel">
              <option value="">— Pilih Proposal —</option>
              <?php foreach ($unassigned as $u): ?>
              <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['mhs_nama']); ?> – <?php echo htmlspecialchars(mb_substr($u['judul'],0,50)); ?>…</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Reviewer <span class="required">*</span></label>
            <select class="form-control" name="dosen_id" id="assignDosenSel">
              <option value="">— Pilih dosen reviewer —</option>
              <?php foreach ($dosenList as $d):
                $isFull = (int)$d['jumlah_aktif'] >= $MAX;
              ?>
              <option value="<?php echo $d['id']; ?>" <?php echo $isFull?'disabled':''; ?>>
                <?php echo htmlspecialchars($d['nama_lengkap']); ?> (<?php echo $d['jumlah_aktif']; ?>/<?php echo $MAX; ?>)<?php echo $isFull?' — Penuh':''; ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalAssign')">Batal</button>
          <button type="submit" class="btn btn-primary">Tugaskan Reviewer</button>
        </div>
      </form>
    </div>
  </div>

  <?php include '_footer.php'; ?>
  <script>
    function openAssign(dosenId, dosenNama) {
      document.getElementById('assignDosenSel').value = dosenId;
      document.getElementById('assignSub').textContent = 'Dosen reviewer: ' + dosenNama;
      openModal('modalAssign');
    }
    function openAssignProposal(proposalId, judulProposal) {
      document.getElementById('assignProposalSel').value = proposalId;
      document.getElementById('assignSub').textContent = judulProposal + '…';
      openModal('modalAssign');
    }
  </script>
</body>
</html>
