<?php
// reviewer/index.php
// Halaman utama reviewer untuk melihat tugas dan status proposal yang ditugaskan.
// Logika tetap sama, hanya struktur dan penulisan yang dibuat lebih jelas.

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

// Langkah 1: mengambil ringkasan proposal yang ditugaskan kepada reviewer ini.
$queryReviewStats = "SELECT sp.kode_status AS status, COUNT(*) AS total
                    FROM proposal p
                    JOIN status_proposal sp ON sp.id = p.id_status
                    WHERE p.nuptk_reviewer = '$reviewerId'
                    GROUP BY sp.kode_status";

$hasilReviewStats = mysqli_query($conn, $queryReviewStats);

$reviewStatusSummary = array();
$totalAssignedProposal = 0;

while ($rowStat = mysqli_fetch_assoc($hasilReviewStats)) {
    $statusCode = $rowStat['status'];
    $jumlahProposal = (int) $rowStat['total'];
    $reviewStatusSummary[$statusCode] = $jumlahProposal;
    $totalAssignedProposal += $jumlahProposal;
}

// Langkah 2: menghitung status yang paling penting untuk ditampilkan di dashboard.
$pendingReviewCount = 0;
if (isset($reviewStatusSummary['direview_t2'])) {
    $pendingReviewCount += $reviewStatusSummary['direview_t2'];
}
if (isset($reviewStatusSummary['review_t3'])) {
    $pendingReviewCount += $reviewStatusSummary['review_t3'];
}

$passedCount = isset($reviewStatusSummary['lolos']) ? $reviewStatusSummary['lolos'] : 0;
$revisedCount = isset($reviewStatusSummary['revisi_t2']) ? $reviewStatusSummary['revisi_t2'] : 0;
$rejectedCount = isset($reviewStatusSummary['tolak']) ? $reviewStatusSummary['tolak'] : 0;

$total = $totalAssignedProposal;
$belumDinilai = $pendingReviewCount;
$cntLolos = $passedCount;
$cntRevisi = $revisedCount;
$cntTolak = $rejectedCount;
$nama = $reviewerName;

// Langkah 3: mengambil lima proposal paling aktif yang masih ada dalam penugasan reviewer.
$queryActiveAssignments = "SELECT p.id, p.judul, sk.nama_skema AS skema, sp.kode_status AS status,
                                 m.nama AS mhs_nama, m.nim AS mhs_nim
                          FROM proposal p
                          JOIN status_proposal sp ON sp.id = p.id_status
                          JOIN skema_pkm sk ON sk.id = p.id_skema
                          JOIN mahasiswa m ON m.nim = p.nim_pengusul
                          WHERE p.nuptk_reviewer = '$reviewerId'
                            AND (sp.kode_status = 'direview_t2' OR sp.kode_status = 'revisi_t2' OR sp.kode_status = 'review_t3')
                          ORDER BY p.updated_at DESC
                          LIMIT 5";

$hasilActiveAssignments = mysqli_query($conn, $queryActiveAssignments);
$activeAssignments = array();

while ($assignmentRow = mysqli_fetch_assoc($hasilActiveAssignments)) {
    $activeAssignments[] = $assignmentRow;
}

$penugasanAktif = $activeAssignments;

$STATUS = array(
    'direview_t2' => array('cls' => 'badge-direview', 'label' => 'Tahap 2 — Belum Dinilai'),
    'revisi_t2' => array('cls' => 'badge-revisi', 'label' => 'Revisi T2 🔄'),
    'review_t3' => array('cls' => 'badge-direview', 'label' => 'Tahap 3 — Penjurian ⚖️'),
    'lolos' => array('cls' => 'badge-lolos', 'label' => 'Lolos 🏆'),
    'tolak' => array('cls' => 'badge-tolak', 'label' => 'Tidak Lolos')
);

// Langkah 4: mengambil pengumuman terbaru yang akan ditampilkan di dashboard.
$queryAnnouncements = "SELECT judul, isi, tanggal FROM pengumuman ORDER BY tanggal DESC, id DESC LIMIT 5";
$hasilAnnouncements = mysqli_query($conn, $queryAnnouncements);
$announcements = array();

if ($hasilAnnouncements) {
    while ($announcementRow = mysqli_fetch_assoc($hasilAnnouncements)) {
        $announcements[] = $announcementRow;
    }
}

$pengumuman = $announcements;

// Langkah 5: mengambil jadwal aktif dari periode yang sedang berjalan.
$activeSchedule = array();
$querySchedule = "SELECT js.label, js.tanggal_mulai, js.tanggal_selesai
                 FROM jadwal_seleksi js
                 JOIN periode pe ON pe.id_periode = js.id_periode
                 WHERE pe.status = 'aktif'
                 ORDER BY js.urutan ASC";

$hasilSchedule = mysqli_query($conn, $querySchedule);

if ($hasilSchedule) {
    while ($scheduleRow = mysqli_fetch_assoc($hasilSchedule)) {
        $activeSchedule[] = $scheduleRow;
    }
}

$jadwal = $activeSchedule;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard Reviewer — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .skor-badge{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;color:var(--gold)}
    .stat-card{cursor:pointer}.stat-card:hover{transform:translateY(-2px);box-shadow:var(--sh-md)}
    .stat-card:focus-visible{outline:3px solid var(--navy);outline-offset:3px}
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
          <nav class="breadcrumb"><span class="breadcrumb-current">Dashboard</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Reviewer</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>
      <main class="page-content">
        <!-- Greeting -->
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Halo, <?php 
              $nama_pecah = explode(' ', $nama);
              echo htmlspecialchars($nama_pecah[0]); 
            ?> 👋</div>
            <div class="greeting-sub">Berikut ringkasan proposal PKM yang perlu Anda tinjau dan nilai.</div>
          </div>
          <div class="greeting-actions">
            <a href="penugasan.php" class="btn btn-primary">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
              Lihat Penugasan
            </a>
            <a href="riwayat.php" class="btn btn-outline-navy">Riwayat Review</a>
          </div>
        </div>

        <!-- Stat Cards -->
        <div class="stat-grid animate-up">
          <div class="stat-card"><div class="stat-icon ic-total"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $total; ?></div><div class="stat-label">Total Ditugaskan</div></div><div class="stat-accent" style="background:var(--navy)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-review"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $belumDinilai; ?></div><div class="stat-label">Belum Dinilai</div></div><div class="stat-accent" style="background:var(--gold)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-lolos"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntLolos; ?></div><div class="stat-label">Lolos</div></div><div class="stat-accent" style="background:var(--c-lolos)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-revisi"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntRevisi; ?></div><div class="stat-label">Perlu Revisi</div></div><div class="stat-accent" style="background:var(--c-revisi)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-tolak"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntTolak; ?></div><div class="stat-label">Tidak Lolos</div></div><div class="stat-accent" style="background:var(--c-tolak)"></div></div>
        </div>

        <!-- Penugasan Aktif -->
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">📋 Penugasan Aktif</div>
            <a href="penugasan.php" class="btn btn-primary btn-sm">Lihat Semua</a>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if (count($penugasanAktif) > 0): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Mahasiswa / NIM</th><th>Judul Proposal</th><th class="col-skema" style="text-align:center">Skema</th><th class="col-status">Status</th><th class="col-aksi">Aksi</th></tr></thead>
              <tbody>
                <?php 
                $i = 0;
                foreach ($penugasanAktif as $row): 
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
                    if (mb_strlen($judul) > 55) {
                        $judul = mb_substr($judul, 0, 55) . '...';
                    }
                ?>
                <tr>
                  <td class="col-no"><span class="row-num"><?php echo $i; ?></span></td>
                  <td style="font-size:12px"><?php echo htmlspecialchars($row['mhs_nama']); ?><br><span style="color:var(--text-400)"><?php echo htmlspecialchars($row['mhs_nim']); ?></span></td>
                  <td style="font-weight:600;font-size:13px"><?php echo htmlspecialchars($judul); ?></td>
                  <td class="col-skema" style="text-align:center"><span class="badge-skema"><?php echo htmlspecialchars($row['skema']); ?></span></td>
                  <td><span class="badge <?php echo $badge_cls; ?>"><?php echo $badge_label; ?></span></td>
                  <td><a href="review-detail.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">Review</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
              <div class="empty-title">Semua sudah dinilai!</div>
              <div class="empty-text">Tidak ada penugasan aktif saat ini.</div>
            </div>
            <?php endif; ?>
          </div>
          <div class="pagination"><div class="pagination-info"><?php echo count($penugasanAktif); ?> penugasan aktif</div></div>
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
  <div class="toast-wrap" id="toastWrap"></div>
  <?php include '_shared_footer.php'; ?>
  <script>
    const statDestinations = [
      'penugasan.php?semua=1',
      'penugasan.php?status=belum_dinilai',
      'riwayat.php?status=lolos',
      'penugasan.php?status=revisi_t2',
      'riwayat.php?status=tolak'
    ];

    document.querySelectorAll('.stat-grid .stat-card').forEach(function(card, index) {
      const destination = statDestinations[index];
      if (!destination) return;

      card.setAttribute('role', 'link');
      card.setAttribute('tabindex', '0');
      card.setAttribute('aria-label', card.querySelector('.stat-label').textContent.trim());
      card.addEventListener('click', function() {
        window.location.href = destination;
      });
      card.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          window.location.href = destination;
        }
      });
    });
  </script>
</body>
</html>
