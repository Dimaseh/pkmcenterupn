<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'dosen') {
    header('Location: ../login.php');
    exit;
}

$user = $_SESSION['user'];
$peranDosen = isset($user['peran_dosen']) ? $user['peran_dosen'] : array();
if (!in_array('pembimbing', $peranDosen)) {
    header('Location: ../login.php');
    exit;
}

require_once '../api/config.php';
$dosenId = isset($user['identitas']) && $user['identitas'] != '' ? $user['identitas'] : $user['id'];
$nama = isset($user['nama']) ? $user['nama'] : 'Dosen Pembimbing';
$pesan = '';
$jenisPesan = 'danger';

if (!isset($_SESSION['csrf_ubah_sandi_pembimbing'])) {
    $_SESSION['csrf_ubah_sandi_pembimbing'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
    $passwordLama = isset($_POST['password_lama']) ? (string)$_POST['password_lama'] : '';
    $passwordBaru = isset($_POST['password_baru']) ? (string)$_POST['password_baru'] : '';
    $konfirmasi = isset($_POST['konfirmasi_password']) ? (string)$_POST['konfirmasi_password'] : '';

    if (!hash_equals($_SESSION['csrf_ubah_sandi_pembimbing'], $csrfToken)) {
        $pesan = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif ($passwordLama === '' || $passwordBaru === '' || $konfirmasi === '') {
        $pesan = 'Semua kolom kata sandi wajib diisi.';
    } elseif (strlen($passwordBaru) < 8) {
        $pesan = 'Kata sandi baru minimal 8 karakter.';
    } elseif (!hash_equals($passwordBaru, $konfirmasi)) {
        $pesan = 'Konfirmasi kata sandi baru tidak sama.';
    } else {
        $select = mysqli_prepare($conn, 'SELECT password FROM dosen WHERE nuptk = ? LIMIT 1');
        if ($select) {
            mysqli_stmt_bind_param($select, 's', $dosenId);
            mysqli_stmt_execute($select);
            mysqli_stmt_bind_result($select, $passwordTersimpan);
            $akunDitemukan = mysqli_stmt_fetch($select);
            mysqli_stmt_close($select);

            $passwordLamaValid = $akunDitemukan && (
                password_verify($passwordLama, $passwordTersimpan) ||
                hash_equals((string)$passwordTersimpan, $passwordLama)
            );

            if (!$akunDitemukan) {
                $pesan = 'Akun dosen tidak ditemukan.';
            } elseif (!$passwordLamaValid) {
                $pesan = 'Kata sandi saat ini tidak sesuai.';
            } else {
                $passwordHash = password_hash($passwordBaru, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conn, 'UPDATE dosen SET password = ? WHERE nuptk = ?');
                if ($update) {
                    mysqli_stmt_bind_param($update, 'ss', $passwordHash, $dosenId);
                    if (mysqli_stmt_execute($update)) {
                        $pesan = 'Kata sandi berhasil diubah.';
                        $jenisPesan = 'success';
                        $_SESSION['csrf_ubah_sandi_pembimbing'] = bin2hex(random_bytes(32));
                    } else {
                        $pesan = 'Kata sandi gagal diubah. Silakan coba kembali.';
                    }
                    mysqli_stmt_close($update);
                } else {
                    $pesan = 'Kata sandi gagal diubah. Silakan coba kembali.';
                }
            }
        } else {
            $pesan = 'Kata sandi gagal diubah. Silakan coba kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ubah Kata Sandi — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .pembimbing-sidebar { background:var(--navy); color:#fff; }
    .pembimbing-sidebar .sidebar-header { border-bottom:1px solid rgba(255,255,255,0.10); }
    .pembimbing-sidebar .sidebar-brand-name, .pembimbing-sidebar .sidebar-brand-sub, .pembimbing-sidebar .sidebar-link, .pembimbing-sidebar .sidebar-user-name, .pembimbing-sidebar .sidebar-user-role, .pembimbing-sidebar .nav-icon { color:#fff; }
    .pembimbing-sidebar .sidebar-link { color:rgba(255,255,255,0.72); }
    .pembimbing-sidebar .sidebar-link:hover { background:rgba(255,255,255,0.10); color:#fff; }
    .pembimbing-sidebar .sidebar-link.active { background:rgba(255,255,255,0.15); color:#fff; }
    .pembimbing-sidebar .sidebar-link.active::before { background:var(--gold); }
    .pembimbing-sidebar .sidebar-user { background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.08); }
    .pembimbing-sidebar .sidebar-sep { background:rgba(255,255,255,0.08); }
    .password-field { position:relative; }
    .password-field .form-control { padding-right:44px; }
    .password-visibility-toggle { position:absolute; top:50%; right:10px; display:flex; align-items:center; justify-content:center; width:28px; height:28px; padding:4px; transform:translateY(-50%); border:0; background:transparent; color:var(--text-500); }
    .password-visibility-toggle:hover { color:var(--navy); }
    .password-visibility-toggle svg { width:18px; height:18px; }
  </style>
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <aside class="sidebar pembimbing-sidebar" id="sidebar">
      <div class="sidebar-inner">
        <div class="sidebar-header">
          <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo" onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
          <div class="sidebar-brand"><div class="sidebar-brand-name">PKM Center</div><div class="sidebar-brand-sub">Panel Pembimbing</div></div>
        </div>
        <nav class="sidebar-nav">
          <a href="index.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg><span class="link-text">Dashboard</span></a>
          <a href="mahasiswa.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg><span class="link-text">Proposal Mahasiswa</span></a>
          <a href="panduan.php" class="sidebar-link"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg><span class="link-text">Panduan PKM</span></a>
          <?php if (in_array('reviewer', $peranDosen)): ?><a href="../reviewer/index.php" class="sidebar-link"><span class="link-text">Modul Reviewer</span></a><?php endif; ?>
          <div class="sidebar-sep"></div>
          <a href="ubah-sandi.php" class="sidebar-link active"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg><span class="link-text">Ubah kata sandi</span></a>
          <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)"><svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg><span class="link-text">Logout</span></a>
        </nav>
        <div class="sidebar-footer"><div class="sidebar-user"><img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar"><div class="sidebar-user-info"><div class="sidebar-user-name"><?php echo htmlspecialchars($nama); ?></div><div class="sidebar-user-role"><?php echo htmlspecialchars($dosenId); ?> · Pembimbing</div></div></div></div>
      </div>
    </aside>
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left"><button class="btn-hamburger" onclick="openMobile()" aria-label="Buka menu"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button><button class="btn-sidebar-toggle" onclick="toggleSidebar()" aria-label="Ciutkan sidebar"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button><nav class="breadcrumb"><a href="index.php">Dashboard</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Ubah Kata Sandi</span></nav></div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($nama); ?></span><span class="topbar-user-role">Pembimbing</span></div><img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar"></div></div>
      </header>
      <main class="page-content">
        <div class="page-header"><div class="page-title">Ubah Kata Sandi</div><div class="page-subtitle">Perbarui kata sandi akun dosen pembimbing Anda.</div></div>
        <div class="card" style="max-width:620px;">
          <div class="card-header"><div class="card-title">Keamanan Akun</div></div>
          <div class="card-body">
            <?php if ($pesan !== ''): ?><div class="info-box <?php echo $jenisPesan; ?>" style="margin-bottom:16px;"><?php echo htmlspecialchars($pesan); ?></div><?php endif; ?>
            <form method="POST" autocomplete="off">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_ubah_sandi_pembimbing']); ?>">
              <div class="form-group"><label class="form-label" for="password_lama">Kata sandi saat ini</label><div class="password-field"><input class="form-control" type="password" id="password_lama" name="password_lama" autocomplete="current-password" required><button class="password-visibility-toggle" type="button" onclick="togglePasswordVisibility('password_lama', this)" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><svg class="eye-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="eye-off-icon" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16 16 0 01-3.1 3.8M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 7 9.75 7c1.1 0 2.1-.2 3-.6"/></svg></button></div></div>
              <div class="form-group"><label class="form-label" for="password_baru">Kata sandi baru</label><div class="password-field"><input class="form-control" type="password" id="password_baru" name="password_baru" minlength="8" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" onclick="togglePasswordVisibility('password_baru', this)" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><svg class="eye-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="eye-off-icon" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16 16 0 01-3.1 3.8M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 7 9.75 7c1.1 0 2.1-.2 3-.6"/></svg></button></div></div>
              <div class="form-group"><label class="form-label" for="konfirmasi_password">Konfirmasi kata sandi baru</label><div class="password-field"><input class="form-control" type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" onclick="togglePasswordVisibility('konfirmasi_password', this)" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><svg class="eye-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="eye-off-icon" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16 16 0 01-3.1 3.8M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 7 9.75 7c1.1 0 2.1-.2 3-.6"/></svg></button></div></div>
              <div class="action-bar" style="justify-content:flex-end;gap:8px;margin-top:20px;"><a href="index.php" class="btn btn-secondary">Batal</a><button type="submit" class="btn btn-primary">Simpan Kata Sandi</button></div>
            </form>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <script>
    var sidebar = document.getElementById('sidebar');
    var main = document.getElementById('main');
    var overlay = document.getElementById('overlay');
    function setCollapsed(collapsed) {
      sidebar.classList.toggle('collapsed', collapsed);
      main.classList.toggle('sidebar-collapsed', collapsed);
      try { localStorage.setItem('pkm_sidebar', collapsed ? '1' : '0'); } catch (error) {}
    }
    function toggleSidebar() { setCollapsed(!sidebar.classList.contains('collapsed')); }
    function openMobile() {
      sidebar.classList.add('mobile-open');
      overlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }
    function closeMobile() {
      sidebar.classList.remove('mobile-open');
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    }
    try { if (localStorage.getItem('pkm_sidebar') === '1') setCollapsed(true); } catch (error) {}

    function togglePasswordVisibility(inputId, button) {
      var input = document.getElementById(inputId);
      var showIcon = button.querySelector('.eye-icon');
      var hideIcon = button.querySelector('.eye-off-icon');
      var showPassword = input.type === 'password';
      input.type = showPassword ? 'text' : 'password';
      showIcon.style.display = showPassword ? 'none' : 'block';
      hideIcon.style.display = showPassword ? 'block' : 'none';
      button.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      button.setAttribute('title', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      button.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
    }
  </script>
</body>
</html>