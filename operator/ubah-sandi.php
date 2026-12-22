<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin'));

$user = $_SESSION['user'];
$adminId = (int)$user['id'];
$adminNama = isset($user['nama']) ? $user['nama'] : 'Super Administrator';
$activePage = 'ubah-sandi';
$pesan = '';
$jenisPesan = 'danger';

if (!isset($_SESSION['csrf_ubah_sandi_admin'])) {
    $_SESSION['csrf_ubah_sandi_admin'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
    $passwordLama = isset($_POST['password_lama']) ? (string)$_POST['password_lama'] : '';
    $passwordBaru = isset($_POST['password_baru']) ? (string)$_POST['password_baru'] : '';
    $konfirmasi = isset($_POST['konfirmasi_password']) ? (string)$_POST['konfirmasi_password'] : '';

    if (!hash_equals($_SESSION['csrf_ubah_sandi_admin'], $csrfToken)) {
        $pesan = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif ($passwordLama === '' || $passwordBaru === '' || $konfirmasi === '') {
        $pesan = 'Semua kolom kata sandi wajib diisi.';
    } elseif (strlen($passwordBaru) < 8) {
        $pesan = 'Kata sandi baru minimal 8 karakter.';
    } elseif (!hash_equals($passwordBaru, $konfirmasi)) {
        $pesan = 'Konfirmasi kata sandi baru tidak sama.';
    } else {
        $select = mysqli_prepare($conn, 'SELECT password FROM admin WHERE id = ? LIMIT 1');
        if ($select) {
            mysqli_stmt_bind_param($select, 'i', $adminId);
            mysqli_stmt_execute($select);
            mysqli_stmt_bind_result($select, $passwordTersimpan);
            $akunDitemukan = mysqli_stmt_fetch($select);
            mysqli_stmt_close($select);

            $passwordLamaValid = $akunDitemukan && (
                password_verify($passwordLama, $passwordTersimpan) ||
                hash_equals((string)$passwordTersimpan, $passwordLama)
            );

            if (!$akunDitemukan) {
                $pesan = 'Akun administrator tidak ditemukan.';
            } elseif (!$passwordLamaValid) {
                $pesan = 'Kata sandi saat ini tidak sesuai.';
            } else {
                $passwordHash = password_hash($passwordBaru, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conn, 'UPDATE admin SET password = ? WHERE id = ?');
                if ($update) {
                    mysqli_stmt_bind_param($update, 'si', $passwordHash, $adminId);
                    if (mysqli_stmt_execute($update)) {
                        $pesan = 'Kata sandi berhasil diubah.';
                        $jenisPesan = 'success';
                        $_SESSION['csrf_ubah_sandi_admin'] = bin2hex(random_bytes(32));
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
  <title>Ubah Kata Sandi — Super Admin PKM Center</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.2" rel="stylesheet">
  <style>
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
    <?php include '_sidebar.php'; ?>
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()" aria-label="Buka menu"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()" aria-label="Ciutkan sidebar"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Ubah Kata Sandi</span></nav>
        </div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Super Administrator</span></div></div></div>
      </header>
      <main class="page-content">
        <div class="page-header"><div class="page-title">Ubah Kata Sandi</div><div class="page-subtitle">Perbarui kata sandi akun Super Admin Anda.</div></div>
        <div class="card" style="max-width:620px;">
          <div class="card-header"><div class="card-title">Keamanan Akun</div></div>
          <div class="card-body">
            <?php if ($pesan !== ''): ?><div class="info-box <?php echo $jenisPesan; ?>" style="margin-bottom:16px;"><?php echo htmlspecialchars($pesan); ?></div><?php endif; ?>
            <form method="POST" autocomplete="off">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_ubah_sandi_admin']); ?>">
              <?php foreach (array('password_lama' => array('Kata sandi saat ini', 'current-password'), 'password_baru' => array('Kata sandi baru', 'new-password'), 'konfirmasi_password' => array('Konfirmasi kata sandi baru', 'new-password')) as $fieldName => $field): ?>
              <div class="form-group"><label class="form-label" for="<?php echo $fieldName; ?>"><?php echo $field[0]; ?></label><div class="password-field"><input class="form-control" type="password" id="<?php echo $fieldName; ?>" name="<?php echo $fieldName; ?>" autocomplete="<?php echo $field[1]; ?>" <?php echo $fieldName === 'password_lama' ? '' : 'minlength="8"'; ?> required><button class="password-visibility-toggle" type="button" onclick="togglePasswordVisibility('<?php echo $fieldName; ?>', this)" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><svg class="eye-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="eye-off-icon" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16 16 0 01-3.1 3.8M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 7 9.75 7c1.1 0 2.1-.2 3-.6"/></svg></button></div></div>
              <?php endforeach; ?>
              <div class="action-bar" style="justify-content:flex-end;gap:8px;margin-top:20px;"><a href="index.php" class="btn btn-secondary">Batal</a><button type="submit" class="btn btn-primary">Simpan Kata Sandi</button></div>
            </form>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <?php include '_footer.php'; ?>
  <script>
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