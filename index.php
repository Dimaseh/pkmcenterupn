<?php
// Halaman publik ini menampilkan beranda PKM dan mengambil data yang diperlukan dari database.
// Tujuan utamanya adalah menyiapkan konten seperti berita, galeri, jadwal, dan jumlah proposal.
require_once 'api/config.php';

$beritaList = array();
$queryBerita = "SELECT id, judul, isi, tanggal, gambar FROM pengumuman ORDER BY tanggal DESC, id DESC LIMIT 3";
$hasilBerita = mysqli_query($conn, $queryBerita);

if ($hasilBerita) {
    while ($barisBerita = mysqli_fetch_assoc($hasilBerita)) {
        $beritaList[] = $barisBerita;
    }
}

$galeriList = array();
$queryGaleri = "SELECT id, judul, tanggal, deskripsi, gambar FROM galeri ORDER BY tanggal DESC, id DESC LIMIT 6";
$hasilGaleri = mysqli_query($conn, $queryGaleri);

if ($hasilGaleri) {
    while ($barisGaleri = mysqli_fetch_assoc($hasilGaleri)) {
        $galeriList[] = $barisGaleri;
    }
}

$prestasiList = array_slice($galeriList, 0, 4);

$jadwalSeleksi = array();
$queryJadwal = "SELECT js.id, js.label, js.tanggal_mulai, js.tanggal_selesai
                FROM jadwal_seleksi js
                JOIN periode pe ON pe.id_periode = js.id_periode
                WHERE pe.status = 'aktif'
                ORDER BY js.urutan ASC LIMIT 6";
$hasilJadwal = mysqli_query($conn, $queryJadwal);

if ($hasilJadwal) {
    while ($barisJadwal = mysqli_fetch_assoc($hasilJadwal)) {
        $jadwalSeleksi[] = $barisJadwal;
    }
}

$berita = $beritaList;
$galeri = $galeriList;
$jadwal = $jadwalSeleksi;

$totalProposalMasuk = 0;
$totalProposalLolos = 0;

$queryTotalProposal = "SELECT COUNT(*) AS total FROM proposal";
$hasilTotalProposal = mysqli_query($conn, $queryTotalProposal);
if ($hasilTotalProposal) {
    $dataTotalProposal = mysqli_fetch_assoc($hasilTotalProposal);
    $totalProposalMasuk = (int)$dataTotalProposal['total'];
}

$queryTotalProposalLolos = "SELECT COUNT(*) AS total FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status = 'lolos'";
$hasilProposalLolos = mysqli_query($conn, $queryTotalProposalLolos);
if ($hasilProposalLolos) {
    $dataProposalLolos = mysqli_fetch_assoc($hasilProposalLolos);
    $totalProposalLolos = (int)$dataProposalLolos['total'];
}

$totalProposal = $totalProposalMasuk;
$totalLolos = $totalProposalLolos;

function formatTanggalIndonesia($tanggal) {
    if (!$tanggal) return '';

    $timestamp = strtotime($tanggal);
    if (!$timestamp) return $tanggal;

    $namaBulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    return date('d', $timestamp) . ' ' . $namaBulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function fmtTgl($tanggal) {
    return formatTanggalIndonesia($tanggal);
}

function potongTeks($teks, $maksimal = 150) {
    $teksBersih = trim(strip_tags($teks));
    if (strlen($teksBersih) <= $maksimal) return $teksBersih;
    return substr($teksBersih, 0, $maksimal) . '...';
}

function excerpt($teks, $maksimal = 150) {
    return potongTeks($teks, $maksimal);
}

$namaBulanSingkat = array('', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="description" content="PKM Center UPN Veteran Yogyakarta — Sistem Seleksi Internal Proposal Program Kreativitas Mahasiswa. Ajukan proposal, pantau status, dan raih peluang menuju PIMNAS."/>
  <meta name="keywords" content="PKM, Program Kreativitas Mahasiswa, UPNYK, UPN Veteran Yogyakarta, PIMNAS, seleksi internal"/>
  <meta property="og:title" content="PKM Center UPNYK — Program Kreativitas Mahasiswa"/>
  <meta property="og:description" content="Platform manajemen seleksi internal proposal PKM UPN Veteran Yogyakarta."/>
  <title>PKM Center — UPN Veteran Yogyakarta</title>
  <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <style>
    .news-card-image-wrap img{width:100%;height:186px;object-fit:cover;display:block}
    .news-card-image-wrap{overflow:hidden;height:186px}
    .gallery-item:focus-within .gallery-item-overlay{opacity:1}
    @keyframes bmSlideUp{from{transform:translateY(28px);opacity:0}to{transform:translateY(0);opacity:1}}
  </style>
</head>
<body>

<!-- NAVBAR -->
<header class="site-header" id="siteHeader">
  <div class="container">
    <nav class="nav-container">
      <a href="index.php" class="nav-brand">
        <img src="assets/images/logo.png" alt="Logo PKM Center UPNYK" class="nav-logo" onerror="this.style.display='none'"/>
        <div class="nav-brand-text">
          <div class="name">PKM CENTER UPNYK</div>
          <div class="tagline">UPN Veteran Yogyakarta</div>
        </div>
      </a>
      <ul class="nav-menu">
        <li><a href="index.php" class="nav-link active">Beranda</a></li>
        <li><a href="#about" class="nav-link">Tentang PKM</a></li>
        <li><a href="#jadwal" class="nav-link">Jadwal Seleksi</a></li>
        <li><a href="#berita" class="nav-link">Berita</a></li>
        <li><a href="#galeri" class="nav-link">Galeri</a></li>
      </ul>
      <div class="nav-actions">
        <a href="login.php" class="btn btn-outline btn-sm">Masuk</a>
        <a href="login.php" class="btn btn-primary btn-sm">Daftar Proposal</a>
      </div>
      <button class="nav-hamburger" id="navHamburger" aria-label="Buka menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </nav>
  </div>
  <div class="nav-drawer" id="navDrawer" role="navigation" aria-label="Menu mobile">
    <div class="container">
      <ul class="nav-menu" style="flex-direction:column;gap:2px">
        <li><a href="index.php" class="nav-link active">Beranda</a></li>
        <li><a href="#about" class="nav-link">Tentang PKM</a></li>
        <li><a href="#jadwal" class="nav-link">Jadwal Seleksi</a></li>
        <li><a href="#berita" class="nav-link">Berita</a></li>
        <li><a href="#galeri" class="nav-link">Galeri</a></li>
      </ul>
      <div class="nav-actions" style="flex-direction:column;margin-top:12px;padding-top:12px;border-top:1px solid var(--border)">
        <a href="login.php" class="btn btn-outline">Masuk</a>
        <a href="login.php" class="btn btn-primary">Daftar Proposal</a>
      </div>
    </div>
  </div>
</header>

<main>

  <!-- HERO -->
  <section class="hero-section">
    <div class="container">
      <div class="hero-grid">
        <div class="hero-content">
          <div class="hero-badge"><span class="badge-dot"></span> Seleksi Internal PKM 2026 Dibuka</div>
          <h1 class="hero-title">Wujudkan Inovasimu<br>Bersama <span class="highlight">PKM Center</span><br>UPNYK</h1>
          <p class="hero-desc">Platform resmi manajemen seleksi internal proposal Program Kreativitas Mahasiswa UPN Veteran Yogyakarta. Dari pengajuan hingga pengumuman lolos PIMNAS — semuanya terpantau dalam satu sistem.</p>
          <div class="hero-cta">
            <a href="login.php" class="btn btn-primary btn-lg">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16m8-8H4"/></svg>
              Ajukan Proposal PKM
            </a>
            <a href="#about" class="btn btn-ghost btn-lg">
              Lihat Panduan PKM
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
          </div>
          <div class="hero-stats">
            <div class="hero-stat-item"><span class="hero-stat-value"><?php echo $totalProposal > 0 ? $totalProposal.'+' : '—'; ?></span><span class="hero-stat-label">Proposal Masuk</span></div>
            <div class="hero-stat-sep"></div>
            <div class="hero-stat-item"><span class="hero-stat-value"><?php echo $totalLolos > 0 ? $totalLolos : '—'; ?></span><span class="hero-stat-label">Lolos Nasional</span></div>
            <div class="hero-stat-sep"></div>
            <div class="hero-stat-item"><span class="hero-stat-value">10</span><span class="hero-stat-label">Skema PKM</span></div>
          </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
          <div class="hero-card-stack">
            <div class="float-card float-card-1"><div class="fc-icon">🏆</div><div class="fc-value">10</div><div class="fc-label">Skema PKM</div></div>
            <div class="hero-main-card">
              <div class="hero-card-header">
                <div class="hero-card-logo">PKM</div>
                <div><div class="hero-card-title">Dasbor Seleksi 2026</div><div class="hero-card-sub">Status proposal real-time</div></div>
              </div>
              <div class="hero-progress-section">
                <div class="progress-item"><div class="progress-label-row"><span>Proposal Masuk</span><span><?php echo $totalProposal; ?></span></div><div class="progress-bar"><div class="progress-fill navy" style="width:<?php echo $totalProposal > 0 ? min(95, intval($totalProposal/10*8)).'%' : '10%'; ?>"></div></div></div>
                <div class="progress-item"><div class="progress-label-row"><span>Lolos Seleksi Internal</span><span><?php echo $totalLolos; ?></span></div><div class="progress-bar"><div class="progress-fill gold" style="width:<?php echo $totalProposal > 0 ? min(90, intval($totalLolos/$totalProposal*100)).'%' : '0%'; ?>"></div></div></div>
              </div>
              <div class="hero-status-pills">
                <div class="status-pill pill-success"><span class="dot"></span> Sistem Aktif</div>
                <div class="status-pill pill-warning"><span class="dot"></span> Seleksi Dibuka</div>
                <div class="status-pill pill-info"><span class="dot"></span> 10 Skema Tersedia</div>
              </div>
            </div>
            <div class="float-card float-card-2"><div class="fc-icon">📋</div><div class="fc-value">10</div><div class="fc-label">Skema PKM</div></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- STATS BAR -->
  <section class="stats-bar" aria-label="Statistik PKM Center">
    <div class="container">
      <div class="stats-bar-grid">
        <div class="stats-bar-item reveal"><div class="stats-bar-number"><?php echo $totalProposal; ?><span>+</span></div><div class="stats-bar-label">Total Proposal Masuk</div></div>
        <div class="stats-bar-item reveal"><div class="stats-bar-number"><?php echo $totalLolos; ?></div><div class="stats-bar-label">Lolos Seleksi Internal</div></div>
        <div class="stats-bar-item reveal"><div class="stats-bar-number">10</div><div class="stats-bar-label">Skema PKM Tersedia</div></div>
        <div class="stats-bar-item reveal"><div class="stats-bar-number">2026</div><div class="stats-bar-label">Periode Aktif</div></div>
      </div>
    </div>
  </section>

  <!-- ABOUT -->
  <section id="about" class="about-section section">
    <div class="container">
      <div class="about-grid">
        <div>
          <div class="section-label">Tentang PKM Center</div>
          <h2 class="section-heading">Pusat Pengembangan Kreativitas Mahasiswa UPNYK</h2>
          <p class="section-subheading">PKM Center UPN Veteran Yogyakarta adalah unit pendukung yang memfasilitasi mahasiswa dalam mengembangkan ide kreatif, menyusun proposal, dan mengikuti seleksi program kreativitas hingga tingkat nasional.</p>
          <div class="about-features">
            <div class="about-feature-item reveal"><div class="feature-icon-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div><div class="feature-title">Proses Seleksi Transparan</div><div class="feature-desc">Setiap tahap seleksi dapat dipantau secara langsung melalui dashboard mahasiswa. Status proposal terbarui secara real-time.</div></div></div>
            <div class="about-feature-item reveal"><div class="feature-icon-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div><div><div class="feature-title">Review oleh Dosen Berpengalaman</div><div class="feature-desc">Proposal dinilai oleh dosen reviewer yang berkompeten di bidangnya, disertai catatan dan rekomendasi yang konstruktif.</div></div></div>
            <div class="about-feature-item reveal"><div class="feature-icon-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></div><div><div class="feature-title">10 Skema PKM Tersedia</div><div class="feature-desc">PKM-RE, PKM-RSH, PKM-K, PKM-PM, PKM-KC, PKM-PI, PKM-AI, PKM-GFT, PKM-VGK, PKM-KI — sesuaikan dengan bidang dan minat Anda.</div></div></div>
          </div>
        </div>
        <div class="about-visual-box reveal">
          <div class="avb-title">Kenapa Ikut PKM?</div>
          <div class="avb-desc">Program Kreativitas Mahasiswa adalah program strategis Kemendikbudristek untuk mendorong riset, inovasi, dan kreativitas mahasiswa Indonesia. Lolos PKM berarti mendapat pendanaan dan kesempatan unjuk karya di PIMNAS.</div>
          <div class="avb-metrics">
            <div class="avb-metric"><div class="avb-metric-value">Rp 30jt</div><div class="avb-metric-label">Dana Rata-rata per Tim</div></div>
            <div class="avb-metric"><div class="avb-metric-value">Top 5</div><div class="avb-metric-label">Kampus PKM Nasional</div></div>
            <div class="avb-metric"><div class="avb-metric-value">10 Bidang</div><div class="avb-metric-label">Skema PKM Tersedia</div></div>
            <div class="avb-metric"><div class="avb-metric-value">2 Bulan</div><div class="avb-metric-label">Proses Seleksi Internal</div></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- TIMELINE / JADWAL SELEKSI -->
  <section id="jadwal" class="timeline-section section">
    <div class="container">
      <div class="text-center">
        <div class="section-label">Alur Seleksi</div>
        <h2 class="section-heading">Tahapan Program Kreativitas Mahasiswa</h2>
        <p class="section-subheading">Ikuti setiap langkah berikut untuk mengajukan proposal PKM Anda hingga berpeluang mewakili UPNYK di tingkat nasional.</p>
      </div>
      <div class="timeline-steps">
        <?php
        // Jika ada jadwal dari DB, tampilkan dinamis; fallback ke 6 card statis
        $timelineItems = [
            ['icon'=>'📝','title'=>'Pendaftaran & Penyusunan','desc'=>'Mahasiswa mendaftar dan menyusun proposal PKM sesuai skema yang dipilih dengan panduan dari dosen pembimbing.','date'=>'—'],
            ['icon'=>'📤','title'=>'Upload Proposal','desc'=>'Upload dokumen proposal melalui sistem ini dalam format link Google Drive. Pastikan semua komponen sudah lengkap.','date'=>'—'],
            ['icon'=>'🔍','title'=>'Review Internal','desc'=>'Dosen reviewer yang ditugaskan menilai dan memberikan catatan untuk setiap proposal yang masuk.','date'=>'—','featured'=>true],
            ['icon'=>'🔄','title'=>'Revisi Proposal','desc'=>'Mahasiswa melakukan perbaikan berdasarkan catatan reviewer dan mengunggah ulang link proposal yang telah direvisi.','date'=>'—'],
            ['icon'=>'⚖️','title'=>'Penjurian Internal oleh Dosen','desc'=>'Dosen melakukan penilaian akhir terhadap proposal yang telah menyelesaikan tahap revisi.','date'=>'—'],
            ['icon'=>'📢','title'=>'Pengumuman Hasil','desc'=>'Pengumuman resmi hasil seleksi internal PKM.','date'=>'—'],
        ];
        // Overlay tanggal dari DB jika ada
        foreach ($jadwal as $i => $j) {
            if (!isset($timelineItems[$i])) break;
            if ($j['tanggal_mulai']) {
                $mulai   = fmtTgl($j['tanggal_mulai']);
              if ($j['tanggal_selesai'] && $j['tanggal_selesai'] !== $j['tanggal_mulai']) {
                $selesai = fmtTgl($j['tanggal_selesai']);
                $timelineItems[$i]['date'] = $mulai . ' – ' . $selesai;
              } else {
                $timelineItems[$i]['date'] = $mulai;
              }
            }
            $timelineItems[$i]['title'] = $j['label'] ?: $timelineItems[$i]['title'];
        }
        foreach ($timelineItems as $i => $tl):
        ?>
        <article class="timeline-card <?php echo !empty($tl['featured']) ? 'featured ' : ''; ?>reveal">
          <div class="timeline-step-number"><?php echo $i+1; ?></div>
          <span class="timeline-card-icon"><?php echo $tl['icon']; ?></span>
          <h3 class="timeline-card-title"><?php echo htmlspecialchars($tl['title']); ?></h3>
          <p class="timeline-card-desc"><?php echo htmlspecialchars($tl['desc']); ?></p>
          <div class="timeline-card-date"><?php echo htmlspecialchars($tl['date']); ?></div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- BERITA & PENGUMUMAN -->
  <section id="berita" class="news-section section">
    <div class="container">
      <div class="news-header">
        <div>
          <div class="section-label">Berita &amp; Pengumuman</div>
          <h2 class="section-heading" style="margin-bottom:0">Informasi Terkini PKM UPNYK</h2>
        </div>
        <a href="#berita" class="btn btn-ghost btn-sm" style="display:none;">Lihat Semua Berita <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></a>
      </div>
      <div class="news-grid">
        <?php if ($berita): ?>
        <?php foreach ($berita as $b):
          $hasImg = !empty($b['gambar']) && strlen($b['gambar']) > 10;
        ?>
        <article class="news-card reveal" data-id="<?php echo $b['id']; ?>">
          <?php if ($hasImg): ?>
          <div class="news-card-image-wrap">
            <img src="<?php echo htmlspecialchars($b['gambar']); ?>" alt="<?php echo htmlspecialchars($b['judul']); ?>" loading="lazy">
          </div>
          <?php else: ?>
          <div class="news-card-image-placeholder">📢</div>
          <?php endif; ?>
          <div class="news-card-body">
            <div class="news-card-meta">
              <span class="news-category cat-gold">Pengumuman</span>
              <time class="news-date" datetime="<?php echo htmlspecialchars($b['tanggal']); ?>"><?php echo fmtTgl($b['tanggal']); ?></time>
            </div>
            <h3 class="news-card-title">
              <a href="#" onclick="event.preventDefault();openBeritaDetail(<?php echo $b['id']; ?>)"><?php echo htmlspecialchars($b['judul']); ?></a>
            </h3>
            <p class="news-card-excerpt"><?php echo htmlspecialchars(excerpt($b['isi'] ?? '')); ?></p>
            <a href="#" class="news-card-link" onclick="event.preventDefault();openBeritaDetail(<?php echo $b['id']; ?>)">
              Baca Selengkapnya
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
          </div>
        </article>
        <?php endforeach; ?>
        <?php else: ?>
        <p style="color:#94A3B8;text-align:center;padding:32px 0;width:100%">Belum ada berita yang dipublikasikan.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- GALERI -->
  <section id="galeri" class="gallery-section section">
    <div class="container">
      <div class="text-center">
        <div class="section-label">Dokumentasi Kegiatan</div>
        <h2 class="section-heading">Galeri PKM Center UPNYK</h2>
        <p class="section-subheading">Rekam jejak kegiatan, pelatihan, dan momen berharga selama program PKM berlangsung.</p>
      </div>
      <div class="gallery-grid">
        <?php if ($galeri): ?>
        <?php foreach ($galeri as $g):
          $hasImg = !empty($g['gambar']) && strlen($g['gambar']) > 10;
        ?>
        <article class="gallery-item reveal">
          <?php if ($hasImg): ?>
          <img src="<?php echo htmlspecialchars($g['gambar']); ?>" alt="<?php echo htmlspecialchars($g['judul']); ?>" loading="lazy">
          <?php else: ?>
          <div class="gallery-placeholder">📸</div>
          <?php endif; ?>
          <a href="#galeri" class="gallery-item-overlay" aria-label="Lihat detail <?php echo htmlspecialchars($g['judul']); ?>" onclick="event.preventDefault();openGaleriDetail(<?php echo (int)$g['id']; ?>)">
            <span class="gallery-item-caption"><?php echo htmlspecialchars($g['judul']); ?><br><span style="font-size:11px;font-weight:500"><?php echo fmtTgl($g['tanggal']); ?> · Lihat Selengkapnya</span></span>
          </a>
        </article>
        <?php endforeach; ?>
        <?php else: ?>
        <p style="color:#94A3B8;text-align:center;padding:32px 0;width:100%">Belum ada dokumentasi kegiatan.</p>
        <?php endif; ?>
      </div>
      <div class="text-center" style="margin-top:32px">
        <a href="#galeri" class="btn btn-outline" style="display:none;">Lihat Semua Dokumentasi <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></a>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta-section">
    <div class="container">
      <div class="section-label cta-label">Mulai Sekarang</div>
      <h2 class="cta-title">Siap Mengajukan<br>Proposal PKM Anda?</h2>
      <p class="cta-desc">Daftarkan diri, ajukan proposal, dan ikuti proses seleksi internal PKM Center UPNYK. Peluang mendapat pendanaan nasional dan meraih PIMNAS menanti Anda.</p>
      <div class="cta-buttons">
        <a href="login.php" class="btn btn-gold btn-lg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16m8-8H4"/></svg>
          Daftar &amp; Ajukan Proposal
        </a>
        <a href="login.php" class="btn btn-white btn-lg">
          Masuk ke Sistem
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
        </a>
      </div>
    </div>
  </section>

</main>

<!-- FOOTER -->
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand-logo">
          <img src="assets/images/logo.png" alt="Logo PKM Center" class="footer-logo-img" onerror="this.style.display='none'">
          <div class="footer-logo-text"><div class="name">PKM CENTER UPNYK</div><div class="sub">UPN Veteran Yogyakarta</div></div>
        </div>
        <p class="footer-brand-desc">Unit pendukung pengembangan kreativitas mahasiswa UPN Veteran Yogyakarta melalui Program Kreativitas Mahasiswa (PKM) menuju PIMNAS.</p>
        <div class="footer-socials">
          <a href="https://instagram.com/pkmcenterupnvy/" target="_blank" rel="noopener" class="social-btn" title="Instagram">📸</a>
          <a href="https://whatsapp.com/channel/0029Vb0fIvRJZg4C5w7us33E" target="_blank" rel="noopener" class="social-btn" title="WhatsApp">💬</a>
          <a href="mailto:pkm@upnyk.ac.id" class="social-btn" title="Email">✉️</a>
          <a href="https://www.youtube.com/@isrupnveteranyogyakarta3395" target="_blank" rel="noopener" class="social-btn" title="YouTube">▶️</a>
        </div>
      </div>
      <div>
        <h3 class="footer-col-title">Navigasi</h3>
        <ul class="footer-link-list">
          <li><a href="index.php">Beranda</a></li>
          <li><a href="about.html">Tentang PKM</a></li>
          <li><a href="berita.html">Berita &amp; Pengumuman</a></li>
          <li><a href="galeri.html">Galeri Kegiatan</a></li>
          <li><a href="profile.html">Profil Organisasi</a></li>
        </ul>
      </div>
      <div>
        <h3 class="footer-col-title">Layanan</h3>
        <ul class="footer-link-list">
          <li><a href="login.php">Ajukan Proposal PKM</a></li>
          <li><a href="login.php">Pantau Status Seleksi</a></li>
          <li><a href="about.html">Panduan Skema PKM</a></li>
          <li><a href="mahasiswa/indexmhs.php">Dashboard Mahasiswa</a></li>
          <li><a href="reviewer/index.php">Login Dosen Reviewer</a></li>
        </ul>
      </div>
      <div>
        <h3 class="footer-col-title">Kontak Kami</h3>
        <div class="footer-contact-item"><div class="footer-contact-icon">📍</div><div class="footer-contact-info"><div class="label">Alamat</div><div class="value">Jl. SWK 104, Condongcatur, Sleman, Yogyakarta 55283</div></div></div>
        <div class="footer-contact-item"><div class="footer-contact-icon">✉️</div><div class="footer-contact-info"><div class="label">Email</div><div class="value">pkm@upnyk.ac.id</div></div></div>
        <div class="footer-contact-item"><div class="footer-contact-icon">⏰</div><div class="footer-contact-info"><div class="label">Jam Layanan</div><div class="value">Senin – Jumat, 08.00 – 16.00 WIB</div></div></div>
        <div class="footer-contact-item"><div class="footer-contact-icon">📸</div><div class="footer-contact-info"><div class="label">Instagram</div><div class="value">@pkmcenter_upnyk</div></div></div>
      </div>
    </div>
    <div class="footer-bottom">
      <p class="footer-bottom-text">&copy; <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta. Seluruh hak cipta dilindungi.</p>
      <div class="footer-bottom-links"><a href="#">Kebijakan Privasi</a><a href="#">Syarat Penggunaan</a><a href="#">Peta Situs</a></div>
    </div>
  </div>
</footer>

<!-- DATA BERITA UNTUK MODAL (PHP → JS) -->
<script>
const BERITA_DATA = <?php
    $beritaJs = array();
    foreach ($berita as $b) {
        if (isset($b['isi'])) {
            $isi = $b['isi'];
        } else {
            $isi = '';
        }
        if (isset($b['gambar'])) {
            $gambar = $b['gambar'];
        } else {
            $gambar = '';
        }
        $beritaJs[] = array(
            'id'     => (int)$b['id'],
            'judul'  => $b['judul'],
            'isi'    => $isi,
            'tanggalTampil' => fmtTgl($b['tanggal']),
            'gambar' => $gambar
        );
    }
    echo json_encode($beritaJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>;
const GALERI_DATA = <?php
    $galeriJs = array();
    foreach ($galeri as $g) {
        $galeriJs[] = array(
            'id' => (int)$g['id'],
            'judul' => $g['judul'],
            'deskripsi' => isset($g['deskripsi']) ? $g['deskripsi'] : '',
            'tanggalTampil' => fmtTgl($g['tanggal']),
            'gambar' => isset($g['gambar']) ? $g['gambar'] : ''
        );
    }
    echo json_encode($galeriJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>;

/* ── MODAL DETAIL KONTEN ────────────────────────── */
function openContentDetail(item, category) {
    if (!item) return;
    const imgEl  = document.getElementById('modalImg');
    const phEl   = document.getElementById('modalImgPlaceholder');
    const wrapEl = document.getElementById('modalImgWrap');
    if (item.gambar && item.gambar.length > 10) {
        imgEl.src = item.gambar; imgEl.alt = item.judul;
        imgEl.style.display = 'block'; phEl.style.display = 'none';
        wrapEl.style.minHeight = '200px';
    } else {
        imgEl.style.display = 'none';
        phEl.textContent = category === 'Galeri' ? '📸' : '📢';
        phEl.style.display = 'block';
        wrapEl.style.minHeight = '120px';
    }
    const badge = document.getElementById('modalKatBadge');
    badge.textContent = category;
    badge.style.background = category === 'Galeri' ? '#DBEAFE' : '#FEF3C7';
    badge.style.color = category === 'Galeri' ? '#1D4ED8' : '#B45309';
    document.getElementById('modalTgl').textContent = item.tanggalTampil || 'Tanggal tidak tersedia';
    document.getElementById('modalBeritaHeading').textContent = item.judul;
    document.getElementById('modalIsi').textContent = item.isi || item.deskripsi || 'Belum ada deskripsi.';
    const modal = document.getElementById('beritaModal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    setTimeout(() => modal.querySelector('button')?.focus(), 50);
}
function openBeritaDetail(id) {
    openContentDetail(BERITA_DATA.find(item => item.id === Number(id)), 'Pengumuman');
}
function openGaleriDetail(id) {
    openContentDetail(GALERI_DATA.find(item => item.id === Number(id)), 'Galeri');
}
function closeBeritaDetail() {
    document.getElementById('beritaModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('beritaModal')?.addEventListener('click', e => { if (e.target === e.currentTarget) closeBeritaDetail(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeBeritaDetail(); });

/* ── NAVBAR ────────────────────────────────────── */
const header = document.getElementById('siteHeader');
window.addEventListener('scroll', () => { header.classList.toggle('scrolled', window.scrollY > 24); }, {passive:true});
const hamburger = document.getElementById('navHamburger');
const drawer    = document.getElementById('navDrawer');
let drawerOpen  = false;
hamburger.addEventListener('click', () => {
    drawerOpen = !drawerOpen;
    drawer.classList.toggle('open', drawerOpen);
    hamburger.setAttribute('aria-expanded', drawerOpen);
    const spans = hamburger.querySelectorAll('span');
    if (drawerOpen) {
        spans[0].style.cssText = 'transform:translateY(7px) rotate(45deg)';
        spans[1].style.cssText = 'opacity:0';
        spans[2].style.cssText = 'transform:translateY(-7px) rotate(-45deg)';
    } else { spans.forEach(s => s.style.cssText = ''); }
});
drawer.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => {
        drawerOpen = false; drawer.classList.remove('open');
        hamburger.setAttribute('aria-expanded','false');
        hamburger.querySelectorAll('span').forEach(s => s.style.cssText = '');
    });
});

/* ── SCROLL REVEAL ─────────────────────────────── */
const revealEls = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                setTimeout(() => entry.target.classList.add('visible'), (entry.target.dataset.delay || 0) * 80);
                observer.unobserve(entry.target);
            }
        });
    }, {threshold:0.12, rootMargin:'0px 0px -40px 0px'});
    revealEls.forEach((el, i) => { el.dataset.delay = i % 4; observer.observe(el); });
} else { revealEls.forEach(el => el.classList.add('visible')); }
</script>

<!-- MODAL BERITA -->
<div id="beritaModal" role="dialog" aria-modal="true" aria-labelledby="modalBeritaHeading"
  style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,0.55);
         backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);
         padding:16px;overflow-y:auto;align-items:flex-start;justify-content:center;">
  <div style="background:#fff;border-radius:20px;width:100%;max-width:680px;
              margin:40px auto;box-shadow:0 24px 64px rgba(15,23,42,0.18);
              overflow:hidden;position:relative;animation:bmSlideUp .28s cubic-bezier(.4,0,.2,1)">
    <button onclick="closeBeritaDetail()" aria-label="Tutup"
      style="position:absolute;top:14px;right:14px;z-index:10;width:36px;height:36px;
             border-radius:50%;border:none;background:rgba(15,23,42,0.08);cursor:pointer;
             display:flex;align-items:center;justify-content:center;font-size:18px;line-height:1">✕</button>
    <div id="modalImgWrap" style="width:100%;max-height:340px;overflow:hidden;background:#EBF3FF;
                                   display:flex;align-items:center;justify-content:center;min-height:160px;">
      <img id="modalImg" src="" alt="" style="width:100%;max-height:340px;object-fit:cover;display:block">
      <div id="modalImgPlaceholder" style="font-size:64px;display:none">📢</div>
    </div>
    <div style="padding:28px 32px 36px">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap">
        <span id="modalKatBadge" style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;padding:3px 12px;border-radius:9999px"></span>
        <time id="modalTgl" style="font-size:12px;color:#94A3B8;font-weight:500"></time>
      </div>
      <h2 id="modalBeritaHeading" style="font-size:clamp(1.1rem,2.5vw,1.45rem);font-weight:800;color:#0F172A;line-height:1.35;margin-bottom:16px"></h2>
      <div id="modalIsi" style="font-size:14.5px;color:#334155;line-height:1.8;white-space:pre-wrap"></div>
    </div>
  </div>
</div>

</body>
</html>
