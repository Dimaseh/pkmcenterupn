<?php
// operator/index.php
// Halaman utama admin untuk memantau proposal PKM.
// Prosesnya tetap sama, tetapi penjelasannya dibuat lebih sederhana agar mudah dibaca.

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

$adminNama = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Admin PKM';
$adminId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : 1;
$activePage = 'dashboard';

// Langkah 1: jika admin menyimpan jadwal, proses data form yang dikirim terlebih dahulu.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_jadwal') {
    if ($isAdminPkm) {
        http_response_code(403);
        exit('Akses tidak diizinkan.');
    }

    $labels = array(
        'Pendaftaran & Penyusunan',
        'Upload Proposal',
        'Review Internal',
        'Revisi Proposal',
        'Penjurian Internal oleh Dosen',
        'Pengumuman Hasil'
    );

    $queryPeriodeAktif = mysqli_query($conn, "SELECT id_periode FROM periode WHERE status='aktif' ORDER BY tahun DESC LIMIT 1");
    $periodeAktif = mysqli_fetch_assoc($queryPeriodeAktif);
    $periodeId = $periodeAktif ? (int) $periodeAktif['id_periode'] : 0;

    if ($periodeId <= 0) {
        $queryPeriodeTerbaru = mysqli_query($conn, "SELECT id_periode FROM periode ORDER BY tahun DESC, id_periode DESC LIMIT 1");
        $periodeTerbaru = mysqli_fetch_assoc($queryPeriodeTerbaru);

        if ($periodeTerbaru) {
            $periodeId = (int) $periodeTerbaru['id_periode'];
            mysqli_query($conn, "UPDATE periode SET status='selesai' WHERE status='aktif'");
            mysqli_query($conn, "UPDATE periode SET status='aktif' WHERE id_periode='$periodeId'");
        }
    }

    if ($periodeId <= 0) {
        header('Location: periode.php');
        exit;
    }

    mysqli_begin_transaction($conn);
    mysqli_query($conn, "DELETE FROM jadwal_seleksi WHERE id_periode='$periodeId'");

    foreach ($labels as $index => $label) {
        $urutan = $index + 1;
        $tanggalMulai = isset($_POST['mulai_' . $urutan]) && $_POST['mulai_' . $urutan] != '' ? mysqli_real_escape_string($conn, $_POST['mulai_' . $urutan]) : null;
        $tanggalSelesai = isset($_POST['selesai_' . $urutan]) && $_POST['selesai_' . $urutan] != '' ? mysqli_real_escape_string($conn, $_POST['selesai_' . $urutan]) : null;

        $nilaiMulai = $tanggalMulai ? "'$tanggalMulai'" : 'NULL';
        $nilaiSelesai = $tanggalSelesai ? "'$tanggalSelesai'" : 'NULL';

        $queryInsertJadwal = "INSERT INTO jadwal_seleksi (id_periode, id_admin, label, tanggal_mulai, tanggal_selesai, urutan)
                              VALUES ('$periodeId', '$adminId', '$label', $nilaiMulai, $nilaiSelesai, '$urutan')";

        if (!mysqli_query($conn, $queryInsertJadwal)) {
            mysqli_rollback($conn);
            header('Location: index.php');
            exit;
        }
    }

    mysqli_commit($conn);
    syncProposalStatusesBySchedule($conn);
    header('Location: index.php');
    exit;
}

// Langkah 2: mengambil statistik proposal berdasarkan status agar dashboard terlihat ringkas dan terkini.
syncProposalStatusesBySchedule($conn);
$jumlahProposalPerStatus = array();

$queryJumlahStatus = "SELECT sp.kode_status AS status, COUNT(*) AS total
                     FROM proposal p
                     JOIN status_proposal sp ON sp.id = p.id_status
                     WHERE sp.kode_status != 'draft'
                     GROUP BY sp.kode_status";

$hasilJumlahStatus = mysqli_query($conn, $queryJumlahStatus);

if ($hasilJumlahStatus) {
    while ($barisStatus = mysqli_fetch_assoc($hasilJumlahStatus)) {
        $jumlahProposalPerStatus[$barisStatus['status']] = (int) $barisStatus['total'];
    }
}

$totalProposal = array_sum($jumlahProposalPerStatus);

$cntDiajukan = isset($jumlahProposalPerStatus['diajukan']) ? $jumlahProposalPerStatus['diajukan'] : 0;
$cntDireview = 0;
if (isset($jumlahProposalPerStatus['direview_t2'])) { $cntDireview += $jumlahProposalPerStatus['direview_t2']; }
if (isset($jumlahProposalPerStatus['review_t3'])) { $cntDireview += $jumlahProposalPerStatus['review_t3']; }
$cntRevisi = isset($jumlahProposalPerStatus['revisi_t2']) ? $jumlahProposalPerStatus['revisi_t2'] : 0;
$cntLolos = isset($jumlahProposalPerStatus['lolos']) ? $jumlahProposalPerStatus['lolos'] : 0;
$cntTolak = isset($jumlahProposalPerStatus['tolak']) ? $jumlahProposalPerStatus['tolak'] : 0;

// =========================================================================
// MENGAMBIL DATA STATISTIK BERDASARKAN SKEMA PKM (10 SKEMA)
// =========================================================================
$ALL_SKEMA = array('PKM-RE','PKM-RSH','PKM-K','PKM-PM','PKM-KC','PKM-PI','PKM-AI','PKM-GFT','PKM-KI','PKM-VGK');

// Tempat menampung perhitungan langsung dari query database
$bySkemaRaw = array(); 
// Menghitung proposal berdasarkan ID skema
$q_skema = "SELECT sk.nama_skema AS s, COUNT(*) AS c FROM proposal p JOIN skema_pkm sk ON sk.id=p.id_skema JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status != 'draft' GROUP BY sk.nama_skema";
$h_skema = mysqli_query($conn, $q_skema);

if ($h_skema) {
    while ($r = mysqli_fetch_assoc($h_skema)) {
        $bySkemaRaw[$r['s']] = (int)$r['c'];
    }
}

// Memastikan semua skema (10 macam) tetap terisi di array hasil walau jumlahnya 0 (untuk keperluan chart/grafik)
$bySkema = array();
foreach ($ALL_SKEMA as $sk) { 
    if (isset($bySkemaRaw[$sk])) { 
        $bySkema[$sk] = $bySkemaRaw[$sk]; 
    } else { 
        $bySkema[$sk] = 0; 
    } 
}

// Mencari angka tertinggi pada jumlah proposal per skema (digunakan untuk presentase bar di tampilan HTML)
$vals = array_values($bySkema); // Ambil hanya angka-angkanya saja
if (empty($vals)) { 
    $maxSkema = 1; // Jika kosong hindari pembagian nol
} else { 
    $maxSkema = max($vals); 
}

// Menyiapkan data untuk Grafik (Chart.js) dengan urutan yang rapi
$chartData = array();
foreach ($ALL_SKEMA as $sk) { 
    $chartData[$sk] = 0; 
}
// Melakukan perulangan ulang untuk menimpa nilai 0 di chartData dengan nilai asli
$h_skema_chart = mysqli_query($conn, $q_skema);
if ($h_skema_chart) {
    while ($r = mysqli_fetch_assoc($h_skema_chart)) {
        $chartData[$r['s']] = (int)$r['c'];
    }
}

// Memisahkan nama skema dan nilainya ke dua array berbeda (syarat dari Chart.js)
$chartLabels = array_keys($chartData);
$chartValues = array_values($chartData);

// =========================================================================
// MENGAMBIL DATA PENGUMUMAN DAN JADWAL SELEKSI UNTUK DITAMPILKAN DI SIDEBAR
// =========================================================================
$pengumumanList = array();
// Ambil 10 pengumuman paling baru
$q_ann = "SELECT * FROM pengumuman ORDER BY tanggal DESC, id DESC LIMIT 10";
$h_ann = mysqli_query($conn, $q_ann);
if ($h_ann) {
    while ($r = mysqli_fetch_assoc($h_ann)) {
        $pengumumanList[] = $r;
    }
}

// Mengambil data jadwal seleksi yang tadi baru diisi atau sudah ada di database
$jadwalDB = array();
$q_jadwal = "SELECT js.* FROM jadwal_seleksi js JOIN periode pe ON pe.id_periode=js.id_periode WHERE pe.status='aktif' ORDER BY js.urutan";
$h_jadwal = mysqli_query($conn, $q_jadwal);
if ($h_jadwal) {
    while ($r = mysqli_fetch_assoc($h_jadwal)) {
        $jadwalDB[] = $r;
    }
}
$jadwalDefault = array(
    array('label'=>'Pendaftaran & Penyusunan','mulai'=>'','selesai'=>''),
    array('label'=>'Upload Proposal',         'mulai'=>'','selesai'=>''),
    array('label'=>'Review Internal',         'mulai'=>'','selesai'=>''),
    array('label'=>'Revisi Proposal',         'mulai'=>'','selesai'=>''),
    array('label'=>'Penjurian Internal oleh Dosen','mulai'=>'','selesai'=>''),
    array('label'=>'Pengumuman Hasil',        'mulai'=>'','selesai'=>'')
);

// Menyiapkan array $jadwal akhir yang akan menggabungkan nilai dari DB jika ada
$jadwal = array();
// Melakukan perulangan untuk mengecek tiap tahapan pada jadwal bawaan
foreach ($jadwalDefault as $i => $def) {
    // Mengecek apakah data dari DB tersedia pada index $i
    if (isset($jadwalDB[$i])) { $db = $jadwalDB[$i]; } else { $db = null; }
    
    // Mengecek tanggal_mulai dan tanggal_selesai
    if (isset($db['tanggal_mulai'])) { $mul = $db['tanggal_mulai']; } else { $mul = ''; }
    if (isset($db['tanggal_selesai'])) { $sel = $db['tanggal_selesai']; } else { $sel = ''; }
    
    // Menyusun data tahap ini ke dalam format array dan memasukkannya ke $jadwal
    $jadwal[] = array(
        'label'   => $def['label'],
        'mulai'   => $mul,
        'selesai' => $sel
    );
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard Admin — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <script src="../assets/js/chart.min.js"></script>
  <style>
    .skema-stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px}
    .skema-stat-item{background:var(--page-bg);border:1px solid var(--border);border-radius:var(--r-lg);padding:14px 12px;text-align:center;transition:all var(--ease)}
    .skema-stat-item:hover{border-color:var(--navy);background:var(--navy-bg)}
    .stat-card-link{cursor:pointer}
    .stat-card-link:focus-visible,.skema-stat-link:focus-visible{outline:3px solid var(--navy);outline-offset:3px}
    .skema-stat-link{display:block;color:inherit;text-decoration:none;border-radius:var(--r-lg)}
    .skema-stat-item .skema-label{font-size:11px;font-weight:700;color:var(--navy);background:var(--navy-bg);border-radius:var(--r-full);padding:3px 10px;display:inline-block;margin-bottom:8px}
    .skema-stat-item .skema-count{font-size:1.6rem;font-weight:800;color:var(--text-900);line-height:1}
    .skema-stat-item .skema-sub{font-size:11px;color:var(--text-400);margin-top:2px}
    .skema-stat-item .skema-bar{height:4px;background:var(--border);border-radius:2px;margin-top:8px;overflow:hidden}
    .skema-stat-item .skema-bar-fill{height:100%;background:var(--navy);border-radius:2px;transition:width .8s ease}
    .sidebar-accordion-body{display:none;margin:4px 0}.sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}.sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}.sidebar-accordion-toggle{cursor:pointer;user-select:none}
    .jadwal-edit-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px}
    @media(max-width:600px){.jadwal-edit-grid{grid-template-columns:1fr}}
    .dl-item{display:flex;align-items:flex-start;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)}
    .dl-item:last-child{border-bottom:none}
    .dl-label{font-size:13px;font-weight:600;color:var(--text-700);flex:1}
    .dl-date{font-size:12px;color:var(--text-400)}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Dashboard Admin</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Halo, <?php echo htmlspecialchars(explode(' ',$adminNama)[0]); ?> 👋</div>
            <div class="greeting-sub">Pantau dan kelola seluruh proposal PKM dari satu dashboard ini.</div>
          </div>
          <div class="greeting-actions">
            <a href="data-usulan.php" class="btn btn-outline-navy">Semua Proposal</a>
          </div>
        </div>

        <!-- Stat Cards -->
        <div class="stat-grid animate-up">
          <div class="stat-card"><div class="stat-icon ic-total"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $totalProposal; ?></div><div class="stat-label">Total Proposal</div></div><div class="stat-accent" style="background:var(--navy)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-draft"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntDiajukan; ?></div><div class="stat-label">Menunggu Penilaian</div></div><div class="stat-accent" style="background:var(--c-draft)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-review"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntDireview; ?></div><div class="stat-label">Sedang Direview</div></div><div class="stat-accent" style="background:var(--c-review)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-revisi"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntRevisi; ?></div><div class="stat-label">Perlu Revisi</div></div><div class="stat-accent" style="background:var(--c-revisi)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-lolos"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntLolos; ?></div><div class="stat-label">Lolos</div></div><div class="stat-accent" style="background:var(--c-lolos)"></div></div>
          <div class="stat-card"><div class="stat-icon ic-tolak"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><div class="stat-value"><?php echo $cntTolak; ?></div><div class="stat-label">Tidak Lolos</div></div><div class="stat-accent" style="background:var(--c-tolak)"></div></div>
        </div>

        <!-- Statistik Per Skema — selalu tampil semua 10 skema -->
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">📊 Statistik per Skema PKM</div>
            <span style="font-size:12px;color:var(--text-400)">Ringkasan jumlah proposal menurut skema</span>
          </div>
          <div class="card-body">
            <div class="skema-stat-grid">
              <?php foreach ($bySkema as $skNama => $cnt):
                $pct = $maxSkema > 0 ? round($cnt/$maxSkema*100) : 0;
              ?>
              <a href="data-usulan.php?skema=<?php echo urlencode($skNama); ?>#daftar" class="skema-stat-link">
              <div class="skema-stat-item">
                <div class="skema-label"><?php echo htmlspecialchars($skNama); ?></div>
                <div class="skema-count"><?php echo $cnt; ?></div>
                <div class="skema-sub">proposal</div>
                <div class="skema-bar"><div class="skema-bar-fill" style="width:<?php echo $pct; ?>%"></div></div>
              </div>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Chart Statistik Proposal per Skema -->
        <div class="card animate-up" style="margin-bottom:24px">
          <div class="card-header">
            <div class="card-title">📈 Statistik Proposal per Skema PKM</div>
            <div style="font-size:12px;color:var(--text-400)">Total: <?php echo $totalProposal; ?> proposal</div>
          </div>
          <div class="card-body">
            <div style="position:relative;height:300px;width:100%">
              <canvas id="skemaChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Info Bottom: Pengumuman + Jadwal -->
        <div class="info-bottom" id="pengumuman">

          <!-- Kelola Pengumuman -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">📢 Pengumuman</div>
              <?php if (!$isAdminPkm): ?><a href="kelolaberita.php" class="btn btn-primary btn-sm">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah
              </a><?php endif; ?>
            </div>
            <div style="padding:4px 18px 12px">
              <?php if ($pengumumanList): ?>
                <?php foreach (array_slice($pengumumanList,0,5) as $i => $ann): ?>
                <?php $colors = ['var(--navy)','var(--c-lolos)','var(--gold)','var(--c-draft)','var(--c-review)']; ?>
                <div class="ann-item">
                  <div class="ann-dot" style="background:<?php echo $colors[$i % count($colors)]; ?>"></div>
                  <div>
                    <div class="ann-date"><?php echo htmlspecialchars($ann['tanggal']); ?></div>
                    <div class="ann-title"><?php echo htmlspecialchars($ann['judul']); ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div style="font-size:13px;color:var(--text-400);text-align:center;padding:20px 0">Belum ada pengumuman.<?php if (!$isAdminPkm): ?> <a href="kelolaberita.php" style="color:var(--navy)">Tambah sekarang</a><?php endif; ?></div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Jadwal Seleksi -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">⏰ Jadwal Seleksi</div>
              <?php if (!$isAdminPkm): ?><button class="btn btn-secondary btn-sm" onclick="openModal('modalJadwal')">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Atur Jadwal
              </button><?php endif; ?>
            </div>
            <div style="padding:4px 18px 14px">
              <?php foreach ($jadwal as $j): ?>
              <div class="dl-item">
                <div class="dl-label">
                  <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;margin-right:6px;color:var(--navy);vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  <?php echo htmlspecialchars($j['label']); ?>
                </div>
                <div class="dl-date">
                  <?php if ($j['mulai']): ?>
                    <?php echo date('d M Y', strtotime($j['mulai'])); ?>
                    <?php if ($j['label'] !== 'Pengumuman Hasil' && $j['selesai'] && $j['selesai'] !== $j['mulai']): ?>
                      &nbsp;–&nbsp;<?php echo date('d M Y', strtotime($j['selesai'])); ?>
                    <?php endif; ?>
                  <?php else: ?>
                    <span style="color:var(--text-300);font-style:italic">Belum diatur</span>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <div style="padding:0 18px 14px">
              <div style="font-size:11px;color:var(--text-400);display:flex;align-items:center;gap:4px">
                <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Jadwal ini juga ditampilkan di halaman publik.
              </div>
            </div>
          </div>

        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <?php if (!$isAdminPkm): ?>
  <!-- Modal Ubah Jadwal Seleksi -->
  <div class="modal-backdrop" id="modalJadwal" style="align-items:flex-start;overflow-y:auto;padding:32px 16px">
    <div class="modal" style="max-width:560px;width:100%">
      <div class="modal-header">
        <div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div><div class="modal-title">Ubah Jadwal Seleksi</div><div class="modal-sub">Perubahan otomatis tampil di beranda publik</div></div>
      </div>
      <form method="POST" action="index.php">
        <input type="hidden" name="action" value="save_jadwal">
        <div class="modal-body" style="padding:0 20px 20px;display:flex;flex-direction:column;gap:12px">
          <?php foreach ($jadwal as $i => $j): $n = $i+1; ?>
          <div>
            <label class="form-label" style="margin-bottom:4px"><?php echo htmlspecialchars($j['label']); ?></label>
            <?php if ($j['label'] !== 'Pengumuman Hasil'): ?>
            <div style="display:flex;align-items:center;gap:6px">
              <input type="date" name="mulai_<?php echo $n; ?>" class="form-control" style="flex:1;min-width:0"
                     value="<?php echo htmlspecialchars($j['mulai']); ?>">
              <span style="color:var(--text-400);font-size:12px;white-space:nowrap;flex-shrink:0">s/d</span>
              <input type="date" name="selesai_<?php echo $n; ?>" class="form-control" style="flex:1;min-width:0"
                     value="<?php echo htmlspecialchars($j['selesai']); ?>">
            </div>
            <?php else: ?>
            <div style="display:flex;align-items:center;gap:6px">
              <input type="date" name="mulai_<?php echo $n; ?>" id="mulai_<?php echo $n; ?>" class="form-control" style="flex:1;min-width:0"
                     value="<?php echo htmlspecialchars($j['mulai']); ?>"
                     oninput="document.getElementById('selesai_<?php echo $n; ?>').value=this.value">
              <input type="hidden" name="selesai_<?php echo $n; ?>" id="selesai_<?php echo $n; ?>" value="<?php echo htmlspecialchars($j['mulai']); ?>">
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>

          <div class="info-box warning" style="margin-top:4px">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div style="font-size:12px">Jadwal disimpan ke database dan langsung tampil di beranda publik.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalJadwal')">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan &amp; Publikasi</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <?php include '_footer.php'; ?>

  <script>
    const statDestinations = [
      'data-usulan.php#daftar',
      'data-usulan.php?status=diajukan#daftar',
      'data-usulan.php?status=sedang_direview#daftar',
      'data-usulan.php?status=revisi_t2#daftar',
      'data-usulan.php?status=lolos#daftar',
      'data-usulan.php?status=tolak#daftar'
    ];

    document.querySelectorAll('.stat-grid .stat-card').forEach(function(card, index) {
      const destination = statDestinations[index];
      if (!destination) return;

      card.classList.add('stat-card-link');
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

    // Chart.js — Bar chart statistik per skema
    (function() {
      const ctx = document.getElementById('skemaChart');
      if (!ctx || typeof Chart === 'undefined') return;

      const labels = <?php echo json_encode($chartLabels); ?>;
      const values = <?php echo json_encode($chartValues); ?>;
      const colors = labels.map((_, i) => [
        '#1B3A6B','#0556AF','#3B82F6','#10B981','#F59E0B',
        '#8B5CF6','#EC4899','#EF4444','#14B8A6','#F97316'
      ][i % 10]);

      new Chart(ctx, {
        type: 'bar',
        data: {
          labels,
          datasets: [{
            label: 'Jumlah Proposal',
            data: values,
            backgroundColor: colors,
            borderRadius: 6,
            borderSkipped: false,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          onClick: function(event, elements) {
            if (!elements.length) return;
            const scheme = labels[elements[0].index];
            window.location.href = 'data-usulan.php?skema=' + encodeURIComponent(scheme) + '#daftar';
          },
          onHover: function(event, elements) {
            event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: ctx => ` ${ctx.parsed.y} proposal`
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                stepSize: 1,
                font: { size: 12 }
              },
              grid: { color: '#F1F5F9' }
            },
            x: {
              ticks: { font: { size: 11 } },
              grid: { display: false }
            }
          }
        }
      });
    })();
  </script>
</body>
</html>
