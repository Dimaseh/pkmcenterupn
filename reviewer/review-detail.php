<?php
// reviewer/review-detail.php
// Halaman ini menampilkan proposal dan formulir penilaian reviewer.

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

$reviewerData = $_SESSION['user'];
$user = $reviewerData;
$reviewerId = $reviewerData['id'];
$dosenId = $reviewerId;
$reviewerName = $reviewerData['nama'];
$nama = $reviewerName;

$proposalId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($proposalId == 0) {
    header('Location: penugasan.php');
    exit;
}

syncProposalStatusesBySchedule($conn, $proposalId);

// Langkah 1: proses submit review dari form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'submit_review') {
    $catatanReviewer = isset($_POST['catatan']) ? trim($_POST['catatan']) : '';
    $keputusanReviewer = isset($_POST['keputusan']) ? trim($_POST['keputusan']) : '';
    $skorReview = isset($_POST['skor']) && $_POST['skor'] != '' ? (int) $_POST['skor'] : 'NULL';
    $criteriaValue = isset($_POST['kriteria_nilai']) && trim($_POST['kriteria_nilai']) != '' ? "'" . mysqli_real_escape_string($conn, trim($_POST['kriteria_nilai'])) . "'" : 'NULL';

    $queryProposalStatus = "SELECT p.id, sp.kode_status AS status
                            FROM proposal p
                            JOIN status_proposal sp ON sp.id = p.id_status
                            WHERE p.id = '$proposalId' AND p.nuptk_reviewer = '$reviewerId'
                            LIMIT 1";
    $hasilProposalStatus = mysqli_query($conn, $queryProposalStatus);
    $currentProposal = mysqli_fetch_assoc($hasilProposalStatus);

    if (!$currentProposal) {
        header("Location: review-detail.php?id=$proposalId&err=status");
        exit;
    }

    if ($currentProposal['status'] != 'direview_t2' && $currentProposal['status'] != 'review_t3') {
        header("Location: review-detail.php?id=$proposalId&err=status");
        exit;
    }

    if ($currentProposal['status'] == 'review_t3') {
        $currentReviewStage = 3;
        $allowedDecisions = array('lolos', 'tolak');
    } else {
        $currentReviewStage = 2;
        $allowedDecisions = array('lolos', 'revisi');
    }

    if (!in_array($keputusanReviewer, $allowedDecisions)) {
        header("Location: review-detail.php?id=$proposalId&err=invalid");
        exit;
    }

    if ($currentReviewStage == 2 && $keputusanReviewer == 'lolos') {
        $nextStatus = 'review_t3';
    } else if ($currentReviewStage == 2 && $keputusanReviewer == 'revisi') {
        $nextStatus = 'revisi_t2';
    } else if ($currentReviewStage == 3 && $keputusanReviewer == 'lolos') {
        $nextStatus = 'lolos';
    } else if ($currentReviewStage == 3 && $keputusanReviewer == 'tolak') {
        $nextStatus = 'tolak';
    } else {
        $nextStatus = 'revisi_t2';
    }

    $queryStatusId = "SELECT id FROM status_proposal WHERE kode_status = '$nextStatus' LIMIT 1";
    $hasilStatusId = mysqli_query($conn, $queryStatusId);
    $statusData = mysqli_fetch_assoc($hasilStatusId);
    $targetStatusId = $statusData ? (int) $statusData['id'] : 0;

    $queryExistingReview = "SELECT id FROM review_proposal
                            WHERE id_proposal = '$proposalId' AND nuptk_dosen = '$reviewerId' AND tahap = '$currentReviewStage'
                            ORDER BY id DESC LIMIT 1";
    $hasilExistingReview = mysqli_query($conn, $queryExistingReview);
    $existingReview = mysqli_fetch_assoc($hasilExistingReview);
    $existingReviewId = $existingReview ? (int) $existingReview['id'] : 0;

    $safeCatatan = mysqli_real_escape_string($conn, $catatanReviewer);
    $safeKeputusan = mysqli_real_escape_string($conn, $keputusanReviewer);

    mysqli_begin_transaction($conn);
    $reviewSuccess = true;

    if ($existingReviewId != 0) {
        $queryUpdateReview = "UPDATE review_proposal
                              SET catatan = '$safeCatatan', keputusan = '$safeKeputusan', skor = $skorReview, kriteria_nilai = $criteriaValue, tanggal_review = NOW()
                              WHERE id = '$existingReviewId'";
        if (!mysqli_query($conn, $queryUpdateReview)) {
            $reviewSuccess = false;
        }
    } else {
        $queryInsertReview = "INSERT INTO review_proposal (id_proposal, nuptk_dosen, tahap, catatan, keputusan, skor, kriteria_nilai, tanggal_review)
                             VALUES ('$proposalId', '$reviewerId', '$currentReviewStage', '$safeCatatan', '$safeKeputusan', $skorReview, $criteriaValue, NOW())";
        if (!mysqli_query($conn, $queryInsertReview)) {
            $reviewSuccess = false;
        }
    }

    if ($currentReviewStage == 2 && $keputusanReviewer == 'lolos') {
        $queryInsertNextStage = "INSERT INTO review_proposal (id_proposal, nuptk_dosen, tahap) VALUES ('$proposalId', '$reviewerId', 3)";
        if (!mysqli_query($conn, $queryInsertNextStage)) {
            $reviewSuccess = false;
        }
    }

    if ($targetStatusId != 0) {
        $queryUpdateProposal = "UPDATE proposal SET id_status = '$targetStatusId' WHERE id = '$proposalId'";
        if (!mysqli_query($conn, $queryUpdateProposal)) {
            $reviewSuccess = false;
        }
    }

    if ($reviewSuccess) {
        mysqli_commit($conn);
        header("Location: penugasan.php?success=1");
        exit;
    }

    mysqli_rollback($conn);
    header("Location: review-detail.php?id=$proposalId&err=db");
    exit;
}

// Langkah 2: ambil detail proposal yang akan dinilai
$queryProposalDetail = "SELECT p.*, sk.nama_skema AS skema, sp.kode_status AS status,
                               m.nama AS mhs_nama, m.nim AS mhs_nim, m.email AS mhs_email
                        FROM proposal p
                        JOIN status_proposal sp ON sp.id = p.id_status
                        JOIN skema_pkm sk ON sk.id = p.id_skema
                        JOIN mahasiswa m ON m.nim = p.nim_pengusul
                        WHERE p.id = '$proposalId' AND p.nuptk_reviewer = '$reviewerId'
                        LIMIT 1";

$hasilProposalDetail = mysqli_query($conn, $queryProposalDetail);
$proposalData = mysqli_fetch_assoc($hasilProposalDetail);

if (!$proposalData) {
    header('Location: penugasan.php');
    exit;
}

$queryProposalMembers = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
                         FROM detail_kelompok dk
                         LEFT JOIN prodi pr ON pr.id = dk.id_prodi
                         WHERE dk.id_proposal = '$proposalId'
                         ORDER BY dk.urutan, dk.id";
$hasilProposalMembers = mysqli_query($conn, $queryProposalMembers);
$teamMembers = array();

while ($memberRow = mysqli_fetch_assoc($hasilProposalMembers)) {
    $teamMembers[] = $memberRow;
}

// Alias kompatibel untuk template lama yang masih memakai nama variabel lama
$members = $teamMembers;

if ($proposalData['status'] == 'review_t3') {
    $activeReviewStage = 3;
} else {
    $activeReviewStage = 2;
}

$queryCurrentReview = "SELECT * FROM review_proposal
                       WHERE id_proposal = '$proposalId' AND nuptk_dosen = '$reviewerId' AND tahap = '$activeReviewStage'
                       ORDER BY id DESC LIMIT 1";
$hasilCurrentReview = mysqli_query($conn, $queryCurrentReview);
$existingReviewData = mysqli_fetch_assoc($hasilCurrentReview);

if (!$existingReviewData) {
    $existingReviewData = array();
}

$myReview = $existingReviewData;

if ($proposalData['status'] == 'direview_t2' || $proposalData['status'] == 'review_t3') {
    $canReview = true;
} else {
    $canReview = false;
}

$sudahReview = isset($existingReviewData['keputusan']) && $existingReviewData['keputusan'] != '' ? true : false;
$readOnly = (isset($_GET['mode']) && $_GET['mode'] === 'history');

$errorMessage = '';
if (isset($_GET['err'])) {
    if ($_GET['err'] == 'invalid') {
        $errorMessage = 'Pilihan keputusan tidak dikenali. Silakan pilih kembali.';
    } else if ($_GET['err'] == 'status') {
        $errorMessage = 'Proposal belum dapat dinilai pada tahap ini.';
    } else if ($_GET['err'] == 'db') {
        $errorMessage = 'Penilaian gagal disimpan. Silakan coba lagi.';
    }
}

// Alias agar template lama tetap kompatibel dengan variabel hasil refactor
$p = $proposalData;
$nama = $reviewerName;
$tahap = $activeReviewStage;
$errMsg = $errorMessage;

$colors = array('#0556AF','#10B981','#F59E0B','#8B5CF6','#EF4444');
$STATUS_LABEL = array(
    'direview_t2' => 'Review Tahap 2',
    'revisi_t2' => 'Revisi T2',
    'review_t3' => 'Penjurian Final (Tahap 3)',
    'lolos' => 'Lolos Final 🏆',
    'tolak' => 'Tidak Lolos'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Review Proposal — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .review-layout{display:grid;grid-template-columns:1fr;gap:20px;align-items:start}
    .form-review-sticky{position:sticky;top:80px}
    .meta-strip{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}
    .meta-chip{font-size:11.5px;font-weight:600;padding:4px 12px;border-radius:var(--r-full);background:var(--navy-bg);color:var(--navy);border:1px solid rgba(27,58,107,.15)}
    .tim-list{display:flex;flex-direction:column;gap:6px}
    .tim-row{display:flex;align-items:center;gap:10px;font-size:13px;padding:7px 10px;background:var(--white);border-radius:var(--r-md);border:1px solid var(--border)}
    .tim-avatar{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:white}
    .tim-role-badge{margin-left:auto;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:var(--r-full)}
    .tim-role-badge.ketua{background:var(--navy-bg);color:var(--navy)}
    .tim-role-badge.anggota{background:var(--page-bg);color:var(--text-500)}
    .member-contact{margin-top:8px}
    .wa-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,.10);color:#047857;border:1px solid rgba(16,185,129,.18);border-radius:999px;padding:5px 9px;font-size:11.5px;font-weight:700;text-decoration:none;transition:all .2s ease}
    .wa-badge:hover{background:rgba(16,185,129,.16)}
    .keputusan-grid{display:grid;gap:8px}
    .keputusan-option input[type="radio"]{display:none}
    .keputusan-btn{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:10px 8px;border-radius:var(--r-lg);border:2px solid var(--border);font-size:12px;font-weight:700;color:var(--text-500);transition:all var(--ease);cursor:pointer;user-select:none}
    .keputusan-option.opt-lolos input:checked+.keputusan-btn{border-color:var(--c-lolos);color:var(--c-lolos);background:#f0fdf4}
    .keputusan-option.opt-revisi input:checked+.keputusan-btn{border-color:var(--gold);color:#92400e;background:#fffbeb}
    .keputusan-option.opt-tolak input:checked+.keputusan-btn{border-color:var(--c-tolak);color:var(--c-tolak);background:#fff1f2}
    .reviewed-banner{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:var(--r-lg);margin-bottom:16px}
    .reviewed-banner svg{flex-shrink:0;color:var(--c-lolos);margin-top:1px}
    .rb-title{font-size:13px;font-weight:700;color:#15803d}
    .rb-sub{font-size:12px;color:#166534;margin-top:2px}
    /* Rubrik T3 */
    .rubrik-table{width:100%;border-collapse:collapse;font-size:13px}
    .rubrik-table th{padding:10px 12px;font-weight:600;color:var(--text-600);background:var(--page-bg);border-bottom:1px solid var(--border)}
    .rubrik-table td{padding:8px 12px;border-bottom:1px solid var(--border);vertical-align:middle}
    .rubrik-table tfoot th{padding:12px;font-weight:700;border-top:2px solid var(--navy)}
    .skor-input{width:64px;text-align:center;font-weight:700;font-size:13px;padding:4px 6px;border:1.5px solid var(--border);border-radius:var(--r-md);color:var(--navy)}
    .skor-input:focus{outline:none;border-color:var(--navy)}
    .nilai-cell{font-weight:700;color:var(--navy);text-align:right}
    .skor-big-display{text-align:center;padding:14px;background:var(--navy);color:white;border-radius:var(--r-lg)}
    .skor-total-num{font-size:36px;font-weight:800;line-height:1}
    .score-warning{display:none;align-items:center;gap:8px;padding:10px 12px;border-radius:var(--r-md);font-size:12px;font-weight:700}
    .score-warning.show{display:flex}
    .score-warning.red{border:1px solid #fecaca;background:#fef2f2;color:#b91c1c}
    .score-warning.yellow{border:1px solid #fef3c7;background:#fffbeb;color:#a16207}
    .score-warning.green{border:1px solid #bbf7d0;background:#f0fdf4;color:#166534}
    .score-warning.red svg,.score-warning.yellow svg,.score-warning.green svg{flex-shrink:0}
    /* Panduan T2 */
    .stage2-wrapper {
      display: grid;
      gap: 12px;
    }
    .stage2-card {
      background: #fff;
      border: 1px solid rgba(27,58,107,.1);
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(15,23,42,.03);
    }
    .stage2-card summary {
      list-style: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 12px 14px;
      background: linear-gradient(180deg, rgba(27,58,107,.04), rgba(27,58,107,.01));
      color: var(--navy);
      font-size: 13px;
      font-weight: 700;
    }
    .stage2-card summary::-webkit-details-marker { display: none; }
    .stage2-card summary .arr { font-size: 10px; color: var(--text-400); }
    .stage2-card[open] summary .arr { color: var(--navy); }
    .stage2-card .detail-body {
      padding: 12px 14px 14px;
      font-size: 12.5px;
      color: var(--text-600);
      line-height: 1.65;
      background: #fff;
    }
    .stage2-card .detail-body ul {
      margin: 0;
      padding-left: 18px;
    }
    .stage2-card .detail-body li + li { margin-top: 6px; }
    .stage2-note {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 8px;
      font-size: 11.5px;
      font-weight: 700;
      color: var(--navy);
    }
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
            <a href="index.php">Dashboard</a><span class="breadcrumb-sep">›</span>
            <a href="penugasan.php">Penugasan</a><span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current"><?php 
                $judul_pendek = isset($p['judul']) ? $p['judul'] : '';
                if (mb_strlen($judul_pendek) > 35) {
                    $judul_pendek = mb_substr($judul_pendek, 0, 35) . '...';
                }
                echo htmlspecialchars($judul_pendek); 
            ?></span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Reviewer</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>
      <main class="page-content">
        <div style="margin-bottom:16px" class="animate-up">
          <a href="penugasan.php" class="btn btn-secondary btn-sm">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Penugasan
          </a>
        </div>

        <?php if ($errMsg != ''): ?>
        <div class="info-box warning" style="margin-bottom:16px">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <span><?php echo htmlspecialchars($errMsg); ?></span>
        </div>
        <?php endif; ?>

        <div class="review-layout animate-up" id="reviewLayout">

          <!-- ── LEFT: Info Proposal ─────────────────── -->
          <div>
            <div class="card proposal-detail-card">
              <div class="card-header">
                <div>
                  <div class="card-title" id="proposalTitle"><?php echo htmlspecialchars($p['judul']); ?></div>
                  <div class="meta-strip" style="margin-top:10px">
                    <span class="meta-chip">📋 <?php echo htmlspecialchars($p['skema']); ?></span>
                    <span class="meta-chip">👤 <?php echo htmlspecialchars($p['mhs_nama']); ?></span>
                    <?php if ($p['nama_kelompok'] != ''): ?><span class="meta-chip">👥 Tim <?php echo htmlspecialchars($p['nama_kelompok']); ?></span><?php endif; ?>
                    <span class="meta-chip" style="background:<?php echo $tahap===3?'rgba(16,185,129,.12)':'rgba(245,158,11,.12)'; ?>;color:<?php echo $tahap===3?'#065F46':'#92400e'; ?>">
                      <?php echo $tahap===3 ? '⚖️ Tahap 3 — Penjurian Final' : '🔍 Tahap 2 — Review Substansi'; ?>
                    </span>
                  </div>
                </div>
                <span class="badge <?php echo $p['status']==='review_t3'?'badge-direview':'badge-direview'; ?>">
                  <?php 
                  if (isset($STATUS_LABEL[$p['status']])) {
                      echo $STATUS_LABEL[$p['status']];
                  } else {
                      echo $p['status'];
                  }
                  ?>
                </span>
              </div>

              <!-- Google Drive -->
              <?php
                $statusNow = isset($p['status']) ? $p['status'] : '';
                $isT3 = ($tahap === 3 || $statusNow === 'review_t3' || $statusNow === 'lolos' || $statusNow === 'tolak');
                $linkRevisi = isset($p['link_revisi']) ? $p['link_revisi'] : '';
                $linkDrive = isset($p['link_gdrive']) ? $p['link_gdrive'] : '';
                $primaryLink = ($isT3 && $linkRevisi != '') ? $linkRevisi : $linkDrive;
                $primaryLabel = ($isT3 && $linkRevisi != '') ? 'Buka Link Revisi' : 'Buka &amp; Komentari di Google Drive';
                $primaryHint = ($isT3 && $linkRevisi != '')
                  ? 'Dokumen yang sedang masuk tahap final review adalah revisi terbaru mahasiswa.'
                  : 'Gunakan fitur <em>Add Comment</em> pada Google Drive untuk memberikan catatan langsung di dokumen PDF.';
              ?>
              <div style="background:var(--page-bg);border-radius:var(--r-xl);padding:28px 24px;text-align:center;border:1px dashed var(--border);margin:0 18px 18px">
                <svg width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="var(--clr-primary,#0556AF)" style="margin-bottom:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                <div style="font-size:16px;font-weight:700;color:var(--text-800);margin-bottom:8px"><?php echo $primaryLabel; ?></div>
                <div style="font-size:13px;color:var(--text-500);margin-bottom:20px;max-width:380px;margin-left:auto;margin-right:auto"><?php echo $primaryHint; ?></div>
                <?php if ($primaryLink != ''): ?>
                <a href="<?php echo htmlspecialchars($primaryLink); ?>" target="_blank" rel="noopener" class="btn btn-primary" style="padding:10px 24px">
                  <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                  <?php echo ($isT3 && $p['link_revisi'] != '') ? 'Buka Link Revisi' : 'Buka Google Drive'; ?>
                </a>
                <?php else: ?>
                <span style="font-size:13px;color:var(--text-400)">Belum ada tautan proposal</span>
                <?php endif; ?>
              </div>

              <!-- Detail proposal -->
              <div style="padding:0 18px 18px">
                <?php if ($p['abstrak'] != ''): ?>
                <div style="margin-bottom:14px">
                  <div style="font-size:11.5px;font-weight:700;color:var(--text-400);text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px">Abstrak</div>
                  <div style="font-size:13px;color:var(--text-600);line-height:1.7;font-style:italic;background:var(--page-bg);padding:14px;border-radius:var(--r-lg)"><?php echo nl2br(htmlspecialchars($p['abstrak'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($p['nama_dosen_pembimbing'] != ''): ?>
                <div style="font-size:13px;color:var(--text-600)">
                  <strong>Dosen Pembimbing:</strong> <?php echo htmlspecialchars($p['nama_dosen_pembimbing']); ?>
                  <?php if ($p['nuptk_dosen_pembimbing'] != ''): ?> <span style="color:var(--text-400)">(NUPTK: <?php echo htmlspecialchars($p['nuptk_dosen_pembimbing']); ?>)</span><?php endif; ?>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Tim Pengusul -->
            <div class="card proposal-detail-card" style="margin-top:16px">
              <div class="card-header"><div class="card-title">👥 Tim Pengusul</div></div>
              <div style="padding:8px 18px 16px">
                <div class="tim-list">
                  <?php foreach ($members as $i => $m):
                    $nama_lengkap = '';
                    if (isset($m['nama_lengkap'])) { $nama_lengkap = $m['nama_lengkap']; } else { $nama_lengkap = '?'; }
                    
                    $pecah = explode(' ', $nama_lengkap);
                    $huruf = '';
                    if (isset($pecah[0])) { $huruf = $huruf . substr($pecah[0], 0, 1); }
                    if (isset($pecah[1])) { $huruf = $huruf . substr($pecah[1], 0, 1); }
                    $init = strtoupper($huruf);
                    
                    $nim = '';
                    if (isset($m['nim'])) { $nim = $m['nim']; } else { $nim = '—'; }
                    $prodi = '';
                    if (isset($m['prodi'])) { $prodi = $m['prodi']; } else { $prodi = '—'; }
                  ?>
                  <div class="tim-row">
                    <div class="tim-avatar" style="background:<?php echo $colors[$i%count($colors)]; ?>"><?php echo $init; ?></div>
                    <div style="flex:1">
                      <div style="font-weight:600;font-size:13px"><?php echo htmlspecialchars($nama_lengkap); ?></div>
                      <div style="font-size:11.5px;color:var(--text-400)"><?php echo htmlspecialchars($nim); ?> · <?php echo htmlspecialchars($prodi); ?></div>                      <?php if (($m['peran'] ?? '') === 'ketua' && !empty(trim((string)($m['kontak'] ?? '')))): ?>
                        <?php
                          $waRaw = trim((string)($m['kontak'] ?? ''));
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
                        <?php if ($waLink !== ''): ?>
                        <div class="member-contact">
                          <a href="<?php echo htmlspecialchars($waLink); ?>" target="_blank" rel="noopener" class="wa-badge">
                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 12.24c0 4.38-3.57 7.94-7.98 7.94-1.41 0-2.76-.36-3.93-1l-4.31 1.26 1.38-4.11A7.8 7.8 0 013.75 12.24c0-4.41 3.56-7.98 7.98-7.98s7.52 3.57 7.52 7.98zm-8.34 3.53c2.54 0 3.96-1.24 4.09-1.33-.05-.01-1.57-.76-1.57-2.41 0-1.34 1.1-2.07 1.17-2.12-.64-1.47-1.63-1.72-1.7-1.75-.72-.49-1.72-.58-2.52-.23-1.08.48-1.7 1.59-1.7 3.28 0 1.68.9 2.53 1.65 2.97-.13.15-1.82 1.08-3.32 1.06-.03.08-.05.16-.05.24 0 1.28 1.2 2.02 1.27 2.06.48.23 1.04.37 1.7.37z"/></svg>
                            <?php echo htmlspecialchars($waRaw); ?>
                          </a>
                        </div>
                        <?php endif; ?>
                      <?php endif; ?>                    </div>
                    <span class="tim-role-badge <?php echo $m['peran']; ?>"><?php echo strtoupper($m['peran']); ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- ── RIGHT: Form Penilaian ───────────────── -->
          <div class="form-review-sticky">
            <?php if ($sudahReview): ?>
            <div class="reviewed-banner">
              <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <div>
                <div class="rb-title">Penilaian untuk proposal ini sudah pernah diberikan.</div>
                <div class="rb-sub">Keputusan: <?php echo strtoupper($myReview['keputusan']); ?><?php if (isset($myReview['skor']) && $myReview['skor']): ?> · Skor: <?php echo $myReview['skor']; ?>/700<?php endif; ?>. Anda masih dapat mengubah penilaian di bawah.</div>
              </div>
            </div>
            <?php endif; ?>

            <div class="card proposal-detail-card">
              <div class="card-header">
                <div class="card-title">📝 Form Penilaian</div>
                <div style="font-size:11.5px;color:var(--text-400)">
                  <?php echo $tahap===3 ? '⚖️ Tahap 3 — Skor Rubrik' : '🔍 Tahap 2 — Substansi'; ?>
                </div>
              </div>
              <div style="padding:16px 18px 20px;display:flex;flex-direction:column;gap:14px">

                <?php if (!$canReview): ?>
                <div class="info-box info" style="background:#eff6ff;border:1px solid #bfdbfe">
                  <svg fill="none" viewBox="0 0 24 24" stroke="#1D4ED8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                  <span style="font-size:13px;color:#1D4ED8">Proposal ini belum dapat dinilai pada tahap ini (status: <strong><?php echo $p['status']; ?></strong>).</span>
                </div>

                <?php else: ?>
                <form method="POST" id="reviewForm">
                  <?php if ($readOnly): ?>
                  <div class="info-box info" style="margin-bottom:12px; background:#eff6ff; border:1px solid #bfdbfe;">
                    <svg fill="none" viewBox="0 0 24 24" stroke="#1D4ED8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span style="font-size:13px;color:#1D4ED8">Anda sedang melihat penilaian sebelumnya. Penilaian tidak dapat diubah dari halaman ini.</span>
                  </div>
                  <?php endif; ?>
                  <input type="hidden" name="action" value="submit_review">
                  <input type="hidden" name="skor" id="hiddenSkor" value="">
                  <input type="hidden" name="kriteria_nilai" id="hiddenKriteria" value="">

                  <?php if ($tahap === 3): ?>
                  <!-- ═══ TAHAP 3: Skor Rubrik per Skema ═══ -->
                  <div id="tahap3Section" style="display:flex;flex-direction:column;gap:14px">
                    <div class="skor-big-display">
                      <div style="font-size:12px;opacity:.8;margin-bottom:4px;font-weight:600;text-transform:uppercase;letter-spacing:1px">Total Penilaian</div>
                      <div class="skor-total-num" id="skorBig">0</div>
                      <div style="font-size:12px;opacity:.8;margin-top:2px">dari maksimal <span id="skorMaks">700</span></div>
                    </div>
                    <div>
                      <div style="font-size:12px;font-weight:700;color:var(--text-600);margin-bottom:6px">Rubrik Penilaian — <?php echo htmlspecialchars($p['skema']); ?></div>
                      <div style="font-size:11px;color:var(--text-400);margin-bottom:8px;padding:6px 10px;background:var(--page-bg);border-radius:var(--r-md);border:1px solid var(--border)">📊 Pilihan Skor: <strong>1</strong> Sangat Buruk · <strong>2</strong> Buruk · <strong>3</strong> Kurang · <strong>4</strong> Cukup · <strong>5</strong> Cukup Baik · <strong>6</strong> Baik · <strong>7</strong> Baik Sekali</div>
                      <div style="overflow-x:auto">
                        <table class="rubrik-table">
                          <thead>
                            <tr>
                              <th style="text-align:left">Kriteria</th>
                              <th style="width:60px;text-align:center">Bobot</th>
                              <th style="width:90px">Skor (1-7)</th>
                              <th style="width:70px;text-align:right">Nilai</th>
                            </tr>
                          </thead>
                          <tbody id="criteriaContainer"></tbody>
                          <tfoot>
                            <tr>
                              <th colspan="3" style="text-align:right;font-size:13px">TOTAL:</th>
                              <th style="text-align:right;font-size:15px;color:var(--navy)" id="totalNilaiTxt">0</th>
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    </div>
                    <div id="scoreWarning" class="score-warning" role="alert">
                      <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                      <span>Rekomendasi: Tidak Lolos. Skor di bawah ambang minimum 500.</span>
                    </div>
                  </div>
                  <?php else: ?>
                  <!-- ═══ TAHAP 2: Panduan Substansi ═══ -->
                  <div id="tahap2Section" class="stage2-wrapper">
                    <div style="font-size:12px;font-weight:700;color:var(--text-600);margin-bottom:2px">Poin Pemeriksaan Substansi</div>
                    <div class="stage2-card">
                      <details open>
                        <summary><span>📌 Latar Belakang dan Rumusan Masalah</span><span class="arr">▼</span></summary>
                        <div class="detail-body">
                          <ul>
                            <li>Masalah yang diangkat harus spesifik, relevan, dan didukung data yang valid.</li>
                            <li>Rumusan masalah harus jelas, fokus, dan sesuai dengan skema PKM yang dipilih.</li>
                            <li>Tujuan dan luaran harus terukur serta konsisten dengan permasalahan.</li>
                          </ul>
                        </div>
                      </details>
                    </div>
                    <div class="stage2-card">
                      <details>
                        <summary><span>📚 Tinjauan Pustaka dan Kebaruan</span><span class="arr">▼</span></summary>
                        <div class="detail-body">
                          <ul>
                            <li>Pustaka yang dipakai harus relevan dan mutakhir dengan topik proposal.</li>
                            <li>Tinjauan pustaka harus menunjukkan analisis, bukan sekadar daftar teori.</li>
                            <li>Proposal harus menunjukkan kebaruan dan posisi yang membedakan dari penelitian sebelumnya.</li>
                          </ul>
                        </div>
                      </details>
                    </div>
                    <div class="stage2-card">
                      <details>
                        <summary><span>🔬 Metode Pelaksanaan</span><span class="arr">▼</span></summary>
                        <div class="detail-body">
                          <ul>
                            <li>Metode atau tahapan kegiatan harus logis dan mampu menjawab rumusan masalah.</li>
                            <li>Kelayakan metode harus realistis sesuai waktunya dan kemampuan tim.</li>
                            <li>Instrumen dan teknik yang dipakai harus sesuai dengan jenis kegiatan PKM.</li>
                          </ul>
                        </div>
                      </details>
                    </div>
                    <div class="stage2-card">
                      <details>
                        <summary><span>💰 Anggaran dan Jadwal</span><span class="arr">▼</span></summary>
                        <div class="detail-body">
                          <ul>
                            <li>Rencana anggaran harus wajar, relevan, dan sesuai kebutuhan kegiatan.</li>
                            <li>Komponen biaya harus jelas dan tidak berlebihan.</li>
                            <li>Jadwal kegiatan harus terstruktur, realistis, dan proporsional.</li>
                          </ul>
                        </div>
                      </details>
                    </div>
                    <a href="panduan-reviewer.php" target="_blank" class="stage2-note">
                      <span>Buka Panduan Lengkap</span>
                      <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                  </div>
                  <?php endif; ?>

                  <!-- Catatan -->
                  <div class="form-group" style="margin-bottom:0">
                    <label class="form-label">Catatan dan Saran <span class="required">*</span></label>
                    <textarea class="form-control" name="catatan" id="reviewCatatan" rows="4" placeholder="Jelaskan hal yang sudah baik dan bagian yang perlu diperbaiki..." <?php echo $readOnly ? 'readonly' : ''; ?>><?php 
                        if (isset($myReview['catatan'])) {
                            echo htmlspecialchars($myReview['catatan']);
                        }
                    ?></textarea>
                  </div>

                  <!-- Keputusan -->
                  <div>
                    <div style="font-size:12px;font-weight:700;color:var(--text-600);margin-bottom:8px">Rekomendasi Keputusan <span class="required">*</span></div>
                    <?php if ($tahap === 3): ?>
                    <div class="keputusan-grid" style="grid-template-columns:1fr 1fr">
                      <div class="keputusan-option opt-lolos">
                        <label>
                          <input type="radio" name="keputusan" value="lolos" <?php if(isset($myReview['keputusan']) && $myReview['keputusan'] == 'lolos') echo 'checked'; ?>>
                          <div class="keputusan-btn"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Lolos Final</div>
                        </label>
                      </div>
                      <div class="keputusan-option opt-tolak">
                        <label>
                          <input type="radio" name="keputusan" value="tolak" <?php if(isset($myReview['keputusan']) && $myReview['keputusan'] == 'tolak') echo 'checked'; ?>>
                          <div class="keputusan-btn"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Tidak Lolos</div>
                        </label>
                      </div>
                    </div>
                    <?php else: ?>
                    <div class="keputusan-grid" style="grid-template-columns:1fr 1fr">
                      <div class="keputusan-option opt-lolos">
                        <label>
                          <input type="radio" name="keputusan" value="lolos" <?php if(isset($myReview['keputusan']) && $myReview['keputusan'] == 'lolos') echo 'checked'; ?>>
                          <div class="keputusan-btn"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Lolos</div>
                        </label>
                      </div>
                      <div class="keputusan-option opt-revisi">
                        <label>
                          <input type="radio" name="keputusan" value="revisi" <?php if(isset($myReview['keputusan']) && $myReview['keputusan'] == 'revisi') echo 'checked'; ?> <?php echo $readOnly ? 'disabled' : ''; ?>>
                          <div class="keputusan-btn"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>Revisi</div>
                        </label>
                      </div>
                    </div>
                    <?php endif; ?>
                  </div>

                  <button type="<?php echo $readOnly ? 'button' : 'submit'; ?>" class="btn btn-primary" style="width:100%" <?php if ($readOnly) echo 'disabled'; ?> onclick="<?php echo $readOnly ? 'return false;' : 'return beforeSubmit()'; ?>">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <?php echo $readOnly ? 'Mode Lihat Riwayat' : 'Simpan Penilaian'; ?>
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <div class="toast-wrap" id="toastWrap"></div>
  <?php include '_shared_footer.php'; ?>
  <script>
  const TAHAP = <?php echo $tahap; ?>;
  const SKEMA = <?php echo json_encode($p['skema']); ?>;
  const PREV_KRITERIA = <?php echo (isset($myReview['kriteria_nilai']) && $myReview['kriteria_nilai'] != '') ? $myReview['kriteria_nilai'] : 'null'; ?>;

  const REVIEW_CRITERIA_DB = {
    'PKM-K':[
      {label:'Kreativitas: Gagasan Usaha (analisis peluang pasar, dukungan sumber data yang berkualitas)',bobot:15},
      {label:'Kreativitas: Keunggulan Produk (berbasis IPTEK, unik, dan bermanfaat)',bobot:20},
      {label:'Rancangan Usaha',bobot:20},
      {label:'Potensi Program: Potensi Pelaksanaan dan Perolehan Keuntungan',bobot:20},
      {label:'Potensi Program: Potensi Keberlanjutan Usaha',bobot:15},
      {label:'Penjadwalan Kegiatan dan Personalia (lengkap, jelas, waktu, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya (lengkap, rinci, wajar dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-KC':[
      {label:'Kreativitas: Gagasan (orisinalitas, unik dan manfaat masa depan)',bobot:20},
      {label:'Kreativitas: Kemutakhiran IPTEK yang diadopsi',bobot:20},
      {label:'Kesesuaian Tahap Pelaksanaan',bobot:15},
      {label:'Potensi Program: Kontribusi produk luaran terhadap solusi permasalahan dan perkembangan IPTEK',bobot:25},
      {label:'Potensi Program: Potensi Publikasi Artikel Ilmiah/Kekayaan Intelektual',bobot:10},
      {label:'Penjadwalan Kegiatan dan Personalia: Lengkap, Jelas, Waktu, dan Personalianya Sesuai',bobot:5},
      {label:'Penyusunan Anggaran Biaya: Lengkap, Rinci, Wajar dan Jelas Peruntukannya',bobot:5}
    ],
    'PKM-KI':[
      {label:'Kreativitas: Urgensi Permasalahan, Cakupan Pengguna',bobot:15},
      {label:'Kreativitas: Kreativitas Gagasan Solusi (orisinalitas, problem based, specific, measurable)',bobot:25},
      {label:'Kesesuaian Tahap Pelaksanaan',bobot:15},
      {label:'Potensi Program: Potensi Produk (dampak ekonomi nasional)',bobot:10},
      {label:'Potensi Program: Ketepatan IPTEK, Standar, Regulasi dan Metode yang Digunakan',bobot:25},
      {label:'Penjadwalan Kegiatan dan Personalia (lengkap, jelas, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya (lengkap, rinci, wajar dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-PI':[
      {label:'Kreativitas: Identifikasi Permasalahan atau Kebutuhan Mitra',bobot:15},
      {label:'Kreativitas: Ketepatan Solusi yang Ditawarkan',bobot:20},
      {label:'Ketepatan Mitra Program',bobot:15},
      {label:'Potensi Program: Potensi Nilai Tambah untuk Mitra Program',bobot:20},
      {label:'Potensi Program: Potensi Keberlanjutan Program',bobot:20},
      {label:'Penjadwalan Kegiatan dan Personalia (lengkap, jelas, waktu, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya (lengkap, rinci, wajar dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-PM':[
      {label:'Kreativitas: Perumusan Masalah',bobot:10},
      {label:'Kreativitas: Ketepatan Solusi (fokus dan atraktif)',bobot:25},
      {label:'Ketepatan Masyarakat Sasaran',bobot:15},
      {label:'Potensi Program: Manfaat untuk Masyarakat',bobot:25},
      {label:'Potensi Program: Evaluasi Pelaksanaan Program',bobot:15},
      {label:'Penjadwalan Kegiatan dan Personalia: Lengkap, Jelas, Waktu, dan Personalianya Sesuai',bobot:5},
      {label:'Penyusunan Anggaran Biaya: Lengkap, Rinci, Wajar dan Jelas Peruntukannya',bobot:5}
    ],
    'PKM-RE':[
      {label:'Kreativitas: Gagasan (orisinalitas, unik dan bermanfaat)',bobot:15},
      {label:'Kreativitas: Penyajian rumusan masalah (data lengkap, fokus dan atraktif)',bobot:15},
      {label:'Kreativitas: Perbandingan dengan riset terdahulu (kebaruan)',bobot:10},
      {label:'Kesesuaian dan Kemutakhiran Metode Riset',bobot:15},
      {label:'Potensi Program: Kontribusi Perkembangan Ilmu dan Teknologi',bobot:10},
      {label:'Potensi Program: Sintesis Telaah Literatur, Potensi dan Prediksi Hasil Riset',bobot:15},
      {label:'Potensi Program: Kemanfaatan',bobot:10},
      {label:'Penjadwalan Kegiatan dan Personalia: (lengkap, jelas, waktu, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya: (lengkap, rinci, wajar dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-RSH':[
      {label:'Kreativitas: Gagasan (orisinalitas, unik dan bermanfaat)',bobot:15},
      {label:'Kreativitas: Penyajian rumusan masalah (data lengkap, fokus dan atraktif)',bobot:15},
      {label:'Kreativitas: Perbandingan dengan riset terdahulu (state of the art)',bobot:10},
      {label:'Kesesuaian dan Kemutakhiran Metode Riset',bobot:15},
      {label:'Potensi Program: Kontribusi Perkembangan Ilmu dan Teknologi',bobot:10},
      {label:'Potensi Program: Sintesis Telaah Literatur, Potensi dan Prediksi Hasil Riset',bobot:15},
      {label:'Potensi Program: Kemanfaatan',bobot:10},
      {label:'Penjadwalan Kegiatan dan Personalia (lengkap, jelas, waktu, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya (lengkap, rinci, wajar dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-VGK':[
      {label:'Kreativitas: Kreativitas Gagasan (ketepatan solusi, komprehensif, unik, originalitas, dan konstruktif)',bobot:20},
      {label:'Kreativitas: Kreativitas Komunikasi pada Skenario Konten Video (informatif, kejelasan alur, unik, objektif, & originalitas)',bobot:20},
      {label:'Kesesuaian Tahap Pelaksanaan',bobot:15},
      {label:'Potensi Program: Kontribusi Gagasan terhadap Isu Keprihatinaan Bangsa',bobot:15},
      {label:'Potensi Program: Potensi Efektivitas Informasi pada Skenario Video',bobot:15},
      {label:'Sumber Informasi',bobot:5},
      {label:'Penjadwalan Kegiatan dan Personalia: (lengkap, jelas, waktu, dan personalianya sesuai)',bobot:5},
      {label:'Penyusunan Anggaran Biaya: (lengkap, rinci, wajar, dan jelas peruntukannya)',bobot:5}
    ],
    'PKM-AI':[
      {label:'JUDUL: Kesesuaian isi dan judul artikel',bobot:5},
      {label:'ABSTRAK/ABSTRACT: Latar belakang, Tujuan, Metode, Hasil, Kesimpulan, Kata kunci',bobot:10},
      {label:'PENDAHULUAN: Persoalan yang mendasari pelaksanaan dan uraian dasar keilmuan yang mendukung kemutakhiran substansi kajian',bobot:15},
      {label:'METODE: Kesesuaian dengan persoalan yang telah diselesaikan, Pengembangan metode baru, Penggunaan metode yang sudah ada',bobot:25},
      {label:'HASIL DAN PEMBAHASAN: Kumpulan dan kejelasan penampilan data Proses/teknik pengolahan data, Ketajaman analisis dan sintesis data, Perbandingan hasil dengan hipotesis atau hasil sejenis sebelumnya',bobot:30},
      {label:'KESIMPULAN: Tingkat ketercapaian hasil dengan tujuan',bobot:10},
      {label:'DAFTAR PUSTAKA: Ditulis dengan sistem Harvard (nama, tahun), Sesuai dengan uraian sitasi, Kemutakhiran Pustaka',bobot:5}
    ],
    'PKM-GFT':[
      {label:'Format Makalah: Tata tulis (ukuran kertas, tipografi, kerapian, tata letak, jumlah halaman), Penggunaan Bahasa Indonesia yang baik dan benar, Kesesuaian dengan format penulisan yang tercantum di Panduan',bobot:10},
      {label:'Gagasan: Kreativitas gagasan (visioner/futuristik, unik, manfaat dan dampak sistemik), Kelayakan realisasi gagasan, Ruang lingkup/skala permasalahan yang ditangani',bobot:35},
      {label:'Tahapan solusi yang ditawarkan dan prediksi keberhasilan: Ketepatan solusi, Pemanfaatan IPTEK, Keterlibatan pihak terkait, Jangka waktu realisasi gagasan',bobot:30},
      {label:'Sumber informasi: Kesesuaian sumber informasi dengan gagasan yang ditawarkan, Akurasi dan kemutakhiran sumber informasi',bobot:15},
      {label:'Kesimpulan: Prediksi dampak terealisasikannya gagasan',bobot:10}
    ],
    'default':[
      {label:'Orisinalitas dan Inovasi',bobot:25},
      {label:'Metodologi / Pendekatan',bobot:25},
      {label:'Potensi Kelayakan dan Implementasi',bobot:25},
      {label:'Dampak dan Luaran',bobot:25}
    ]
  };

  // Render rubrik T3
  if (TAHAP === 3) {
    const criteria = REVIEW_CRITERIA_DB[SKEMA] || REVIEW_CRITERIA_DB['default'];
    const prev = PREV_KRITERIA ? JSON.parse(PREV_KRITERIA) : {};
    const tbody = document.getElementById('criteriaContainer');

    // Hitung nilai maksimal = total bobot × 7
    let maks = 0;
    for (let i = 0; i < criteria.length; i++) {
        maks = maks + (criteria[i].bobot * 7);
    }
    const skorMaksEl = document.getElementById('skorMaks');
    if (skorMaksEl) skorMaksEl.textContent = maks;

    if (tbody) {
      let tbody_html = '';
      for (let i = 0; i < criteria.length; i++) {
          const c = criteria[i];
          let prevSkor = 1;
          if (prev[i]) {
              prevSkor = prev[i];
          }
          
          tbody_html = tbody_html + '<tr>' +
            '<td style="font-size:12px;color:var(--text-700);line-height:1.5">' + c.label + '</td>' +
            '<td style="text-align:center;font-weight:700;color:var(--text-500)">' + c.bobot + '</td>' +
            '<td><input type="number" class="skor-input skor-row" data-idx="' + i + '" data-bobot="' + c.bobot + '" min="1" max="7" value="' + prevSkor + '" oninput="recalcTotal()"></td>' +
            '<td class="nilai-cell" id="nilai-' + i + '">' + (c.bobot * prevSkor) + '</td>' +
          '</tr>';
      }
      tbody.innerHTML = tbody_html;
      recalcTotal();
    }
  }

  function recalcTotal() {
    const inputs = document.querySelectorAll('.skor-row');
    let total = 0;
    const kriteriaObj = {};
    for (let i = 0; i < inputs.length; i++) {
      const inp = inputs[i];
      const s = Math.min(7, Math.max(1, parseInt(inp.value)||1));
      inp.value = s;
      const bobot = parseInt(inp.getAttribute('data-bobot'));
      const nilai = bobot * s;
      total += nilai;
      
      const idx = inp.getAttribute('data-idx');
      const cell = document.getElementById('nilai-' + idx);
      if (cell) cell.textContent = nilai;
      kriteriaObj[idx] = s;
    }
    const skorBig = document.getElementById('skorBig');
    const totalTxt = document.getElementById('totalNilaiTxt');
    const scoreWarning = document.getElementById('scoreWarning');
    const scoreWarningText = scoreWarning ? scoreWarning.querySelector('span') : null;
    if (skorBig) skorBig.textContent = total;
    if (totalTxt) totalTxt.textContent = total;
    const hiddenSkor = document.getElementById('hiddenSkor');
    const hiddenKriteria = document.getElementById('hiddenKriteria');
    if (hiddenSkor) hiddenSkor.value = total;
    if (hiddenKriteria) hiddenKriteria.value = JSON.stringify(kriteriaObj);

    if (scoreWarning) {
      scoreWarning.classList.remove('red', 'yellow', 'green');
      if (total < 500) {
        scoreWarning.classList.add('show', 'red');
        if (scoreWarningText) scoreWarningText.textContent = 'Rekomendasi: Tidak Lolos. Skor di bawah ambang minimum 500.';
      } else if (total >= 500 && total < 550) {
        scoreWarning.classList.add('show', 'yellow');
        if (scoreWarningText) scoreWarningText.textContent = 'Peringatan: skor berada di rentang 500–549, perlu evaluasi lebih hati-hati.';
      } else {
        scoreWarning.classList.add('show', 'green');
        if (scoreWarningText) scoreWarningText.textContent = 'Rekomendasi: Lolos';
      }
    }
  }

  function beforeSubmit() {
    let catatan = '';
    const catatanEl = document.getElementById('reviewCatatan');
    if (catatanEl) {
        catatan = catatanEl.value.trim();
    }
    
    let keputusan = '';
    const keputusanEl = document.querySelector('input[name="keputusan"]:checked');
    if (keputusanEl) {
        keputusan = keputusanEl.value;
    }
    
    if (catatan == '') { 
        toast('warning','Catatan kosong','Isi catatan/feedback untuk mahasiswa.'); 
        return false; 
    }
    if (keputusan == '') { 
        toast('warning','Keputusan belum dipilih','Pilih salah satu rekomendasi keputusan.'); 
        return false; 
    }
    if (TAHAP === 3) {
      let skor = 0;
      const skorEl = document.getElementById('hiddenSkor');
      if (skorEl && skorEl.value) {
          skor = parseInt(skorEl.value);
      }
      if (skor == 0) { 
          toast('warning','Skor belum diisi','Isi skor untuk semua kriteria.'); 
          return false; 
      }
      if (skor < 500 && keputusan === 'lolos') {
          toast('warning','Rekomendasi tidak lolos','Skor < 500. Pertimbangkan keputusan Tidak Lolos untuk proposal ini.');
          return false;
      }
    }
    return confirm('Simpan penilaian ini? Keputusan tidak dapat dibatalkan setelah disimpan.');
  }
  </script>
</body>
</html>
