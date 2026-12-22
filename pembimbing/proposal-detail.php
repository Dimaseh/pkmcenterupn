<?php
// pembimbing/proposal-detail.php
// File ini menangani detail proposal dan catatan bimbingan.
// UI dan alur kerja tetap sama, hanya penulisan prosedural yang dibuat lebih rapi dan mudah dipahami.

session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

$userData = $_SESSION['user'];
$user = $userData;
$nama = isset($userData['nama']) ? $userData['nama'] : 'Pembimbing';
$dosenId = isset($userData['identitas']) && $userData['identitas'] != '' ? $userData['identitas'] : (isset($userData['id']) ? $userData['id'] : '');
$peranDosen = isset($userData['peran_dosen']) ? $userData['peran_dosen'] : array();

if (!in_array('pembimbing', $peranDosen)) {
    header('Location: ../reviewer/index.php');
    exit;
}

$proposalId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($proposalId <= 0) {
    header('Location: index.php');
    exit;
}

require_once '../api/config.php';

$safeDosenId = mysqli_real_escape_string($conn, $dosenId);
$queryProposalDetail = "SELECT p.*, sk.nama_skema AS skema, sp.kode_status AS status, m.nama AS mhs_nama, m.nim AS mhs_nim
                       FROM proposal p
                       LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
                       LEFT JOIN status_proposal sp ON sp.id = p.id_status
                       LEFT JOIN mahasiswa m ON m.nim = p.nim_pengusul
                       WHERE p.id = '$proposalId' AND p.nuptk_dosen_pembimbing = '$safeDosenId'
                       LIMIT 1";

$hasilProposalDetail = mysqli_query($conn, $queryProposalDetail);
$proposal = $hasilProposalDetail ? mysqli_fetch_assoc($hasilProposalDetail) : false;
$pid = $proposalId;

if (!$proposal) {
    header('Location: index.php');
    exit;
}

$queryT1Assessment = "SELECT skor, catatan FROM penilaian_t1 WHERE id_proposal = '$proposalId' LIMIT 1";
$hasilT1Assessment = mysqli_query($conn, $queryT1Assessment);
$penilaianT1 = $hasilT1Assessment ? mysqli_fetch_assoc($hasilT1Assessment) : false;

$colors = array('#0556AF','#10B981','#F59E0B','#8B5CF6','#EF4444');

$queryTeamMembers = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
                    FROM detail_kelompok dk
                    LEFT JOIN prodi pr ON pr.id = dk.id_prodi
                    WHERE dk.id_proposal = '$proposalId'
                    ORDER BY dk.urutan, dk.id";
$hasilTeamMembers = mysqli_query($conn, $queryTeamMembers);
$anggota = array();

while ($memberRow = mysqli_fetch_assoc($hasilTeamMembers)) {
    $anggota[] = $memberRow;
}

$reviews = array();
$queryReviews = "SELECT r.*, d.nama_lengkap AS reviewer_nama
                FROM review_proposal r
                LEFT JOIN dosen d ON d.nuptk = r.nuptk_dosen
                WHERE r.id_proposal = '$proposalId'
                ORDER BY r.tanggal_review DESC, r.id DESC";
$hasilReviews = mysqli_query($conn, $queryReviews);

if ($hasilReviews) {
    while ($reviewRow = mysqli_fetch_assoc($hasilReviews)) {
        $reviews[] = $reviewRow;
    }
}

$catatanList = array();
$queryStatusColumn = mysqli_query($conn, "SHOW COLUMNS FROM catatan_bimbingan LIKE 'status'");
$hasStatusColumn = $queryStatusColumn && mysqli_num_rows($queryStatusColumn) > 0;

$queryNotes = $hasStatusColumn
    ? "SELECT cb.*, cb.status FROM catatan_bimbingan cb WHERE cb.id_proposal = '$proposalId' ORDER BY cb.tanggal_catatan DESC, cb.id DESC"
    : "SELECT cb.*, 'ditindaklanjuti' AS status FROM catatan_bimbingan cb WHERE cb.id_proposal = '$proposalId' ORDER BY cb.tanggal_catatan DESC, cb.id DESC";

$hasilNotes = mysqli_query($conn, $queryNotes);

if ($hasilNotes) {
    while ($noteRow = mysqli_fetch_assoc($hasilNotes)) {
        $noteStatus = isset($noteRow['status']) && in_array($noteRow['status'], array('ditindaklanjuti', 'selesai'), true) ? $noteRow['status'] : 'ditindaklanjuti';
        $noteRow['status'] = $noteStatus;
        $catatanList[] = $noteRow;
    }
}

$bimbinganSelesai = false;
if ($hasStatusColumn) {
    $queryMentoringCompleted = "SELECT id FROM catatan_bimbingan WHERE id_proposal = '$proposalId' AND status = 'selesai' LIMIT 1";
    $hasilMentoringCompleted = mysqli_query($conn, $queryMentoringCompleted);
    $bimbinganSelesai = $hasilMentoringCompleted && mysqli_num_rows($hasilMentoringCompleted) > 0;
}

$noteSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_catatan'])) {
    if ($bimbinganSelesai) {
        header('Location: proposal-detail.php?id=' . $proposalId . '&locked=1');
        exit;
    }

    $catatanPembimbing = trim((string) $_POST['catatan']);
    $statusCatatan = isset($_POST['status_catatan']) ? trim((string) $_POST['status_catatan']) : 'ditindaklanjuti';
    $statusCatatan = in_array($statusCatatan, array('ditindaklanjuti', 'selesai'), true) ? $statusCatatan : 'ditindaklanjuti';

    if ($catatanPembimbing !== '') {
        $safeCatatan = mysqli_real_escape_string($conn, $catatanPembimbing);
        $safeStatus = mysqli_real_escape_string($conn, $statusCatatan);
        $proposalMentoringNuptk = isset($proposal['nuptk_dosen_pembimbing']) ? trim((string) $proposal['nuptk_dosen_pembimbing']) : '';
        $finalMentoringNuptk = $proposalMentoringNuptk !== '' ? $proposalMentoringNuptk : $dosenId;

        if ($hasStatusColumn) {
            $queryInsertNote = "INSERT INTO catatan_bimbingan (id_proposal, nuptk_pembimbing, catatan, status, tanggal_catatan)
                               VALUES ('$proposalId', '$finalMentoringNuptk', '$safeCatatan', '$safeStatus', NOW())";
        } else {
            $queryInsertNote = "INSERT INTO catatan_bimbingan (id_proposal, nuptk_pembimbing, catatan, tanggal_catatan)
                               VALUES ('$proposalId', '$finalMentoringNuptk', '$safeCatatan', NOW())";
        }

        if (mysqli_query($conn, $queryInsertNote)) {
            $noteSuccess = 'Catatan bimbingan berhasil disimpan.';
            header('Location: proposal-detail.php?id=' . $proposalId . '&saved=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Detail Proposal Bimbingan</title>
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
    .detail-grid { display:grid; grid-template-columns:1fr; gap:10px; }
    .detail-grid > .card { margin:0; }
    .detail-grid > .card:first-child { min-width:0; }
    .meta-box { background:#f8fafc; border:1px solid var(--border); border-radius:10px; padding:16px; }
    .meta-label { font-size:11px; color:var(--text-500); text-transform:uppercase; letter-spacing:.06em; margin-bottom:6px; }
    .meta-value { font-size:15px; font-weight:700; color:var(--navy); }
    .notes-list { display:flex; flex-direction:column; gap:16px; }
    .note-item { border:1px solid var(--border); border-left:4px solid var(--navy); border-radius:12px; padding:14px 16px; background:#fff; }
    .note-head { display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom:8px; }
    .note-status { font-size:11px; font-weight:800; padding:5px 9px; border-radius:999px; background:rgba(11,78,148,.08); color:var(--navy); }
    .meta-strip { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
    .meta-chip { display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px; background:#f8fafc; border:1px solid var(--border); color:var(--text-600); font-size:11.5px; font-weight:700; }
    .proposal-focus-card { padding-bottom: 10px; }
    .document-cta { background: var(--page-bg); border: 1px dashed var(--border); border-radius: 18px; padding: 28px 24px; text-align: center; margin: 14px 18px 18px; }
    .document-cta .doc-icon { width: 52px; height: 52px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; color: var(--navy); background: rgba(5,86,175,.08); margin-bottom: 14px; }
    .document-title { font-size: 16px; font-weight: 800; color: var(--text-800); margin-bottom: 8px; }
    .document-hint { font-size: 13px; color: var(--text-500); max-width: 390px; margin: 0 auto 18px; line-height: 1.6; }
    .cta-button { padding: 12px 24px; font-size: 14px; font-weight: 700; }
    .member-contact{margin-top:8px}
    .wa-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,.10);color:#047857;border:1px solid rgba(16,185,129,.18);border-radius:999px;padding:5px 9px;font-size:11.5px;font-weight:700;text-decoration:none;transition:all .2s ease}
    .wa-badge:hover{background:rgba(16,185,129,.16)}
    .team-card-list { display:flex; flex-direction:column; gap:12px; }
    .team-row { display:flex; align-items:center; gap:12px; padding:10px 12px; border:1px solid var(--border); border-radius:12px; background:#fff; }
    .team-avatar { width:34px; height:34px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px; color:#fff; }
    .team-role-badge { margin-left:auto; font-size:10px; font-weight:700; padding:4px 10px; border-radius:999px; background:rgba(27,58,107,.08); color:var(--navy); text-transform:uppercase; }
    .team-role-badge.ketua { background:rgba(27,58,107,.12); color:var(--navy); }
    .team-role-badge.anggota { background:rgba(148, 163, 184, .12); color:var(--text-600); }
    .review-mini-list { display:flex; flex-direction:column; gap:10px; margin-top:8px; }
    .review-mini-item { border:1px solid var(--border); border-radius:12px; background:#f8fafc; padding:12px 14px; }
    .review-mini-head { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; }
    .review-mini-meta { font-size:11px; color:var(--text-500); }
    .review-mini-badge { display:inline-flex; align-items:center; padding:4px 8px; border-radius:999px; font-size:10px; font-weight:700; background:rgba(11,78,148,.08); color:var(--navy); }
    .t1-summary { margin-top:0; }
    .t1-score-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:14px; }
    .t1-score-box { padding:14px 16px; border:1px solid var(--border); border-radius:10px; background:var(--page-bg); }
    .t1-score-label { font-size:12px; color:var(--text-500); margin-bottom:5px; }
    .t1-score-value { font-size:22px; font-weight:800; color:var(--text-900); }
    .t1-note { padding:14px 16px; border-left:4px solid var(--navy); border-radius:8px; background:var(--navy-bg); color:var(--text-700); line-height:1.6; }
    @media (max-width:640px) { .t1-score-grid { grid-template-columns:1fr; gap:8px; } }
    @media (max-width: 900px) { .detail-grid { grid-template-columns:1fr; } }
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
          <?php if (in_array('reviewer', $peranDosen)): ?>
          <a href="../reviewer/index.php" class="sidebar-link"><span class="link-text">Modul Reviewer</span></a>
          <?php endif; ?>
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
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['nama']); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($user['nama']); ?></div>
              <div class="sidebar-user-role"><?php echo htmlspecialchars($dosenId); ?> · Pembimbing</div>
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
          <nav class="breadcrumb">
            <a href="index.php">Dashboard Pembimbing</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Detail Proposal</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($user['nama']); ?></span>
              <span class="topbar-user-role">Pembimbing</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['nama']); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <div class="page-header">
          <div class="page-title">Detail Proposal</div>
          <div class="page-subtitle">Pantau progress dan catatan bimbingan untuk proposal ini.</div>
        </div>

        <div class="detail-grid">
          <div class="card proposal-detail-card proposal-focus-card">
            <div class="card-header">
              <div>
                <div class="card-title"><?php echo htmlspecialchars($proposal['judul']); ?></div>
                <div class="meta-strip">
                  <span class="meta-chip">📋 <?php echo htmlspecialchars($proposal['skema'] ?: '—'); ?></span>
                  <span class="meta-chip">👤 <?php echo htmlspecialchars($proposal['mhs_nama'] ?: '—'); ?></span>
                  <span class="meta-chip">🧭 <?php echo htmlspecialchars($proposal['status'] ?: 'Review'); ?></span>
                </div>
              </div>
              <span class="badge badge-direview"><?php echo htmlspecialchars($proposal['status']); ?></span>
            </div>

            <?php
              $primaryLink = !empty($proposal['link_revisi']) ? $proposal['link_revisi'] : $proposal['link_gdrive'];
              $primaryLabel = 'Buka Proposal untuk Membimbing';
              $primaryHint = !empty($proposal['link_revisi'])
                ? 'Periksa dokumen revisi terbaru mahasiswa. Gunakan fitur komentar di Google Drive untuk memberi arahan langsung pada dokumen PDF.'
                : 'Proposal ini telah dinilai oleh reviewer. Gunakan fitur komentar di Google Drive untuk memberi arahan langsung pada dokumen PDF.';
            ?>

            <div class="document-cta">
              <div class="doc-icon">
                <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
              </div>
              <div class="document-title"><?php echo htmlspecialchars($primaryLabel); ?></div>
              <div class="document-hint"><?php echo htmlspecialchars($primaryHint); ?></div>
              <?php if ($primaryLink): ?>
                <a href="<?php echo htmlspecialchars($primaryLink); ?>" target="_blank" rel="noopener" class="btn btn-primary cta-button">
                  <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                  Buka Proposal
                </a>
              <?php else: ?>
                <span style="font-size:13px;color:var(--text-400)">Belum ada tautan proposal yang tersedia.</span>
              <?php endif; ?>
            </div>

            <div class="card-body" style="padding-top:0">
              <div class="detail-row"><div class="detail-label">Mahasiswa</div><div class="detail-value"><?php echo htmlspecialchars($proposal['mhs_nama']); ?> (<?php echo htmlspecialchars($proposal['mhs_nim']); ?>)</div></div>
              <div class="detail-row"><div class="detail-label">Dosen Pembimbing</div><div class="detail-value"><?php echo htmlspecialchars($proposal['nama_dosen_pembimbing'] ?: '—'); ?><?php if ($proposal['nuptk_dosen_pembimbing']): ?><br><span style="font-size:12px;color:var(--text-500)">NUPTK: <?php echo htmlspecialchars($proposal['nuptk_dosen_pembimbing']); ?></span><?php endif; ?></div></div>
              <div class="detail-row"><div class="detail-label">Abstrak</div><div class="detail-value"><?php echo nl2br(htmlspecialchars($proposal['abstrak'] ?: '—')); ?></div></div>
            </div>
          </div>

        <?php if ($penilaianT1): ?>
        <div class="card proposal-detail-card t1-summary">
          <div class="card-header"><div class="card-title">📊 Penilaian Administrasi Tahap 1</div></div>
          <div class="card-body">
            <div class="t1-score-grid">
              <div class="t1-score-box">
                <div class="t1-score-label">Skor Administrasi</div>
                <div class="t1-score-value"><?php echo (int)$penilaianT1['skor']; ?>%</div>
              </div>
              <div class="t1-score-box">
                <div class="t1-score-label">Hasil Tahap 1</div>
                <div class="t1-score-value" style="font-size:16px;color:#047857;">Lolos T1<?php echo (int)$penilaianT1['skor'] < 100 ? ' (dengan catatan)' : ''; ?></div>
              </div>
            </div>
            <div class="t1-note">
              <strong>Catatan Admin:</strong>
              <?php if (!empty($penilaianT1['catatan'])): ?>
                <?php echo nl2br(htmlspecialchars($penilaianT1['catatan'])); ?>
              <?php else: ?>
                Tidak ada catatan tambahan dari admin.
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">Riwayat Review Reviewer</div>
          </div>
          <div class="card-body">
            <?php if ($reviews): ?>
              <div class="review-mini-list">
                <?php foreach ($reviews as $review): ?>
                <div class="review-mini-item">
                  <div class="review-mini-head">
                    <strong style="font-size:13px; color:var(--text-700);">Tahap <?php echo (int)$review['tahap']; ?> · <?php echo htmlspecialchars($review['reviewer_nama'] ?: 'Reviewer'); ?></strong>
                    <span class="review-mini-badge"><?php echo htmlspecialchars(strtoupper($review['keputusan'] ?: 'Belum ada')); ?></span>
                  </div>
                  <div class="review-mini-meta"><?php echo !empty($review['tanggal_review']) ? date('d M Y, H:i', strtotime($review['tanggal_review'])) : 'Tanggal review tidak tersedia'; ?></div>
                  <?php if (!empty($review['catatan'])): ?>
                    <div style="margin-top:8px; font-size:13px; color:var(--text-600); line-height:1.6;"><?php echo nl2br(htmlspecialchars($review['catatan'])); ?></div>
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p style="font-size:13px;color:var(--text-500);margin:0;">Belum ada riwayat review.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">Catatan Bimbingan</div>
          </div>
          <div class="card-body">
            <?php if (isset($_GET['saved']) && $_GET['saved'] == '1'): ?>
            <div class="alert alert-success">Catatan bimbingan berhasil disimpan.</div>
            <?php endif; ?>

            <?php if ($bimbinganSelesai): ?>
            <div style="padding:14px 16px;border:1px solid rgba(27,58,107,.14);border-left:4px solid var(--navy);border-radius:8px;background:var(--navy-bg);color:var(--text-700);line-height:1.6;">
              <strong>Bimbingan selesai dan arahan revisi telah disetujui.</strong> Form catatan tidak dapat diubah. Mahasiswa dapat mengunggah revisi proposal.
            </div>
            <?php else: ?>
            <form method="POST" action="proposal-detail.php?id=<?php echo (int)$pid; ?>">
              <small style="display:block;margin-bottom:10px;color:var(--text-500);line-height:1.6;">
                <strong>Ditindaklanjuti:</strong> proses bimbingan masih berjalan. <strong>Selesai:</strong> arahan revisi telah disetujui pembimbing sehingga mahasiswa dapat mengunggah revisi. Persetujuan ini bukan keputusan kelulusan seleksi PKM.
              </small>
              <div class="form-group">
                <label class="form-label">Status Catatan</label>
                <select name="status_catatan" class="form-control">
                  <option value="ditindaklanjuti">Ditindaklanjuti</option>
                  <option value="selesai">Selesai</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Catatan Bimbingan</label>
                <textarea name="catatan" class="form-control" rows="5" placeholder="Tulis arahan, revisi, atau catatan untuk mahasiswa..." required></textarea>
              </div>
              <div class="form-actions">
                <button type="submit" name="simpan_catatan" value="1" class="btn btn-primary">Simpan Catatan</button>
              </div>
            </form>
            <?php endif; ?>
          </div>
        </div>

        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">Riwayat Catatan</div>
          </div>
          <div class="card-body">
            <?php if ($catatanList): ?>
            <div class="notes-list">
              <?php foreach ($catatanList as $note): ?>
              <?php $noteStatus = isset($note['status']) && in_array($note['status'], array('ditindaklanjuti','selesai'), true) ? $note['status'] : 'ditindaklanjuti'; ?>
              <div class="note-item">
                <div class="note-head">
                  <strong><?php echo htmlspecialchars(date('d M Y', strtotime($note['tanggal_catatan']))); ?></strong>
                  <span class="note-status note-status-<?php echo htmlspecialchars($noteStatus); ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $noteStatus))); ?></span>
                </div>
                <div><?php echo nl2br(htmlspecialchars($note['catatan'])); ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p>Belum ada catatan bimbingan untuk proposal ini.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="card proposal-detail-card">
          <div class="card-header">
            <div class="card-title">👥 Tim Pengusul</div>
          </div>
          <div class="card-body team-card-list">
            <?php foreach ($anggota as $i => $m): ?>
              <?php
                $nama_lengkap = isset($m['nama_lengkap']) && $m['nama_lengkap'] != '' ? $m['nama_lengkap'] : '—';
                $nim = isset($m['nim']) && $m['nim'] !== null && $m['nim'] !== '' ? $m['nim'] : '—';
                $prodi = isset($m['prodi']) && $m['prodi'] !== null && $m['prodi'] !== '' ? $m['prodi'] : '—';
                $role = isset($m['peran']) ? strtolower((string)$m['peran']) : '';
                $parts = preg_split('/\s+/', trim((string)$nama_lengkap));
                $initials = '';
                foreach ($parts as $part) {
                    if ($part !== '') {
                        $initials .= strtoupper(substr($part, 0, 1));
                    }
                }
                $init = strtoupper(substr($initials, 0, 2));
                $color = $colors[$i % count($colors)];
                $waRaw = isset($m['kontak']) ? trim((string)$m['kontak']) : '';
                $waDigits = preg_replace('/\D+/', '', $waRaw);
                if ($waDigits !== '') {
                    if (strpos($waDigits, '62') === 0) {
                        $waNumber = $waDigits;
                    } elseif (strpos($waDigits, '0') === 0) {
                        $waNumber = '62' . substr($waDigits, 1);
                    } else {
                        $waNumber = $waDigits;
                    }
                    $waLink = 'https://wa.me/' . $waNumber;
                } else {
                    $waLink = '';
                }
              ?>
              <div class="team-row">
                <div class="team-avatar" style="background:<?php echo $color; ?>"><?php echo htmlspecialchars($init); ?></div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:15px;font-weight:700;color:var(--text-800);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <?php echo htmlspecialchars($nama_lengkap); ?>
                    <?php if ($role === 'ketua'): ?>
                      <span style="background:#E0F2FE;color:#1D4ED8;font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px;">KETUA</span>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:12px;color:var(--text-500);margin-top:2px"><?php echo htmlspecialchars($nim); ?> · <?php echo htmlspecialchars($prodi); ?></div>
                  <?php if ($role === 'ketua' && $waLink !== ''): ?>
                  <div class="member-contact">
                    <a href="<?php echo htmlspecialchars($waLink); ?>" target="_blank" rel="noopener" class="wa-badge">
                      <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 12.24c0 4.38-3.57 7.94-7.98 7.94-1.41 0-2.76-.36-3.93-1l-4.31 1.26 1.38-4.11A7.8 7.8 0 013.75 12.24c0-4.41 3.56-7.98 7.98-7.98s7.52 3.57 7.52 7.98zm-8.34 3.53c2.54 0 3.96-1.24 4.09-1.33-.05-.01-1.57-.76-1.57-2.41 0-1.34 1.1-2.07 1.17-2.12-.64-1.47-1.63-1.72-1.7-1.75-.72-.49-1.72-.58-2.52-.23-1.08.48-1.7 1.59-1.7 3.28 0 1.68.9 2.53 1.65 2.97-.13.15-1.82 1.08-3.32 1.06-.03.08-.05.16-.05.24 0 1.28 1.2 2.02 1.27 2.06.48.23 1.04.37 1.7.37z"/></svg>
                      <?php echo htmlspecialchars($waRaw); ?>
                    </a>
                  </div>
                  <?php endif; ?>
                </div>
                <span class="team-role-badge <?php echo htmlspecialchars($role === 'ketua' ? 'ketua' : 'anggota'); ?>"><?php echo htmlspecialchars(strtoupper($role ?: 'anggota')); ?></span>
              </div>
            <?php endforeach; ?>
            <?php if (empty($anggota)): ?>
              <p style="font-size:13px;color:var(--text-500);margin:0;">Belum ada data anggota proposal.</p>
            <?php endif; ?>
          </div>
        </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>

