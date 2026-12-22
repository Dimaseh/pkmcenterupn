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

$guideSchedule = array();
$guideScheduleQuery = "SELECT js.label, js.tanggal_mulai, js.tanggal_selesai
             FROM jadwal_seleksi js
             JOIN periode pe ON pe.id_periode = js.id_periode
             WHERE pe.status = 'aktif'
             ORDER BY js.urutan ASC LIMIT 6";
$guideScheduleResult = mysqli_query($conn, $guideScheduleQuery);
if ($guideScheduleResult) {
  while ($scheduleRow = mysqli_fetch_assoc($guideScheduleResult)) {
    $guideSchedule[] = $scheduleRow;
  }
}

$guideTimeline = array(
  array('icon'=>'💡','title'=>'Pendaftaran & Penyusunan','desc'=>'Mahasiswa mendaftar dan menyusun proposal PKM sesuai skema yang dipilih dengan panduan dari dosen pembimbing.'),
  array('icon'=>'📤','title'=>'Upload Proposal','desc'=>'Upload dokumen proposal melalui sistem ini dalam format link Google Drive. Pastikan semua komponen sudah lengkap.'),
  array('icon'=>'📋','title'=>'Review Internal','desc'=>'Dosen reviewer yang ditugaskan menilai dan memberikan catatan untuk setiap proposal yang masuk.'),
  array('icon'=>'✏️','title'=>'Revisi Proposal','desc'=>'Mahasiswa melakukan perbaikan berdasarkan catatan reviewer dan mengunggah ulang link proposal yang telah direvisi.'),
  array('icon'=>'⚖️','title'=>'Penjurian Internal oleh Dosen','desc'=>'Dosen melakukan penilaian akhir terhadap proposal yang telah menyelesaikan tahap revisi.'),
  array('icon'=>'📢','title'=>'Pengumuman Hasil','desc'=>'Pengumuman resmi hasil seleksi internal PKM.')
);

$guideFields = array(
  array('PKM-RE', 'PKM-RE bertujuan untuk melatih mahasiswa dalam mengungkap hubungan sebab-akibat, aksi-reaksi, rancang bangun, eksplorasi, materi alternatif, desain produk atraktif, rancangan dasar dan sejenisnya atau identifikasi senyawa kimia aktif.', 'https://drive.google.com/file/d/1Qn1cyIFpl1Q4KFmBIV-Ttp_ZcRnbIrll/view'),
  array('PKM-RSH', 'PKM-RSH bertujuan untuk melatih mahasiswa dalam mengungkap hubungan sebab-akibat, penelitian deskriptif tentang perilaku sosial, ekonomi, pendidikan, seni dan budaya masyarakat baik terkait dengan kearifan lokal maupun perilaku kontemporer.', 'https://drive.google.com/file/d/1f6isjjNicxzwjYf_QhvkbtbgxScxivN7/view'),
  array('PKM-K', 'PKM-K bertujuan untuk menumbuhkan pemahaman dan keterampilan mahasiswa dalam menghasilkan komoditas unik serta merintis kewirausahaan yang berorientasi pada laba. Unsur utama yang ditetapkan adalah tingkat intelektual dan kreativitasnya. Pelaku utama adalah mahasiswa, sementara pihak lainnya hanya sebagai faktor pendukung.', 'https://drive.google.com/file/d/1ufefdHaDl7yhCW4W5pKvyCZl62rOFAIR/view'),
  array('PKM-PM', 'PKM-PM bertujuan untuk menumbuhkan empati mahasiswa kepada persoalan yang dihadapi masyarakat melalui penerapan iptek yang menjadi solusi tepat bagi persoalan atau kebutuhan masyarakat yang tidak berorientasi pada laba.', 'https://drive.google.com/file/d/17P5jjdfzu0JdwLDTzfxJOgiyxNPiN6Fx/view'),
  array('PKM-PI', 'PKM-PI bertujuan untuk membuka wawasan iptek mahasiswa terhadap persoalan yang dihadapi dunia usaha (usaha mikro sampai perusahaan besar) atau masyarakat yang berorientasi pada laba. Implementasi solusi iptek harus merupakan respon persoalan prioritas yang disampaikan mitra.', 'https://drive.google.com/file/d/1Pseh-Ft49zrzkdIraBlh4qB3HMyS_0WP/view'),
  array('PKM-KC', 'PKM-KC bertujuan membentuk kemampuan mahasiswa mengkreasikan sesuatu yang baru dan fungsional atas dasar karsa dan nalarnya. Karya cipta tersebut bisa saja belum memberikan kemanfaatan langsung bagi pihak lain. PKM-KC tidak meniru produk yang sudah ada baik di dalam maupun luar negeri, kecuali memodifikasi prinsip dan/atau fungsinya.', 'https://drive.google.com/file/d/11fZZcLak0fpSIpj0F3jUhjRD-WiAmOXE/view'),
  array('PKM-KI', 'PKM-KI bertujuan untuk menumbuhkan kepekaan mahasiswa terhadap problematika faktual di masyarakat atau dunia usaha, dan sekaligus mengasah kreativitas mahasiswa untuk menghasilkan karya fungsional inovatif yang solutif berbasis iptek. Luaran utama berupa produk skala penuh (skala 1:1), jadi bukan merupakan prototipe.', 'https://drive.google.com/file/d/1368tmdiu1x452NyTpRFZv39GOOwcaXf-/view'),
  array('PKM-VGK', 'PKM-VGK bertujuan untuk memotivasi partisipasi mahasiswa dalam mengelola imajinasi, persepsi dan nalar, memikirkan tata kelola yang konstruktif sebagai upaya pencapaian tujuan Asta Cita di Indonesia maupun solusi keprihatinan bangsa Indonesia.', 'https://drive.google.com/file/d/1RTGZtZFOY-nEwwLdsq5COVvB1PpyAAle/view'),
  array('PKM-GFT', 'PKM-GFT bertujuan untuk meningkatkan daya imajinasi mahasiswa dalam merespon tantangan zaman, umumnya berupa konsep perubahan dan/atau pengembangan dari berbagai aspek berbangsa, bersifat futuristik, jangka panjang, tetapi berpotensi untuk direalisasikan.', 'https://drive.google.com/file/d/1RTGZtZFOY-nEwwLdsq5COVvB1PpyAAle/view'),
  array('PKM-AI', 'PKM-AI bertujuan untuk memberi pengalaman mahasiswa menghasilkan karya tulis ilmiah. Bidang ini merupakan program penulisan artikel ilmiah yang bersumber dari hasil kegiatan akademik lainnya dalam bidang pendidikan, penelitian, atau pengabdian kepada masyarakat (misalnya studi kasus, praktik lapangan, KKN, PKM pendanaan yang tidak lolos PIMNAS, magang, dan lain-lain) yang merupakan hasil kerja kelompok.', 'https://drive.google.com/file/d/1Jljer0jcD9CNv5Sz0AlwqfvnvornA3u5/view')
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Panduan Review Tahap 2 — PKM Center UPNYK" />
  <title>Panduan Review Proposal — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
    <style>
    .panduan-header { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-xl); padding: 32px; margin-bottom: 24px; box-shadow: var(--s-sm); }
    .panduan-title { font-size: 28px; font-weight: 800; color: var(--navy); margin-bottom: 20px; line-height: 1.2; }
    .panduan-text { font-size: 15px; color: var(--text-body); line-height: 1.8; margin-bottom: 16px; }
    .panduan-list { list-style-type: decimal; margin-left: 24px; margin-bottom: 24px; color: var(--navy); font-weight: 500; line-height: 1.8; }
    .panduan-list li { margin-bottom: 8px; }
    .panduan-note { font-size: 15px; color: var(--navy); }
    @media (max-width: 767px) {
      .panduan-table-wrap table { min-width: unset !important; }
      .panduan-table-wrap thead { display: none; }
      .panduan-table-wrap table, .panduan-table-wrap tbody, .panduan-table-wrap tr, .panduan-table-wrap td { display: block; width: 100%; }
      .panduan-table-wrap tr { margin-bottom: 16px; border: 1px solid #1a5a9c; border-radius: 8px; overflow: hidden; background: #0b5dae; }
      .panduan-table-wrap td { text-align: left !important; padding: 12px 12px 12px 40% !important; border: none !important; border-bottom: 1px solid #1a5a9c !important; position: relative; }
      .panduan-table-wrap td:last-child { border-bottom: none !important; text-align: right !important; padding-left: 12px !important; }
      .panduan-table-wrap td::before { content: attr(data-label); font-weight: bold; position: absolute; left: 12px; top: 12px; color: #FFB703; width: 35%; text-align: left; }
      .panduan-table-wrap td:last-child::before { display: none; }
    }
    .timeline-steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 24px; position: relative; }
    .timeline-steps::before { content: ''; position: absolute; top: 38px; left: calc(100% / 6); right: calc(100% / 6); height: 2px; background: repeating-linear-gradient(90deg, var(--border) 0, var(--border) 8px, transparent 8px, transparent 16px); z-index: 0; }
    .timeline-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--r-xl); padding: 28px 24px; text-align: center; position: relative; z-index: 1; transition: all var(--ease); }
    .timeline-card:hover { border-color: var(--navy-light); box-shadow: var(--s-md); transform: translateY(-4px); }
    .timeline-card.featured { border-color: var(--navy); background: var(--navy); }
    .timeline-step-number { width: 52px; height: 52px; border-radius: 50%; background: var(--navy-light); color: var(--navy); font-size: 1.125rem; font-weight: 800; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; border: 3px solid var(--white); box-shadow: var(--s-sm); position: relative; z-index: 1; }
    .timeline-card-icon { font-size: 28px; margin-bottom: 14px; display: block; }
    .timeline-card-title { font-size: 15px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; }
    .timeline-card.featured .timeline-card-title, .timeline-card.featured .timeline-card-desc { color: var(--white); }
    .timeline-card.featured .timeline-card-desc { color: rgba(255,255,255,0.75); }
    .timeline-card-desc { font-size: 13px; color: var(--text-body); line-height: 1.6; }
    .timeline-card-date { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border); font-size: 12px; color: var(--text-muted); font-weight: 600; }
    .timeline-card.featured .timeline-card-date { border-top-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.6); }
    @media (max-width: 992px) { .timeline-steps { grid-template-columns: repeat(2, 1fr); } .timeline-steps::before { display: none; } }
    @media (max-width: 640px) { .timeline-steps { grid-template-columns: 1fr; } }
  </style>
</head>

<body class="dashboard-body">

  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>

  <div class="app-shell">

    <!-- SIDEBAR -->
    <?php include '_sidebar.php'; ?>

    <!-- MAIN -->
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()">
            <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <nav class="breadcrumb">
            <a href="index.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Panduan Review Proposal</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span>
              <span class="topbar-user-role">Reviewer</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <div class="panduan-header">
          <h1 class="panduan-title">Panduan Penilaian Proposal PKM</h1>
          <p class="panduan-text">
            Buku panduan ini merupakan acuan resmi bagi Dosen Reviewer dalam melakukan evaluasi proposal Program Kreativitas Mahasiswa (PKM). 
            Penilaian dilakukan secara objektif berdasarkan standar keilmuan dan kriteria yang telah ditetapkan oleh PKM Center UPN "Veteran" Yogyakarta.
          </p>
          <div style="font-size:14.5px;color:var(--navy);font-weight:600;padding:16px;background:var(--navy-bg);border-left:4px solid var(--navy);border-radius:var(--r-md);">
            Catatan: Panduan ini berlaku secara umum untuk proses review Tahap 2 (Substansi) maupun Tahap 3 (Penjurian Final).
          </div>
        </div>

        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">Aspek Penilaian Proposal</div>
          </div>
          <div style="padding:24px;">
            <h3 style="font-size:16px;color:var(--navy);font-weight:700;margin-bottom:12px;border-bottom:1px solid var(--border);padding-bottom:8px;">1. Latar Belakang & Perumusan Masalah</h3>
            <ul style="list-style-type:disc;margin-left:24px;margin-bottom:24px;color:var(--text-body);line-height:1.6;font-size:14.5px;">
              <li style="margin-bottom:8px;">Ketajaman perumusan masalah dan kesesuaiannya dengan skema PKM yang dipilih.</li>
              <li style="margin-bottom:8px;">Dukungan data atau fakta empiris yang valid terhadap permasalahan yang diangkat.</li>
              <li style="margin-bottom:8px;">Kesesuaian luaran yang ditargetkan dengan tujuan yang dirumuskan.</li>
            </ul>

            <h3 style="font-size:16px;color:var(--navy);font-weight:700;margin-bottom:12px;border-bottom:1px solid var(--border);padding-bottom:8px;">2. Tinjauan Pustaka & Kebaruan (Novelty)</h3>
            <ul style="list-style-type:disc;margin-left:24px;margin-bottom:24px;color:var(--text-body);line-height:1.6;font-size:14.5px;">
              <li style="margin-bottom:8px;">Relevansi pustaka yang digunakan dengan topik penelitian/kegiatan.</li>
              <li style="margin-bottom:8px;">Kualitas sintesis dan analisis tinjauan pustaka (bukan sekadar daftar teori).</li>
              <li style="margin-bottom:8px;">Posisi penelitian (State of the Art) dan inovasi yang membedakannya dengan karya sebelumnya.</li>
            </ul>

            <h3 style="font-size:16px;color:var(--navy);font-weight:700;margin-bottom:12px;border-bottom:1px solid var(--border);padding-bottom:8px;">3. Metode Pelaksanaan</h3>
            <ul style="list-style-type:disc;margin-left:24px;margin-bottom:24px;color:var(--text-body);line-height:1.6;font-size:14.5px;">
              <li style="margin-bottom:8px;">Ketepatan metode atau tahapan pelaksanaan kegiatan dalam menjawab rumusan masalah.</li>
              <li style="margin-bottom:8px;">Kelayakan metode untuk diselesaikan dalam durasi waktu yang direncanakan.</li>
              <li style="margin-bottom:8px;">Kesesuaian instrumen pengumpulan data dan analisis (khusus untuk skema RE dan RSH).</li>
            </ul>

            <h3 style="font-size:16px;color:var(--navy);font-weight:700;margin-bottom:12px;border-bottom:1px solid var(--border);padding-bottom:8px;">4. Kelayakan Anggaran & Penjadwalan</h3>
            <ul style="list-style-type:disc;margin-left:24px;margin-bottom:24px;color:var(--text-body);line-height:1.6;font-size:14.5px;">
              <li style="margin-bottom:8px;">Kewajaran Rencana Anggaran Biaya (RAB) dan kesesuaiannya dengan ketentuan maksimal pendanaan.</li>
              <li style="margin-bottom:8px;">Kesesuaian setiap komponen pengeluaran dengan aktivitas yang dijabarkan dalam metode.</li>
              <li style="margin-bottom:8px;">Penjadwalan yang proporsional dan kejelasan pembagian tugas antar anggota tim.</li>
            </ul>
          </div>
        </div>

        <div class="card animate-up" style="margin-top:24px;">
          <div class="card-header">
            <div class="card-title">Panduan Memberikan Rekomendasi</div>
          </div>
          <div style="padding:24px;">
            <p style="font-size:14.5px;color:var(--text-body);line-height:1.6;margin-bottom:20px;">
              Rekomendasi yang Anda berikan bersifat penasihat (advisory) untuk Admin PKM Center. Diharapkan setiap penolakan atau revisi disertai dengan catatan yang konstruktif untuk perbaikan.
            </p>
            
            <div style="display:flex;flex-direction:column;gap:16px;">
              <div style="padding:16px;border:1px solid #bbf7d0;background:#f0fdf4;border-radius:var(--r-lg);">
                <strong style="color:#166534;font-size:15px;display:block;margin-bottom:6px;">Lanjut Tahap Berikutnya</strong>
                <span style="color:#15803d;font-size:14px;line-height:1.5;">Proposal sudah memenuhi seluruh aspek standar mutu. Mungkin terdapat sedikit perbaikan minor namun secara keseluruhan proposal sangat layak untuk diproses.</span>
              </div>
              <div style="padding:16px;border:1px solid #fde68a;background:#fffbeb;border-radius:var(--r-lg);">
                <strong style="color:#92400e;font-size:15px;display:block;margin-bottom:6px;">Perlu Revisi</strong>
                <span style="color:#b45309;font-size:14px;line-height:1.5;">Terdapat beberapa kekurangan pada substansi (misal: metode kurang relevan atau rincian biaya berlebihan) yang dapat diselesaikan apabila dikembalikan untuk direvisi oleh mahasiswa.</span>
              </div>
              <div style="padding:16px;border:1px solid #fecaca;background:#fef2f2;border-radius:var(--r-lg);">
                <strong style="color:#b91c1c;font-size:15px;display:block;margin-bottom:6px;">Tidak Direkomendasikan</strong>
                <span style="color:#dc2626;font-size:14px;line-height:1.5;">Proposal memiliki celah kelemahan yang sangat fundamental, atau tidak sesuai dengan pedoman skema yang dituju, sehingga dinilai tidak memungkinkan untuk diperbaiki secara singkat.</span>
              </div>
            </div>
          </div>
        </div>

        <div class="panduan-header animate-up">
          <h1 class="panduan-title">Panduan Umum Pelaksanaan Program Kreativitas Mahasiswa</h1>
          <p class="panduan-text">Panduan Umum PKM adalah dokumen resmi yang memuat ketentuan dasar terkait penyelenggaraan Program Kreativitas Mahasiswa di seluruh perguruan tinggi Indonesia. Panduan ini menjadi acuan utama dalam:</p>
          <ol class="panduan-list">
            <li>Tata cara pengusulan proposal PKM</li>
            <li>Ketentuan administrasi dan teknis proposal</li>
            <li>Proses seleksi di tingkat universitas maupun nasional</li>
            <li>Mekanisme pelaksanaan kegiatan PKM</li>
            <li>Tahapan monitoring, evaluasi, hingga pelaporan</li>
            <li>Prosedur menuju Pekan Ilmiah Mahasiswa Nasional (PIMNAS)</li>
          </ol>
          <p class="panduan-note"><strong>Catatan:</strong> Mahasiswa wajib memahami isi Panduan Umum PKM sebelum mengajukan proposal agar proposal memenuhi standar nasional.</p>
          <div style="margin-top:28px;">
            <a href="https://drive.google.com/file/d/18CvN0LjfNWdyUIQ6hLHEuqUpBTrK3Jk6/view" target="_blank" style="display:inline-flex;align-items:center;gap:10px;background-color:#FFB703;color:#002B5B;font-weight:700;font-size:15px;padding:12px 24px;border-radius:8px;text-decoration:none;transition:all 0.2s;box-shadow:0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 8px rgba(0,0,0,0.15)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 3C3.89543 3 3 3.89543 3 5V19C3 20.1046 3.89543 21 5 21H19C20.1046 21 21 20.1046 21 19V5C21 3.89543 20.1046 3 19 3H5Z" fill="#E21B1B"/><path d="M7 8V16H8.5V13.5H9.5C10.8807 13.5 12 12.3807 12 11C12 9.61929 10.8807 8 9.5 8H7ZM8.5 9.5H9.5C10.0523 9.5 10.5 9.94772 10.5 10.5C10.5 11.0523 10.0523 11.5 9.5 11.5H8.5V9.5Z" fill="white"/><path d="M12.5 8V16H14.5C16.433 16 18 14.433 18 12.5C18 10.567 16.433 8 14.5 8H12.5ZM14 9.5H14.5C15.6046 9.5 16.5 10.3954 16.5 11.5C16.5 12.6046 15.6046 13.5 14.5 13.5H14V9.5Z" fill="white"/><path d="M19 8H22V9.5H20.5V11H22V12.5H20.5V16H19V8Z" fill="white"/></svg>
              Unduh Panduan Umum PKM 2026
            </a>
          </div>
        </div>

        <div class="panduan-header animate-up" style="animation-delay:0.1s;">
          <h2 class="panduan-title" style="font-size:24px;">Panduan Perbidang Program Kreativitas Mahasiswa</h2>
          <p class="panduan-text">Selain Panduan Umum, setiap skema atau bidang PKM memiliki pedoman teknis masing-masing yang memuat aturan, format proposal, dan kriteria khusus sesuai jenis kegiatan. Berikut adalah daftar Panduan Perbidang PKM yang dapat diunduh:</p>
          <div class="panduan-table-wrap" style="margin-top:20px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
            <table style="width:100%;border-collapse:collapse;min-width:800px;font-size:14px;">
              <thead style="background:#163966;color:#fff;text-align:center;">
                <tr><th style="padding:14px;border:1px solid #235c9e;width:5%;font-weight:600;">NO</th><th style="padding:14px;border:1px solid #235c9e;width:15%;font-weight:600;">JENIS PKM</th><th style="padding:14px;border:1px solid #235c9e;width:65%;font-weight:600;">PENJELASAN UMUM</th><th style="padding:14px;border:1px solid #235c9e;width:15%;font-weight:600;">PANDUAN</th></tr>
              </thead>
              <tbody style="background:#0b5dae;color:#fff;">
                <?php foreach ($guideFields as $index => $field): ?>
                <tr>
                  <td data-label="NO" style="padding:12px;border:1px solid #1a5a9c;text-align:center;font-weight:bold;"><?php echo $index + 1; ?></td>
                  <td data-label="JENIS PKM" style="padding:12px;border:1px solid #1a5a9c;text-align:center;font-weight:500;"><?php echo htmlspecialchars($field[0]); ?></td>
                  <td data-label="PENJELASAN" style="padding:12px;border:1px solid #1a5a9c;line-height:1.6;"><?php echo htmlspecialchars($field[1]); ?></td>
                  <td style="padding:12px;border:1px solid #1a5a9c;text-align:center;"><a href="<?php echo htmlspecialchars($field[2]); ?>" target="_blank" rel="noopener" style="color:#fff;text-decoration:none;font-weight:600;display:inline-block;padding:4px 8px;border:1px solid rgba(255,255,255,0.3);border-radius:4px;transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">Unduh Panduan</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="animate-up" style="animation-delay:0.2s;">
          <h2 style="font-size:20px;font-weight:700;color:var(--navy);margin-bottom:8px;">Jadwal Seleksi</h2>
          <p style="font-size:14px;color:var(--text-body);margin-bottom:16px;">Tahapan seleksi internal Program Kreativitas Mahasiswa.</p>
          <div class="timeline-steps">
            <?php foreach ($guideTimeline as $i => $step):
              $scheduled = isset($guideSchedule[$i]) ? $guideSchedule[$i] : null;
              $stepTitle = $scheduled && $scheduled['label'] ? $scheduled['label'] : $step['title'];
              $startDate = $scheduled && $scheduled['tanggal_mulai'] ? $scheduled['tanggal_mulai'] : '';
              $endDate = $scheduled && $scheduled['tanggal_selesai'] ? $scheduled['tanggal_selesai'] : '';
            ?>
            <article class="timeline-card <?php echo $i === 2 ? 'featured ' : ''; ?>reveal">
              <div class="timeline-step-number"><?php echo $i + 1; ?></div>
              <span class="timeline-card-icon"><?php echo $step['icon']; ?></span>
              <h3 class="timeline-card-title"><?php echo htmlspecialchars($stepTitle); ?></h3>
              <p class="timeline-card-desc"><?php echo htmlspecialchars($step['desc']); ?></p>
              <div class="timeline-card-date">
                <?php if ($startDate): ?>
                  <?php echo date('d M Y', strtotime($startDate)); ?>
                  <?php if ($endDate && $endDate !== $startDate): ?> - <?php echo date('d M Y', strtotime($endDate)); ?><?php endif; ?>
                <?php else: ?>Belum diatur<?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <div class="toast-wrap" id="toastWrap"></div>

  <script>
    const LS_KEY = 'pkm_sidebar';
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('main');
    const overlay = document.getElementById('overlay');
    function setCollapsed(c) {
      sidebar.classList.toggle('collapsed', c);
      main.classList.toggle('sidebar-collapsed', c);
      try { localStorage.setItem(LS_KEY, c ? '1' : '0'); } catch (e) {}
    }
    function toggleSidebar() { setCollapsed(!sidebar.classList.contains('collapsed')); }
    try { if (localStorage.getItem(LS_KEY) === '1') setCollapsed(true); } catch (e) {}
    function openMobile() { sidebar.classList.add('mobile-open'); overlay.classList.add('show'); document.body.style.overflow = 'hidden'; }
    function closeMobile() { sidebar.classList.remove('mobile-open'); overlay.classList.remove('show'); document.body.style.overflow = ''; }

    function switchTab(id, btn) {
      document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      document.getElementById('tab-' + id).classList.add('active');
      btn.classList.add('active');
    }
  </script>
</body>
</html>


