<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin'));

$adminNama = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Admin PKM';
$activePage = 'admin-internal';
$pesan = '';
$jenisPesan = '';
$nama = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email = isset($_POST['email']) ? trim(strtolower($_POST['email'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($nama === '' || $email === '' || $password === '') {
        $pesan = 'Nama, email, dan kata sandi wajib diisi.';
        $jenisPesan = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $jenisPesan = 'danger';
    } elseif (strlen($password) < 8) {
        $pesan = 'Kata sandi minimal 8 karakter.';
        $jenisPesan = 'danger';
    } else {
        $check = mysqli_prepare($conn, 'SELECT id FROM admin WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        $existing = mysqli_stmt_get_result($check);

        if ($existing && mysqli_num_rows($existing) > 0) {
            $pesan = 'Email sudah digunakan akun admin lain.';
            $jenisPesan = 'danger';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO admin (nama, email, password, role_admin) VALUES (?, ?, ?, 'admin_pkm')");
            mysqli_stmt_bind_param($insert, 'sss', $nama, $email, $passwordHash);
            if (mysqli_stmt_execute($insert)) {
                $pesan = 'Akun Admin PKM berhasil dibuat.';
                $jenisPesan = 'success';
                $nama = '';
                $email = '';
            } else {
                $pesan = 'Akun gagal dibuat. Periksa kembali data yang dimasukkan.';
                $jenisPesan = 'danger';
            }
        }
    }
}

$admins = array();
$result = mysqli_query($conn, 'SELECT id, nama, email, role_admin, created_at FROM admin ORDER BY role_admin, nama');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $admins[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Internal — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.2" rel="stylesheet">
  <style>
    .password-field{position:relative}
    .password-field .form-control{padding-right:44px}
    .password-visibility-toggle{position:absolute;top:50%;right:10px;display:flex;align-items:center;justify-content:center;width:28px;height:28px;padding:4px;transform:translateY(-50%);border:0;background:transparent;color:var(--text-500)}
    .password-visibility-toggle:hover{color:var(--navy)}
    .password-visibility-toggle svg{width:18px;height:18px}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Admin Internal</span></nav>
        </div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Super Administrator</span></div></div></div>
      </header>
      <main class="page-content">
        <div class="page-header"><div class="page-title">Admin Internal</div><div class="page-subtitle">Kelola akun Admin PKM yang bertugas memeriksa proposal Tahap 1 dan menugaskan reviewer.</div></div>
        <div class="card" style="max-width:760px;margin-bottom:20px">
          <div class="card-header"><div class="card-title">Tambah Admin PKM</div></div>
          <div class="card-body">
            <?php if ($pesan !== ''): ?><div class="info-box <?php echo $jenisPesan === 'success' ? 'success' : 'danger'; ?>" style="margin-bottom:16px"><?php echo htmlspecialchars($pesan); ?></div><?php endif; ?>
            <form method="POST">
              <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
                <div class="form-group"><label class="form-label">Nama Lengkap</label><input class="form-control" name="nama" value="<?php echo htmlspecialchars($nama); ?>" required></div>
                <div class="form-group"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required></div>
                <div class="form-group"><label class="form-label" for="password">Kata Sandi</label><div class="password-field"><input class="form-control" type="password" id="password" name="password" minlength="8" required><button class="password-visibility-toggle" type="button" onclick="togglePasswordVisibility('password', this)" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><svg class="eye-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="eye-off-icon" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.25 0 9.75 7 9.75 7a16 16 0 01-3.1 3.8M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 7 9.75 7c1.1 0 2.1-.2 3-.6"/></svg></button></div></div>
              </div>
              <div class="action-bar" style="margin-top:18px"><button type="submit" class="btn btn-primary">Buat Akun Admin PKM</button></div>
            </form>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div class="card-title">Daftar Admin</div></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Dibuat</th></tr></thead>
              <tbody>
                <?php foreach ($admins as $account): ?>
                <tr>
                  <td><?php echo htmlspecialchars($account['nama']); ?></td>
                  <td><?php echo htmlspecialchars($account['email']); ?></td>
                  <td><?php echo $account['role_admin'] === 'super_admin' ? 'Super Admin' : 'Admin PKM'; ?></td>
                  <td><?php echo $account['created_at'] ? date('d M Y', strtotime($account['created_at'])) : '—'; ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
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
