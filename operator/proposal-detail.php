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

if (isset($_GET['id'])) { $pid = (int)$_GET['id']; } else { $pid = 0; }
if ($pid <= 0) {
    header('Location: data-usulan.php');
    exit;
}

$notice = isset($_GET['notice']) ? $_GET['notice'] : '';
$noticeType = '';
$noticeMessage = '';
if ($notice == 'status_saved' || $notice == 't1_saved') {
  $noticeType = 'success';
  $noticeMessage = $notice == 'status_saved' ? 'Status proposal berhasil diperbarui.' : 'Penilaian Tahap 1 berhasil disimpan.';
} elseif ($notice == 'invalid_status') {
  $noticeType = 'warning';
  $noticeMessage = 'Status yang dipilih tidak valid.';
} elseif ($notice == 'proposal_not_found') {
  $noticeType = 'warning';
  $noticeMessage = 'Proposal tidak ditemukan.';
} elseif ($notice == 'database') {
  $noticeType = 'warning';
  $noticeMessage = 'Perubahan gagal disimpan. Silakan coba lagi.';
} elseif ($notice == 'invalid_review') {
  $noticeType = 'warning';
  $noticeMessage = 'Data penilaian tidak valid.';
}

// Handle POST simpan penilaian T1
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'simpan_penilaian_t1') {
    $currentResult = mysqli_query($conn, "SELECT sp.kode_status FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.id='$pid' LIMIT 1");
    $currentProposal = $currentResult ? mysqli_fetch_assoc($currentResult) : false;
    if (!$currentProposal || $currentProposal['kode_status'] !== 'diajukan') {
      header("Location: proposal-detail.php?id=$pid&notice=invalid_status");
      exit;
    }

    $catatan = isset($_POST['catatanAdmin']) ? mysqli_real_escape_string($conn, trim($_POST['catatanAdmin'])) : '';
    $checklist = isset($_POST['checklist']) ? $_POST['checklist'] : array();
    $total_items = isset($_POST['total_items']) ? (int)$_POST['total_items'] : 0;
    if ($total_items <= 0 || count($checklist) > $total_items) {
      header("Location: proposal-detail.php?id=$pid&notice=invalid_review");
      exit;
    }
    $checked_count = count($checklist);
    $skor = $total_items > 0 ? round(($checked_count / $total_items) * 100) : 0;

    // Aturan final: semua proposal otomatis lolos T1, namun admin tetap bisa
    // menuliskan catatan apabila checklist belum lengkap agar mahasiswa tahu poin mana yang belum terpenuhi.
    $ns = 'lolos_t1';
    $ns_esc = mysqli_real_escape_string($conn, $ns);
    $q_s = "SELECT id FROM status_proposal WHERE kode_status='$ns_esc' LIMIT 1";
    $h_s = mysqli_query($conn, $q_s);
    $r_s = mysqli_fetch_assoc($h_s);
    if (!$r_s) {
      header("Location: proposal-detail.php?id=$pid&notice=database");
      exit;
    }

    $sid = (int)$r_s['id'];
    
    $adminId = $_SESSION['user']['id'];
    $json = mysqli_real_escape_string($conn, json_encode($checklist));
    
    mysqli_begin_transaction($conn);
    $berhasil = mysqli_query($conn, "UPDATE proposal SET id_status='$sid' WHERE id='$pid'");

    $q_cek = "SELECT id FROM penilaian_t1 WHERE id_proposal='$pid'";
    $h_cek = mysqli_query($conn, $q_cek);
    if (!$h_cek) {
      $berhasil = false;
    } elseif (mysqli_num_rows($h_cek) > 0) {
      $berhasil = $berhasil && mysqli_query($conn, "UPDATE penilaian_t1 SET skor='$skor', catatan='$catatan', checklist_json='$json', id_admin='$adminId', tanggal=NOW() WHERE id_proposal='$pid'");
    } else {
      $berhasil = $berhasil && mysqli_query($conn, "INSERT INTO penilaian_t1 (id_proposal, id_admin, skor, catatan, checklist_json, tanggal) VALUES ('$pid', '$adminId', '$skor', '$catatan', '$json', NOW())");
    }

    if ($berhasil) {
      mysqli_commit($conn);
      header("Location: proposal-detail.php?id=$pid&notice=t1_saved");
    } else {
      mysqli_rollback($conn);
      header("Location: proposal-detail.php?id=$pid&notice=database");
    }
    exit;
}

// Query proposal
$q_p = "SELECT p.*, sk.nama_skema AS skema, sp.kode_status AS status,
            m.nama AS mhs_nama, m.nim AS mhs_nim, m.email AS mhs_email,
            d.nama_lengkap AS reviewer_nama, d.nuptk AS reviewer_nuptk
     FROM proposal p
     JOIN status_proposal sp ON sp.id = p.id_status
     JOIN skema_pkm sk ON sk.id = p.id_skema
     JOIN mahasiswa m ON m.nim = p.nim_pengusul
     LEFT JOIN dosen d ON d.nuptk = p.nuptk_reviewer
     WHERE p.id = '$pid' LIMIT 1";
$h_p = mysqli_query($conn, $q_p);
$p = mysqli_fetch_assoc($h_p);

if (!$p) {
    header('Location: data-usulan.php');
    exit;
}

// Anggota
$q_m = "SELECT dk.id, dk.id_proposal, dk.nim_anggota AS nim, dk.peran, dk.nama_lengkap, dk.id_prodi, dk.kontak, dk.urutan, pr.nama AS prodi, pr.fakultas
     FROM detail_kelompok dk
     LEFT JOIN prodi pr ON pr.id = dk.id_prodi
     WHERE dk.id_proposal='$pid' ORDER BY dk.urutan, dk.id";
$h_m = mysqli_query($conn, $q_m);
$anggota = array();
if ($h_m) {
    while ($b = mysqli_fetch_assoc($h_m)) {
        $anggota[] = $b;
    }
}

// Reviews
$q_r = "SELECT r.*, d.nama_lengkap AS rv_nama 
        FROM review_proposal r 
        LEFT JOIN dosen d ON d.nuptk=r.nuptk_dosen 
        WHERE r.id_proposal='$pid' 
        ORDER BY r.tanggal_review DESC, r.id DESC";
$h_r = mysqli_query($conn, $q_r);
$reviews = array();
if ($h_r) {
    while ($b = mysqli_fetch_assoc($h_r)) {
        $reviews[] = $b;
    }
}

$STATUS = array(
    'diajukan'    => array('icon'=>'📤','bg'=>'#EFF6FF','label'=>'Menunggu Seleksi Tahap 1','desc'=>'Proposal telah diajukan. Silakan periksa dan beri keputusan.'),
    'lolos_t1'    => array('icon'=>'✅','bg'=>'#D1FAE5','label'=>'Lolos Tahap 1 ✅','desc'=>'Lolos pemeriksaan administrasi dan siap dinilai oleh dosen reviewer.'),
    'tolak'       => array('icon'=>'❌','bg'=>'#FEE2E2','label'=>'Tidak Lolos ❌','desc'=>'Tidak lolos seleksi.'),
    'direview_t2' => array('icon'=>'🔍','bg'=>'#FEF3C7','label'=>'Sedang Dinilai (Tahap 2)','desc'=>'Dosen reviewer sedang menilai isi proposal.'),
    'revisi_t2'   => array('icon'=>'🔄','bg'=>'#EDE9FE','label'=>'Perlu Revisi (Tahap 2)','desc'=>'Proposal perlu diperbaiki sesuai catatan reviewer. Menunggu mahasiswa mengunggah hasil revisi.'),
    'review_t3'   => array('icon'=>'⚖️','bg'=>'#FEF3C7','label'=>'Penilaian Akhir (Tahap 3)','desc'=>'Dosen reviewer sedang melakukan penilaian akhir.'),
    'lolos'       => array('icon'=>'🏆','bg'=>'#D1FAE5','label'=>'Lolos Seleksi Internal 🏆','desc'=>'Proposal lolos seleksi internal.'),
    'draft'       => array('icon'=>'📝','bg'=>'#F1F5F9','label'=>'Draft','desc'=>'Proposal belum diajukan.')
);

if (isset($STATUS[$p['status']])) {
    $sc = $STATUS[$p['status']];
} else {
    $sc = $STATUS['draft'];
}

// Cek apakah sudah ada penilaian t1 sebelumnya
$q_t1 = "SELECT * FROM penilaian_t1 WHERE id_proposal='$pid' LIMIT 1";
$h_t1 = mysqli_query($conn, $q_t1);
$penilaian_t1 = mysqli_fetch_assoc($h_t1);
$saved_checklist = array();
if ($penilaian_t1 && $penilaian_t1['checklist_json']) {
    $saved_checklist = json_decode($penilaian_t1['checklist_json'], true);
    if (!is_array($saved_checklist)) $saved_checklist = array();
}

// Normalisasi legacy data: proposal dengan penilaian T1 lama yang pernah tersimpan
// sebagai 'tolak' tetap harus ditampilkan seperti 'lolos_t1' karena aturan final
// T1 otomatis lolos dan hanya menyimpan checklist + catatan.
$effectiveStatus = $p['status'];
if ($penilaian_t1 && in_array($effectiveStatus, array('diajukan', 'tolak'), true)) {
    $effectiveStatus = 'lolos_t1';
}

$colors = array('#0556AF','#10B981','#F59E0B','#8B5CF6','#EF4444');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Detail Proposal — Admin PKM Center</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .proposal-detail-grid{width:100%;min-width:0}
    .proposal-detail-grid>*{min-width:0;max-width:100%}
    .proposal-detail-grid .card{min-width:0;max-width:100%}
    #detailLayout{gap:10px}
    .proposal-detail-grid .card{margin-bottom:0}
    .detail-row{display:flex;min-width:0;padding:14px 0;border-bottom:1px solid var(--clr-gray-100,#F1F5F9);gap:20px}
    .detail-row:last-child{border-bottom:none}
    .detail-label{font-size:12.5px;color:var(--clr-gray-400,#9CA3AF);font-weight:600;min-width:160px;flex-shrink:0;text-transform:uppercase;letter-spacing:.04em}
    .detail-value{font-size:14px;color:var(--clr-gray-800,#1F2937);font-weight:500;min-width:0;overflow-wrap:anywhere}
    .member-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--clr-gray-100)}
    .member-row:last-child{border-bottom:none}
    .member-avatar{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#fff;flex-shrink:0}
    .member-contact{margin-top:8px}
    .wa-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,.10);color:#047857;border:1px solid rgba(16,185,129,.18);border-radius:999px;padding:5px 9px;font-size:11.5px;font-weight:700;text-decoration:none;transition:all .2s ease}
    .wa-badge:hover{background:rgba(16,185,129,.16)}
    .checklist-item{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--clr-gray-100);cursor:pointer}
    .checklist-item:last-child{border-bottom:none}
    .checklist-item input[type="checkbox"]{display:none}
    .check-box{width:20px;height:20px;border-radius:5px;flex-shrink:0;border:2px solid #CBD5E1;display:flex;align-items:center;justify-content:center;transition:all .2s;margin-top:1px}
    .checklist-item input:checked~.check-box{background:#10b981;border-color:#10b981}
    .check-box svg{display:none}
    .checklist-item input:checked~.check-box svg{display:block}
    .check-label{font-size:13px;color:var(--clr-gray-700,#374151);line-height:1.5}
    .checklist-item input:checked~.check-label{color:var(--clr-gray-700,#374151)}
    .item-status{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;font-size:11px;font-weight:800;margin-right:8px;flex-shrink:0;visibility:hidden}
    .item-status.true{background:rgba(16,185,129,.12);color:#047857;visibility:visible}
    .item-status.false{background:transparent;color:transparent;visibility:hidden}
    .checklist-result-grid{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}
    .checklist-result-item{display:flex;align-items:center;gap:8px;min-width:220px;max-width:100%;flex:1 1 220px;padding:10px 12px;border:1px solid var(--clr-gray-200,#E5E7EB);border-radius:10px;background:rgba(248,250,252,.9)}
    .checklist-result-item .status-mark{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;font-weight:800;font-size:11px;flex-shrink:0}
    .checklist-result-item .status-mark.ok{background:rgba(16,185,129,.12);color:#047857}
    .checklist-result-item .status-mark.no{background:rgba(239,68,68,.12);color:#B91C1C}
    .checklist-result-item .status-text{font-size:12.8px;line-height:1.45;color:var(--clr-gray-700,#374151)}
    .sidebar-accordion-body{display:none;margin:4px 0}
    .sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}
    .sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}
    .sidebar-accordion-toggle{cursor:pointer;user-select:none}
    @media (max-width:640px){.detail-row{display:block}.detail-label{min-width:0;margin-bottom:5px}}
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
            <a href="data-usulan.php">Data Usulan</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current"><?php echo htmlspecialchars(mb_substr($p['judul'],0,40)); ?>...</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Administrator</span></div>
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
        <!-- Status Hero -->
        <div class="status-hero animate-fadein" style="display:flex;align-items:center;gap:16px;background:var(--page-bg,#F8FAFC);border-radius:12px;padding:20px;margin-bottom:10px">
          <div style="width:56px;height:56px;border-radius:12px;background:<?php echo $sc['bg']; ?>;display:flex;align-items:center;justify-content:center;font-size:28px;flex-shrink:0"><?php echo $sc['icon']; ?></div>
          <div style="flex:1">
            <div style="font-size:12px;font-weight:700;color:var(--clr-gray-400);text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px">Status Proposal</div>
            <div style="font-size:20px;font-weight:800;color:var(--clr-gray-900,#111827);margin-bottom:4px"><?php echo $sc['label']; ?></div>
            <div style="font-size:13px;color:var(--clr-gray-500,#6B7280)"><?php echo $sc['desc']; ?></div>
          </div>
        </div>

        <div class="proposal-detail-grid" id="detailLayout">
          <!-- LEFT -->
          <div style="display:flex;flex-direction:column;gap:10px">
            <!-- Info Proposal -->
            <div class="card proposal-detail-card animate-fadein">
              <div class="card-header"><div class="card-title">📋 Informasi Proposal</div></div>
              <div class="card-body">
                <div class="detail-row"><div class="detail-label">Judul</div><div class="detail-value"><?php echo htmlspecialchars($p['judul']); ?></div></div>
                <div class="detail-row"><div class="detail-label">Skema PKM</div><div class="detail-value"><span style="background:rgba(5,86,175,.1);color:#0556AF;font-weight:700;padding:3px 12px;border-radius:99px"><?php echo htmlspecialchars($p['skema']); ?></span></div></div>
                <div class="detail-row"><div class="detail-label">Mahasiswa</div><div class="detail-value"><?php echo htmlspecialchars($p['mhs_nama']); ?> <span style="color:var(--clr-gray-400)">(<?php echo htmlspecialchars($p['mhs_nim']); ?>)</span></div></div>
                <div class="detail-row"><div class="detail-label">Dosen Pembimbing</div><div class="detail-value"><?php if (isset($p['nama_dosen_pembimbing']) && $p['nama_dosen_pembimbing'] != '') { echo htmlspecialchars($p['nama_dosen_pembimbing']); } else { echo '—'; } ?><?php if ($p['nuptk_dosen_pembimbing']): ?><br><span style="font-size:12px;color:var(--clr-gray-500)">NUPTK: <?php echo htmlspecialchars($p['nuptk_dosen_pembimbing']); ?></span><?php endif; ?></div></div>
                <div class="detail-row"><div class="detail-label">Tanggal Pengajuan</div><div class="detail-value"><?php echo $p['tanggal_pengajuan'] ? date('d M Y', strtotime($p['tanggal_pengajuan'])) : '—'; ?></div></div>
                <div class="detail-row"><div class="detail-label">Abstrak</div><div class="detail-value" style="color:var(--clr-gray-600,#4B5563);font-style:italic;line-height:1.7"><?php if (isset($p['abstrak']) && $p['abstrak'] != '') { echo htmlspecialchars($p['abstrak']); } else { echo 'Belum diisi.'; } ?></div></div>
              </div>
            </div>

            <!-- Berkas -->
            <div class="card proposal-detail-card animate-fadein">
              <div class="card-header"><div class="card-title">📎 Berkas Proposal</div></div>
              <div class="card-body">
                <div style="display:flex;align-items:center;gap:14px;padding:14px;background:rgba(5,86,175,.06);border-radius:10px">
                  <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="var(--clr-primary,#0556AF)"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                  <div style="flex:1;min-width:0">
                    <div style="font-size:12px;font-weight:700;color:var(--clr-primary,#0556AF);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo $p['link_gdrive'] ? htmlspecialchars($p['link_gdrive']) : 'Belum ada tautan'; ?></div>
                    <div style="font-size:11px;color:var(--clr-gray-500)">Dokumen Proposal PKM</div>
                  </div>
                  <?php if ($p['link_gdrive']): ?>
                  <a href="<?php echo htmlspecialchars($p['link_gdrive']); ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Buka Link
                  </a>
                  <?php endif; ?>
                </div>
                <?php
                $ketentuanUmum = array(
                  'Proposal diawali dari DAFTAR ISI (tidak boleh ada Halaman Sampul dan Halaman Pengesahan)',
                  'Nomor halaman sebelum Bab 1 Pendahuluan menggunakan huruf (i,ii,...) di sudut KANAN BAWAH',
                  'Nomor halaman inti (Bab 1 - Lampiran) menggunakan angka (1,2,3,...) di sudut KANAN ATAS. Bab 1 - Daftar pustaka maksimal 10 halaman.',
                  'Nama lengkap/NIM/Angkatan Keanggotaan tim disarankan minimal dari dua angkatan yang berbeda (tidak wajib)',
                  'Font Times New Roman, 12',
                  'Judul maksimal 20 kata',
                  'Tim terdiri atas 3-5 mahasiswa (termasuk ketua tim)',
                  'Ukuran kertas A-4 dengan margin kiri 4 cm, kanan 3 cm, atas 3 cm, dan bawah 3 cm',
                  'Penulisan subbab sebelah kiri dalam 1 baris',
                  'Link apapun TIDAK BOLEH berwarna biru dan ada underline'
                );

                $daftarPustaka = 'DAFTAR PUSTAKA (Ditulis menggunakan Harvard Style. Pustaka yang dikutip pada bagian inti harus tercantum pada DAFTAR PUSTAKA, demikian pula sebaliknya. Spasi 1. Dibuat dengan mendeley)';
                $lampiranDasar = array(
                  'Lampiran 1. Biodata Ketua, Anggota, dan dosen (Format sesuai Pedoman PKM tahun 2026, ditandatangani basah dan lengkap)',
                  'Lampiran 2. Justifikasi anggaran kegiatan sesuai template dan total biaya sama dengan RAB pada Bab 4',
                  'Lampiran 3. Susunan tim pengusul dan pembagian tugas sesuai template',
                  'Lampiran 4. Surat Pernyataan Ketua Tim Pengusul sesuai template, tanda tangan basah, bermeterai 10 ribu'
                );

                $CHECKLISTS = array(
                  'PKM-PM' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat, Luaran',
                      '2. GAMBARAN UMUM MASYARAKAT MITRA : Profil masyarakat mitra, ketepatan solusi bagi masyarakat',
                      '3. METODE PELAKSANAAN : Perencanaan, pelaksanaan, monitoring dan evaluasi, keberlanjutan program',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya, jadwal kegiatan',
                      $daftarPustaka,
                      'Lampiran 5. Surat pernyataan kesediaan bekerjasama dari mitra sesuai template dan tanda tangan basah'
                    )
                  ),
                  'PKM-VGK' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat, Luaran',
                      '2. GAGASAN',
                      '3. SKENARIO KONTEN : Sinopsis, rancangan treatment, rancangan naskah skenario',
                      '4. METODE PELAKSANAAN : Waktu dan lokasi pelaksanaan, perangkat keras dan lunak, tahapan produksi dan pasca produksi',
                      '5. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya, jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => $lampiranDasar
                  ),
                  'PKM-KC' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, gagasan karsa cipta, kemutakhiran IPTEK yang diadopsi, potensi program, luaran PKM',
                      '2. TINJAUAN PUSTAKA : Subbab sesuai topik proposal',
                      '3. TAHAPAN PELAKSANAAN : Alat dan bahan, tahap pelaksanaan',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => array_merge($lampiranDasar, array('Lampiran 5. Gambaran teknologi yang akan dikembangkan'))
                  ),
                  'PKM-PI' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan dan manfaat, solusi yang ditawarkan, luaran PKM-PI',
                      '2. TINJAUAN PUSTAKA : Subbab sesuai topik proposal',
                      '3. TAHAP PELAKSANAAN : Perencanaan, rancangan IPTEK',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => array_merge($lampiranDasar, array(
                      'Lampiran 5. Surat Pernyataan Kesediaan Bekerjasama dari Mitra (tanda tangan basah)',
                      'Lampiran 6. Gambaran IPTEK yang akan diterapkan',
                      'Lampiran 7. Denah detail lokasi mitra program'
                    ))
                  ),
                  'PKM-K' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, spesifikasi dan keunggulan produk, luaran PKM-K',
                      '2. GAMBARAN UMUM RENCANA USAHA : Potensi sumber daya, peluang pasar, analisis ekonomi, potensi keberlanjutan usaha',
                      '3. METODE PELAKSANAAN : Alat dan bahan, persiapan, produksi, pengemasan, pemasaran',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => $lampiranDasar
                  ),
                  'PKM-RSH' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan riset, manfaat dan kontribusi penelitian, temuan yang ditargetkan, luaran PKM-RSH',
                      '2. TINJAUAN PUSTAKA : Subbab sesuai topik riset',
                      '3. METODE RISET : Lokasi riset, desain riset, tahapan riset, objek atau variabel dan indikator, sumber dan teknik pengumpulan data, teknik analisis data, dan penyimpulan hasil riset',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka,
                      'Bagi yang menggunakan metode survei wajib melampirkan kuesioner lengkap di lampiran'
                    ),
                    'lampiran' => $lampiranDasar
                  ),
                  'PKM-GFT' => array(
                    'ketentuanUmum' => array_merge($ketentuanUmum, array('Bab 1 - Daftar pustaka sebanyak 8-15 halaman')),
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, Tujuan, Manfaat',
                      '2. GAGASAN : Pemicu gagasan, tawaran solusi, pihak yang dipertimbangkan untuk terlibat, langkah strategis realisasi gagasan',
                      '3. KESIMPULAN',
                      $daftarPustaka
                    ),
                    'lampiran' => array_slice($lampiranDasar, 0, 1)
                  ),
                  'PKM-KI' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, tujuan, manfaat program, luaran PKM-KI',
                      '2. TINJAUAN PUSTAKA : Subbab sesuai topik karya inovatif',
                      '3. TAHAP PELAKSANAAN : Waktu pelaksanaan, rancangan IPTEK, proses fabrikasi, keunggulan dan kemanfaatan karya inovatif',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => array_merge($lampiranDasar, array('Lampiran 5. Gambaran konsep karya inovatif yang akan dihasilkan'))
                  ),
                  'PKM-RE' => array(
                    'ketentuanUmum' => $ketentuanUmum,
                    'sistematikaIsi' => array(
                      '1. PENDAHULUAN : Latar belakang, rumusan masalah, tujuan riset, urgensi riset, manfaat dan kontribusi riset terhadap ilmu pengetahuan, luaran PKM-RE',
                      '2. TINJAUAN PUSTAKA : Subbab sesuai topik riset',
                      '3. TAHAP PELAKSANAAN : Waktu dan tempat riset, alat dan bahan, variabel dan desain riset, tahapan dan prosedur riset, cara analisis data',
                      '4. BIAYA DAN JADWAL KEGIATAN : Anggaran biaya dan jadwal kegiatan',
                      $daftarPustaka
                    ),
                    'lampiran' => $lampiranDasar
                  ),
                  'PKM-AI' => array(
                    'ketentuanUmum' => array(
                      'Proposal tanpa DAFTAR ISI, Halaman Sampul, dan Halaman Pengesahan; langsung pada judul, penulis, dan abstrak',
                      'Nomor halaman menggunakan angka (1,2,3,...) di sudut KANAN ATAS. Pendahuluan - Daftar pustaka maksimal 15 halaman',
                      'Nama lengkap/NIM/Angkatan Keanggotaan tim disarankan minimal dari dua angkatan yang berbeda (tidak wajib)',
                      'Font Times New Roman, 12',
                      'Judul maksimal 20 kata, huruf kapital, menonjolkan kata kunci kegiatan ilmiah dan hasil utama, serta menghindari singkatan',
                      'Tim terdiri atas 3-5 mahasiswa (termasuk ketua tim)',
                      'Ukuran kertas A-4 dengan margin kiri 4 cm, kanan 3 cm, atas 3 cm, dan bawah 3 cm',
                      'Penulisan subbab sebelah kiri dalam 1 baris',
                      'Link apapun TIDAK BOLEH berwarna biru dan ada underline'
                    ),
                    'sistematikaIsi' => array(
                      'ABSTRAK',
                      'PENDAHULUAN',
                      'METODE',
                      'HASIL DAN PEMBAHASAN',
                      'KESIMPULAN',
                      'UCAPAN TERIMA KASIH DAN KONTRIBUSI PENULIS',
                      $daftarPustaka
                    ),
                    'lampiran' => array(
                      'Lampiran 1. Biodata Ketua, Anggota, dan dosen sesuai Pedoman PKM tahun 2026, ditandatangani basah dan lengkap',
                      'Lampiran 2. Kontribusi Ketua, Anggota, dan Dosen Pendamping',
                      'Lampiran 3. Surat Pernyataan Ketua Tim Pengusul sesuai template, tanda tangan basah, bermeterai 10 ribu',
                      'Lampiran 4. Surat Pernyataan Sumber Tulisan',
                      'Lampiran 5. Hasil pengecekan plagiasi dengan indeks similaritas maksimal 25%'
                    )
                  )
                );

                $CHECKLISTS['default'] = $CHECKLISTS['PKM-RE'];
                $skemaKey  = 'default';
                if (array_key_exists($p['skema'], $CHECKLISTS)) {
                    $skemaKey = $p['skema'];
                }
                $ckl       = $CHECKLISTS[$skemaKey];
                $allChecklistItems = array_merge($ckl['ketentuanUmum'], $ckl['sistematikaIsi'], isset($ckl['lampiran']) ? $ckl['lampiran'] : array());
                $totalItems = count($allChecklistItems);
                $ckIdx = 0;
                ?>

                <?php if ($effectiveStatus === 'diajukan'): ?>
                <div style="margin-top:16px" id="seleksiPanel">
                  <form method="POST" action="">
                  <input type="hidden" name="action" value="simpan_penilaian_t1">
                  <input type="hidden" name="total_items" value="<?php echo $totalItems; ?>">
                  <div style="padding:14px;border:1.5px solid #BFDBFE;border-radius:10px;background:#EFF6FF;margin-bottom:12px">
                                    <div style="font-size:12.5px;font-weight:700;color:#1E40AF;margin-bottom:4px">📋 Pemeriksaan Administrasi — <?php echo htmlspecialchars($p['skema']); ?></div>
                                    <p style="font-size:12.5px;color:#1E3A8A;margin:0">Centang setiap persyaratan yang sudah terpenuhi. Proposal tetap lolos Tahap 1, tetapi catatan dapat diberikan jika masih ada persyaratan yang belum lengkap.</p>
                  </div>

                  <div style="font-weight:700;font-size:13.5px;color:var(--clr-primary,#0556AF);margin-bottom:10px">Ketentuan Umum</div>
                  <div id="checklistContainer">
                    <?php foreach ($ckl['ketentuanUmum'] as $item): ?>
                    <?php $isChecked = in_array($item, $saved_checklist, true); ?>
                    <label class="checklist-item" for="ck<?php echo $ckIdx; ?>">
                      <input type="checkbox" name="checklist[]" value="<?php echo htmlspecialchars($item); ?>" id="ck<?php echo $ckIdx++; ?>" onchange="updateChecklistProgress()" <?php echo $isChecked ? 'checked' : ''; ?>>
                      <div class="check-box"><svg fill="none" viewBox="0 0 24 24" stroke="white" width="12" height="12"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></div>
                      <span class="check-label"><span class="item-status <?php echo $isChecked ? 'true' : 'false'; ?>"><?php echo $isChecked ? '✓' : ''; ?></span><?php echo htmlspecialchars($item); ?></span>
                    </label>
                    <?php endforeach; ?>

                    <div style="font-weight:700;font-size:13.5px;color:var(--clr-primary,#0556AF);margin:16px 0 10px">Sistematika Isi</div>
                    <?php foreach ($ckl['sistematikaIsi'] as $item): ?>
                    <?php $isChecked = in_array($item, $saved_checklist, true); ?>
                    <label class="checklist-item" for="ck<?php echo $ckIdx; ?>">
                      <input type="checkbox" name="checklist[]" value="<?php echo htmlspecialchars($item); ?>" id="ck<?php echo $ckIdx++; ?>" onchange="updateChecklistProgress()" <?php echo $isChecked ? 'checked' : ''; ?>>
                      <div class="check-box"><svg fill="none" viewBox="0 0 24 24" stroke="white" width="12" height="12"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></div>
                      <span class="check-label"><span class="item-status <?php echo $isChecked ? 'true' : 'false'; ?>"><?php echo $isChecked ? '✓' : ''; ?></span><?php echo htmlspecialchars($item); ?></span>
                    </label>
                    <?php endforeach; ?>

                    <?php if (isset($ckl['lampiran'])): ?>
                    <div style="font-weight:700;font-size:13.5px;color:var(--clr-primary,#0556AF);margin:16px 0 10px">Lampiran</div>
                    <?php foreach ($ckl['lampiran'] as $item): ?>
                    <?php $isChecked = in_array($item, $saved_checklist, true); ?>
                    <label class="checklist-item" for="ck<?php echo $ckIdx; ?>">
                      <input type="checkbox" name="checklist[]" value="<?php echo htmlspecialchars($item); ?>" id="ck<?php echo $ckIdx++; ?>" onchange="updateChecklistProgress()" <?php echo $isChecked ? 'checked' : ''; ?>>
                      <div class="check-box"><svg fill="none" viewBox="0 0 24 24" stroke="white" width="12" height="12"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></div>
                      <span class="check-label"><span class="item-status <?php echo $isChecked ? 'true' : 'false'; ?>"><?php echo $isChecked ? '✓' : ' '; ?></span><?php echo htmlspecialchars($item); ?></span>
                    </label>
                    <?php endforeach; ?>
                    <?php endif; ?>
                  </div>

                  <div style="margin-top:20px;margin-bottom:16px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                      <div style="font-size:12px;font-weight:700;color:var(--clr-gray-600)" id="checklistProgress">0 / <?php echo $totalItems; ?> poin selesai (0%)</div>
                      <div id="rekomendasi" style="font-size:11.5px;font-weight:700"></div>
                    </div>
                    <div style="height:8px;background:var(--clr-gray-100,#F3F4F6);border-radius:4px;overflow:hidden">
                      <div id="progressFill" style="height:100%;width:0%;background:#10b981;transition:all .3s ease;border-radius:4px"></div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="form-label">Catatan untuk Mahasiswa (opsional)</label>
                    <textarea name="catatanAdmin" id="catatanAdmin" class="form-control" rows="3" placeholder="Tuliskan persyaratan yang perlu dilengkapi atau diperhatikan mahasiswa..."><?php if ($penilaian_t1) echo htmlspecialchars($penilaian_t1['catatan']); ?></textarea>
                  </div>

                  <div style="display:flex;gap:8px;margin-top:14px">
                    <button type="submit" id="btnSimpanPenilaian" class="btn btn-primary" style="width:100%" onclick="return confirm('Simpan hasil pemeriksaan dan catatan untuk mahasiswa? Proposal akan masuk ke status Lolos Tahap 1.')">💾 Simpan Hasil Pemeriksaan</button>
                  </div>
                  </form>
                </div>
                <?php elseif ($penilaian_t1): ?>
                <div style="margin-top:16px" class="card proposal-detail-card animate-fadein">
                  <div class="card-header"><div class="card-title">📋 Hasil Checklist Administrasi</div></div>
                  <div class="card-body">
                    <div style="font-size:12px;font-weight:700;color:var(--clr-gray-500);margin-bottom:8px">Poin checklist administrasi</div>
                    <?php foreach ($allChecklistItems as $item): ?>
                      <?php $isChecked = in_array($item, $saved_checklist, true); ?>
                      <div style="display:flex;gap:8px;padding:7px 0;border-bottom:1px solid var(--clr-gray-100);font-size:13px;color:var(--clr-gray-700)">
                        <span style="color:<?php echo $isChecked ? '#10B981' : '#DC2626'; ?>;font-weight:800"><?php echo $isChecked ? '✓' : '✕'; ?></span>
                        <span><?php echo htmlspecialchars($item); ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <?php endif; ?>
                <?php if ($effectiveStatus === 'lolos_t1'): ?>
                <div style="margin-top:12px;background:#D1FAE5;border-radius:8px;padding:12px 14px">
                  <div style="font-size:13px;color:#065F46">✅ Lolos Tahap 1. <a href="assign-reviewer.php" style="color:#047857;font-weight:700">Tugaskan reviewer →</a></div>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- RIGHT -->
          <div style="display:flex;flex-direction:column;gap:10px">
            <!-- Anggota Tim -->
            <div class="card proposal-detail-card animate-fadein">
              <div class="card-header">
                <div class="card-title">👥 Anggota Tim</div>
                <?php if ($p['nama_kelompok']): ?>
                <span style="font-size:12px;font-weight:600;color:var(--clr-primary,#0556AF);background:rgba(5,86,175,.1);padding:3px 10px;border-radius:99px">Tim <?php echo htmlspecialchars($p['nama_kelompok']); ?></span>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <?php foreach ($anggota as $i => $m): ?>
                <?php
                  if (isset($m['nama_lengkap']) && $m['nama_lengkap'] != '') {
                      $nama = htmlspecialchars($m['nama_lengkap']);
                  } else {
                      $nama = '—';
                  }
                  
                  // Generate Initials procedurally
                  $parts = explode(' ', isset($m['nama_lengkap']) ? $m['nama_lengkap'] : '?');
                  $initials = '';
                  foreach ($parts as $part) {
                      if ($part != '') {
                          $initials = $initials . $part[0];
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
                <div class="member-row">
                  <div class="member-avatar" style="background:<?php echo $color; ?>"><?php echo $init; ?></div>
                  <div style="flex:1">
                    <div style="font-size:13px;font-weight:600">
                      <?php echo $nama; ?>
                      <?php if ($m['peran']==='ketua'): ?><span style="background:#EFF6FF;color:#3B82F6;font-size:10px;font-weight:700;padding:1px 7px;border-radius:99px;margin-left:4px">KETUA</span><?php endif; ?>
                    </div>
                    <div style="font-size:12px;color:var(--clr-gray-400)"><?php if (isset($m['nim'])) { echo htmlspecialchars($m['nim']); } else { echo '—'; } ?> · <?php if (isset($m['prodi'])) { echo htmlspecialchars($m['prodi']); } else { echo '—'; } ?></div>
                    <?php if ($m['peran'] === 'ketua' && $waLink !== ''): ?>
                    <div class="member-contact">
                      <a href="<?php echo htmlspecialchars($waLink); ?>" target="_blank" rel="noopener" class="wa-badge">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 12.24c0 4.38-3.57 7.94-7.98 7.94-1.41 0-2.76-.36-3.93-1l-4.31 1.26 1.38-4.11A7.8 7.8 0 013.75 12.24c0-4.41 3.56-7.98 7.98-7.98s7.52 3.57 7.52 7.98zm-8.34 3.53c2.54 0 3.96-1.24 4.09-1.33-.05-.01-1.57-.76-1.57-2.41 0-1.34 1.1-2.07 1.17-2.12-.64-1.47-1.63-1.72-1.7-1.75-.72-.49-1.72-.58-2.52-.23-1.08.48-1.7 1.59-1.7 3.28 0 1.68.9 2.53 1.65 2.97-.13.15-1.82 1.08-3.32 1.06-.03.08-.05.16-.05.24 0 1.28 1.2 2.02 1.27 2.06.48.23 1.04.37 1.7.37z"/></svg>
                        <?php echo htmlspecialchars($waRaw); ?>
                      </a>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($anggota)): ?><p style="font-size:13px;color:var(--clr-gray-400)">Belum ada data anggota.</p><?php endif; ?>
              </div>
            </div>

            <!-- Catatan Reviewer -->
            <?php if ($reviews): ?>
            <div class="card proposal-detail-card animate-fadein">
              <div class="card-header"><div class="card-title">💬 Catatan Reviewer</div></div>
              <div class="card-body">
                <?php foreach ($reviews as $rv): ?>
                <div style="padding:12px 0;border-bottom:1px solid var(--clr-gray-100)">
                  <div style="font-size:11px;color:var(--clr-gray-400);margin-bottom:4px"><?php echo $rv['tanggal_review'] ? date('d M Y H:i',strtotime($rv['tanggal_review'])) : '—'; ?> · Tahap <?php echo $rv['tahap']; ?></div>
                  <div style="font-size:12.5px;font-weight:700;color:var(--clr-primary,#0556AF);margin-bottom:4px">👨‍🏫 <?php if (isset($rv['rv_nama']) && $rv['rv_nama'] != '') { echo htmlspecialchars($rv['rv_nama']); } else { echo 'Reviewer'; } ?></div>
                  <?php if ($rv['catatan']): ?>
                  <div style="font-size:13px;font-style:italic;background:var(--page-bg,#F8FAFC);padding:10px;border-radius:8px;border-left:3px solid var(--gold,#F59E0B)">"<?php echo htmlspecialchars($rv['catatan']); ?>"</div>
                  <?php endif; ?>
                  <?php if ($rv['keputusan']): ?>
                  <div style="margin-top:6px;font-size:12px;font-weight:700;color:<?php if ($rv['keputusan'] == 'lolos') { echo '#10B981'; } else { echo '#EF4444'; } ?>">Keputusan: <?php echo strtoupper($rv['keputusan']); ?></div>
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>

            <!-- Reviewer -->
            <div class="card proposal-detail-card animate-fadein">
              <div class="card-header"><div class="card-title">👨‍🏫 Reviewer</div></div>
              <div class="card-body">
                <?php if ($p['reviewer_nama']): ?>
                <div style="display:flex;align-items:center;gap:12px">
                  <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($p['reviewer_nama']); ?>&background=0556AF&color=fff&size=64" style="width:44px;height:44px;border-radius:50%">
                  <div><div style="font-weight:700;font-size:14px"><?php echo htmlspecialchars($p['reviewer_nama']); ?></div><div style="font-size:12px;color:var(--clr-gray-500)"><?php if (isset($p['reviewer_nuptk'])) { echo htmlspecialchars($p['reviewer_nuptk']); } ?></div></div>
                </div>
                <?php else: ?>
                <p style="font-size:13px;color:var(--clr-gray-400);text-align:center;padding:20px">Belum ada reviewer.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <?php include '_footer.php'; ?>
  <script>
    const layout = document.getElementById('detailLayout');
    function checkLayout(){if(layout)layout.style.gridTemplateColumns='1fr';}
    checkLayout(); window.addEventListener('resize',checkLayout);

    /* ── Checklist Progress ─────────────────────────── */
    function updateChecklistProgress() {
      const all     = document.querySelectorAll('#checklistContainer input[type="checkbox"]');
      const checked = document.querySelectorAll('#checklistContainer input[type="checkbox"]:checked');
      if (!all.length) return;

      const total   = all.length;
      const done    = checked.length;
      const pct     = Math.round((done / total) * 100);

      const progressEl = document.getElementById('checklistProgress');
      const fillEl     = document.getElementById('progressFill');
      const rekEl      = document.getElementById('rekomendasi');

      if (progressEl) progressEl.textContent = `${done} / ${total} poin selesai (${pct}%)`;

      if (fillEl) {
        fillEl.style.width = pct + '%';
        fillEl.style.background = '#10b981';
      }

      if (rekEl) {
        rekEl.textContent = 'ℹ️ Informasi checklist administrasi';
        rekEl.style.color = '#0F766E';
      }
    }

    document.addEventListener('DOMContentLoaded', updateChecklistProgress);
  </script>
</body>
</html>
