<?php
// pembimbing/index.php
// Halaman ini adalah dashboard utama pembimbing.
// Logika utamanya tetap sama, tetapi variabel dan urutan proses dibuat lebih jelas agar mudah dipahami.

session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

$userData = $_SESSION['user'];
$dosenId = $userData['id'];
$nama = $userData['nama'];
$peranDosen = isset($userData['peran_dosen']) ? $userData['peran_dosen'] : array();

if (!in_array('pembimbing', $peranDosen)) {
    header('Location: ../reviewer/index.php');
    exit;
}

require_once '../api/config.php';

$safeDosenId = mysqli_real_escape_string($conn, $dosenId);
$queryProposalList = "SELECT p.id, p.judul, p.tanggal_pengajuan, p.nuptk_dosen_pembimbing,
                            sk.nama_skema AS skema, sp.kode_status AS status,
                            m.nama AS mhs_nama, m.nim AS mhs_nim
                     FROM proposal p
                     LEFT JOIN skema_pkm sk ON sk.id = p.id_skema
                     LEFT JOIN status_proposal sp ON sp.id = p.id_status
                     LEFT JOIN mahasiswa m ON m.nim = p.nim_pengusul
                     WHERE p.nuptk_dosen_pembimbing = '$safeDosenId'
                       AND sp.kode_status != 'draft'
                     ORDER BY p.updated_at DESC";

$hasilProposalList = mysqli_query($conn, $queryProposalList);
$proposals = array();

if ($hasilProposalList) {
    while ($proposalRow = mysqli_fetch_assoc($hasilProposalList)) {
        $proposals[] = $proposalRow;
    }
}

$counts = array('total' => count($proposals), 'revisi' => 0, 'aktif' => 0, 'selesai' => 0);

foreach ($proposals as $proposal) {
    $statusCode = $proposal['status'];

    if ($statusCode === 'revisi_t2') {
        $counts['revisi']++;
    }

    if (in_array($statusCode, array('diajukan', 'direview_t2', 'review_t3', 'review_t2'))) {
        $counts['aktif']++;
    }

    if (in_array($statusCode, array('lolos', 'tolak', 'lolos_final', 'tidak_lolos'))) {
        $counts['selesai']++;
    }
}

function statusLabelPembimbing($status) {
    $labels = array(
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'direview_t2' => 'Review T2',
        'review_t2' => 'Review T2',
        'revisi_t2' => 'Perlu Revisi',
        'review_t3' => 'Penjurian T3',
        'lolos' => 'Lolos',
        'tolak' => 'Tidak Lolos',
        'lolos_final' => 'Lolos Final',
        'tidak_lolos' => 'Tidak Lolos'
    );

    return isset($labels[$status]) ? $labels[$status] : ($status ?: '—');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Pembimbing — PKM Center UPNYK</title>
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
    .greeting { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:20px 22px; border:1px solid var(--border); border-radius:18px; background:linear-gradient(135deg, rgba(11,78,148,0.06), rgba(16,185,129,0.03)); }
    .greeting-title { font-size:clamp(1.3rem,2vw,2rem); font-weight:800; color:var(--navy); margin-bottom:6px; }
    .greeting-sub { font-size:13px; color:var(--text-500); }
    .greeting-actions { display:flex; gap:10px; flex-wrap:wrap; }
    .status-badge { display:inline-flex; align-items:center; padding:6px 10px; border-radius:999px; font-weight:700; font-size:11px; }
    .badge-direview { background:rgba(245,158,11,.12); color:var(--gold); }
    .badge-revisi { background:rgba(239,68,68,.11); color:var(--c-tolak); }
    .badge-lolos { background:rgba(16,185,129,.12); color:var(--c-lolos); }
    .badge-tolak { background:rgba(239,68,68,.12); color:var(--c-tolak); }
    .stat-card{cursor:pointer}
    .stat-card:focus-visible{outline:3px solid var(--navy);outline-offset:3px}
    @media (max-width: 820px) { .greeting { display:block; } .greeting-actions { margin-top:12px; } }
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
          <a href="index.php" class="sidebar-link active">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="link-text">Dashboard</span>
          </a>
          <a href="mahasiswa.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <span class="link-text">Proposal Mahasiswa</span>
          </a>
          <a href="panduan.php" class="sidebar-link">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <span class="link-text">Panduan PKM</span>
          </a>
          <?php if (in_array('reviewer', $peranDosen)): ?>
          <a href="../reviewer/index.php" class="sidebar-link">
            <span class="link-text">Modul Reviewer</span>
          </a>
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
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
            <div class="sidebar-user-info">
              <div class="sidebar-user-name"><?php echo htmlspecialchars($nama); ?></div>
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
          <nav class="breadcrumb"><span class="breadcrumb-current">Dashboard</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info">
              <span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span>
              <span class="topbar-user-role">Pembimbing</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <div class="greeting animate-up">
          <div>
            <div class="greeting-title">Halo, <?php $nama_pecah = explode(' ', $nama); echo htmlspecialchars($nama_pecah[0]); ?> 👋</div>
            <div class="greeting-sub"><strong>Buka detail proposal, baca catatan reviewer, lalu tulis arahan pada catatan bimbingan.</strong></div>
            <div class="greeting-sub"><strong>Pilih status Ditindaklanjuti selama proses bimbingan masih berlangsung.</strong></div>
            <div class="greeting-sub"><strong>Pilih status Selesai jika proposal sudah disetujui dan siap lanjut ke tahapan berikutnya.</strong></div>
          </div>
          <div class="greeting-actions">
            <a href="mahasiswa.php" class="btn btn-primary">Lihat Proposal Mahasiswa</a>
            <a href="panduan.php" class="btn btn-outline-navy">Panduan PKM</a>
          </div>
        </div>

        <div class="stat-grid animate-up">
          <div class="stat-card">
            <div class="stat-icon ic-total"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div>
            <div class="stat-info"><div class="stat-value"><?php echo $counts['total']; ?></div><div class="stat-label">Total Proposal</div></div>
            <div class="stat-accent" style="background:var(--navy)"></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon ic-review"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div>
            <div class="stat-info"><div class="stat-value"><?php echo $counts['aktif']; ?></div><div class="stat-label">Sedang Berjalan</div></div>
            <div class="stat-accent" style="background:var(--gold)"></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon ic-revisi"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></div>
            <div class="stat-info"><div class="stat-value"><?php echo $counts['revisi']; ?></div><div class="stat-label">Perlu Revisi</div></div>
            <div class="stat-accent" style="background:var(--c-revisi)"></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon ic-lolos"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            <div class="stat-info"><div class="stat-value"><?php echo $counts['selesai']; ?></div><div class="stat-label">Selesai</div></div>
            <div class="stat-accent" style="background:var(--c-lolos)"></div>
          </div>
        </div>

        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">Proposal Bimbingan</div>
            <a href="mahasiswa.php" class="btn btn-primary btn-sm">Lihat Mahasiswa</a>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($proposals): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Mahasiswa / NIM</th>
                  <th>Judul</th>
                  <th>Skema</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($proposals as $i => $proposal): ?>
                <tr>
                  <td><?php echo $i + 1; ?></td>
                  <td><strong><?php echo htmlspecialchars($proposal['mhs_nama']); ?></strong><br><small><?php echo htmlspecialchars($proposal['mhs_nim']); ?></small></td>
                  <td><?php echo htmlspecialchars($proposal['judul']); ?></td>
                  <td><span class="badge-skema"><?php echo htmlspecialchars($proposal['skema']); ?></span></td>
                  <td><span class="badge <?php echo $proposal['status'] === 'revisi_t2' ? 'badge-revisi' : 'badge-direview'; ?>"><?php echo htmlspecialchars(statusLabelPembimbing($proposal['status'])); ?></span></td>
                  <td><a href="proposal-detail.php?id=<?php echo (int)$proposal['id']; ?>" class="btn btn-secondary btn-sm">Lihat Detail</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
              <div class="empty-title">Belum ada proposal bimbingan</div>
              <div class="empty-subtitle">Proposal mahasiswa yang mencantumkan NUPTK Anda akan tampil di sini.</div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <script>
    const statDestinations = [
      'mahasiswa.php',
      'mahasiswa.php?status=aktif',
      'mahasiswa.php?status=revisi_t2',
      'mahasiswa.php?status=selesai'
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

    function openMobile(){document.getElementById('sidebar').classList.add('mobile-open');document.getElementById('overlay').classList.add('show')}
    function closeMobile(){document.getElementById('sidebar').classList.remove('mobile-open');document.getElementById('overlay').classList.remove('show')}
    function toggleSidebar(){var s=document.getElementById('sidebar'); if(s){s.classList.toggle('collapsed');}}
  </script>
</body>
</html>
