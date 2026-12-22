<?php
// login.php
// File ini menjadi halaman masuk sistem secara umum.
// Urutan logikanya:
// 1. cek apakah user sudah login
// 2. jika sudah login, arahkan sesuai role
// 3. jika belum login, tampilkan form login

session_start();

// Jika ada parameter logout, maka hapus session dan kembalikan ke halaman beranda
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Jika user sudah punya sesi login, tentukan halaman tujuan sesuai role
if (isset($_SESSION['user'])) {
    $roleUser = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';

    if ($roleUser == 'mahasiswa') {
        $halamanTujuan = 'mahasiswa/indexmhs.php';
    } else if ($roleUser == 'dosen') {
        $peranDosen = isset($_SESSION['user']['peran_dosen']) ? $_SESSION['user']['peran_dosen'] : array('reviewer');
        $halamanTujuan = in_array('reviewer', $peranDosen) ? 'reviewer/index.php' : 'pembimbing/index.php';
    } else if ($roleUser == 'admin') {
        $halamanTujuan = 'operator/index.php';
    } else {
        $halamanTujuan = 'login.php';
    }

    header('Location: ' . $halamanTujuan);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Login Sistem Seleksi Internal PKM Center UPN Veteran Yogyakarta" />
  <title>Login — PKM Center UPNYK</title>
  <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
  <style>
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    :root {
      --primary: #0556AF;
      --primary-dark: #044494;
      --primary-light: #EBF3FF;
      --accent: #F59E0B;
      --danger: #EF4444;
      --success: #10B981;
      --gray-100: #F1F5F9;
      --gray-200: #E2E8F0;
      --gray-400: #94A3B8;
      --gray-500: #64748B;
      --gray-600: #475569;
      --gray-800: #1E293B;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      min-height: 100vh;
      display: flex;
      background: #0a3d8f;
    }

    /* Left Panel */
    .left-panel {
      display: none;
      width: 46%;
      background: linear-gradient(155deg, #0556AF 0%, #0a3d8f 50%, #062e6e 100%);
      position: relative;
      overflow: hidden;
      padding: 40px;
      flex-direction: column;
      justify-content: space-between;
    }

    @media (min-width: 900px) {
      .left-panel {
        display: flex;
      }
    }

    .left-panel::before {
      content: '';
      position: absolute;
      top: -80px;
      right: -80px;
      width: 300px;
      height: 300px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
    }

    .left-panel::after {
      content: '';
      position: absolute;
      bottom: -100px;
      left: -60px;
      width: 360px;
      height: 360px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.04);
    }

    .left-brand {
      display: flex;
      align-items: center;
      gap: 14px;
      position: relative;
      z-index: 1;
    }

    .left-brand img {
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: #fff;
      padding: 5px;
      object-fit: contain;
    }

    .left-brand-text .title {
      font-size: 14px;
      font-weight: 800;
      color: #fff;
    }

    .left-brand-text .sub {
      font-size: 12px;
      color: rgba(255, 255, 255, 0.6);
    }

    .left-hero {
      position: relative;
      z-index: 1;
    }

    .left-hero h2 {
      font-size: 32px;
      font-weight: 800;
      color: #fff;
      line-height: 1.2;
      margin-bottom: 16px;
    }

    .left-hero h2 span {
      color: var(--accent);
    }

    .left-hero p {
      font-size: 14px;
      color: rgba(255, 255, 255, 0.70);
      line-height: 1.7;
      max-width: 340px;
    }

    .feature-list {
      list-style: none;
      margin-top: 28px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .feature-list li {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 13px;
      color: rgba(255, 255, 255, 0.80);
    }

    .feature-list li span.icon {
      width: 32px;
      height: 32px;
      background: rgba(255, 255, 255, 0.12);
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      font-size: 16px;
    }

    .left-footer {
      font-size: 12px;
      color: rgba(255, 255, 255, 0.40);
      position: relative;
      z-index: 1;
    }

    /* Right Panel */
    .right-panel {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: #F0F4F8;
    }

    .login-box {
      background: #fff;
      border-radius: 24px;
      padding: 36px 32px;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 8px 40px rgba(5, 86, 175, 0.12);
    }

    .login-header {
      text-align: center;
      margin-bottom: 28px;
    }

    .login-logo-wrap {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 68px;
      height: 68px;
      background: var(--primary-light);
      border-radius: 18px;
      margin-bottom: 16px;
    }

    .login-logo-wrap img {
      width: 46px;
      height: 46px;
      object-fit: contain;
    }

    .login-title {
      font-size: 20px;
      font-weight: 800;
      color: var(--gray-800);
      margin-bottom: 6px;
    }

    .login-sub {
      font-size: 13px;
      color: var(--gray-500);
    }

    /* Role Selector */
    .role-selector {
      display: flex;
      background: var(--gray-100);
      border-radius: 12px;
      padding: 4px;
      gap: 2px;
      margin-bottom: 24px;
    }

    .role-btn {
      flex: 1;
      padding: 8px 6px;
      border-radius: 9px;
      border: none;
      background: none;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 12px;
      font-weight: 600;
      color: var(--gray-500);
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
    }

    .role-btn .role-icon {
      font-size: 18px;
    }

    .role-btn.active {
      background: #fff;
      color: var(--primary);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    /* Form */
    .form-group {
      margin-bottom: 16px;
    }

    .form-label {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: var(--gray-600);
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper .input-icon {
      position: absolute;
      left: 13px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray-400);
      pointer-events: none;
    }

    .input-wrapper .input-icon svg {
      width: 17px;
      height: 17px;
    }

    .form-input {
      width: 100%;
      padding: 11px 14px 11px 40px;
      border: 1.5px solid var(--gray-200);
      border-radius: 12px;
      font-size: 13.5px;
      font-family: 'Plus Jakarta Sans', sans-serif;
      color: var(--gray-800);
      background: #fff;
      outline: none;
      transition: all 0.2s;
    }

    .form-input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(5, 86, 175, 0.10);
    }

    .form-input.is-error {
      border-color: var(--danger);
    }

    .toggle-pwd {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--gray-400);
      padding: 4px;
      border-radius: 6px;
      transition: all 0.2s;
    }

    .toggle-pwd:hover {
      color: var(--primary);
    }

    .toggle-pwd svg {
      width: 17px;
      height: 17px;
    }

    .error-msg {
      font-size: 12px;
      color: var(--danger);
      margin-top: 5px;
      display: none;
      align-items: center;
      gap: 4px;
    }

    .error-msg.show {
      display: flex;
    }

    .form-options {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 20px;
      font-size: 12.5px;
    }

    .remember-label {
      display: flex;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      color: var(--gray-600);
      font-weight: 500;
    }

    .remember-label input[type="checkbox"] {
      width: 15px;
      height: 15px;
      accent-color: var(--primary);
      cursor: pointer;
    }

    .forgot-link {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }

    .forgot-link:hover {
      text-decoration: underline;
    }

    /* Alert Box */
    .alert-box {
      display: none;
      align-items: center;
      gap: 10px;
      padding: 12px 14px;
      border-radius: 10px;
      font-size: 13px;
      margin-bottom: 16px;
    }

    .alert-box.show {
      display: flex;
    }

    .alert-box.error {
      background: #FEE2E2;
      color: #991B1B;
    }

    .alert-box svg {
      width: 18px;
      height: 18px;
      flex-shrink: 0;
    }

    /* Submit Button */
    .btn-login {
      width: 100%;
      padding: 13px;
      background: var(--primary);
      color: #fff;
      border: none;
      border-radius: 12px;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      position: relative;
    }

    .btn-login:hover {
      background: var(--primary-dark);
      transform: translateY(-1px);
      box-shadow: 0 4px 16px rgba(5, 86, 175, 0.30);
    }

    .btn-login:active {
      transform: translateY(0);
    }

    .btn-login.loading {
      pointer-events: none;
      opacity: 0.85;
    }

    .spinner {
      display: none;
      width: 18px;
      height: 18px;
      border: 2.5px solid rgba(255, 255, 255, 0.3);
      border-top-color: #fff;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
    }

    .btn-login.loading .spinner {
      display: block;
    }

    .btn-login.loading .btn-text {
      opacity: 0.7;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    .back-link {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 12.5px;
      color: var(--gray-500);
      text-decoration: none;
      margin-top: 20px;
      justify-content: center;
      transition: all 0.2s;
      font-weight: 500;
    }

    .back-link:hover {
      color: var(--primary);
    }

    .back-link svg {
      width: 15px;
      height: 15px;
    }

    /* Hint Box (test credentials) */
    .hint-box {
      margin-top: 20px;
      background: var(--primary-light);
      border-radius: 10px;
      padding: 12px 14px;
      font-size: 12px;
      color: var(--primary);
    }

    .hint-box strong {
      font-weight: 700;
      display: block;
      margin-bottom: 6px;
    }

    .hint-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 3px;
    }

    .hint-row code {
      background: rgba(5, 86, 175, 0.10);
      padding: 1px 6px;
      border-radius: 4px;
      font-size: 11px;
      cursor: pointer;
    }
  </style>
</head>

<body>

  <!-- Left Panel -->
  <div class="left-panel">
    <div class="left-brand">
      <img src="assets/images/logo.png" alt="Logo PKM Center" onerror="this.style.display='none'">
      <div class="left-brand-text">
        <div class="title">PKM CENTER UPNYK</div>
        <div class="sub">Sistem Seleksi Internal Proposal</div>
      </div>
    </div>

    <div class="left-hero">
      <h2>Wujudkan Inovasimu<br>Bersama <span>PKM</span> 2026</h2>
      <p>Platform manajemen seleksi internal proposal Program Kreativitas Mahasiswa UPN Veteran Yogyakarta — mulai dari
        pengajuan hingga pengumuman hasil seleksi.</p>
      <ul class="feature-list">
        <li>
          <span class="icon">📋</span>
          Ajukan & kelola proposal PKM dengan mudah
        </li>
        <li>
          <span class="icon">🔍</span>
          Pantau status seleksi secara real-time
        </li>
        <li>
          <span class="icon">💬</span>
          Terima feedback langsung dari reviewer
        </li>
        <li>
          <span class="icon">🏆</span>
          Raih kesempatan menuju PIMNAS
        </li>
      </ul>
    </div>

    <div class="left-footer">
      © 2026 PKM Center UPN Veteran Yogyakarta
    </div>
  </div>

  <!-- Right Panel -->
  <div class="right-panel">
    <div class="login-box">

      <div class="login-header">
        <div class="login-logo-wrap">
          <img src="assets/images/logo.png" alt="Logo"
            onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2246%22 height=%2246%22 viewBox=%220 0 24 24%22 fill=%22%230556AF%22><path d=%22M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5%22/></svg>'">
        </div>
        <h1 class="login-title">Masuk ke Sistem PKM</h1>
        <p class="login-sub">Pilih role untuk masuk ke akun anda</p>
      </div>

      <!-- Role Selector -->
      <div class="role-selector" id="roleSelector">
        <button class="role-btn active" onclick="selectRole('mahasiswa', this)" id="role-mahasiswa">
          <span class="role-icon">🎓</span>
          Mahasiswa
        </button>
        <button class="role-btn" onclick="selectRole('dosen', this)" id="role-dosen">
          <span class="role-icon">👨‍🏫</span>
          Dosen
        </button>
        <button class="role-btn" onclick="selectRole('admin', this)" id="role-admin">
          <span class="role-icon">⚙️</span>
          Admin PKM
        </button>
      </div>

      <!-- Alert Error -->
      <div class="alert-box error" id="alertBox">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
            <span id="alertText">NIM / Email / NUPTK atau kata sandi salah. Periksa kembali.</span>
      </div>

      <!-- Form -->
      <form id="loginForm" onsubmit="handleLogin(event)" novalidate>

        <div class="form-group">
          <label class="form-label" for="nimInput" id="nimLabel">NIM / Email</label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
              </svg>
            </span>
            <input type="text" id="nimInput" class="form-input" placeholder="Masukkan NIM atau Email"
              autocomplete="username" required />
          </div>
          <div class="error-msg" id="nimError">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:13px;height:13px">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            NIM / Email tidak boleh kosong.
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="pwInput">Kata Sandi</label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
            </span>
            <input type="password" id="pwInput" class="form-input" placeholder="Masukkan kata sandi"
              autocomplete="current-password" required />
            <button type="button" class="toggle-pwd" onclick="togglePwd()" id="eyeBtn">
              <svg id="eyeShow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
              <svg id="eyeHide" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 011.76-3.043m1.708-1.71A9.956 9.956 0 0112 5c4.478 0 8.269 2.944 9.542 7a9.956 9.956 0 01-4.293 5.293M15 12a3 3 0 11-6 0 3 3 0 016 0zM3 3l18 18" />
              </svg>
            </button>
          </div>
          <div class="error-msg" id="pwError">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:13px;height:13px">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Kata sandi tidak boleh kosong.
          </div>
        </div>

        <div class="form-options">
          <label class="remember-label">
            <input type="checkbox" id="rememberMe" />
            Ingat saya
          </label>
          <a href="#" class="forgot-link">Lupa kata sandi?</a>
        </div>

        <button type="submit" class="btn-login" id="btnLogin">
          <div class="spinner"></div>
          <span class="btn-text">Masuk Sekarang</span>
          <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="arrow-icon">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
          </svg>
        </button>

      </form>

      <div style="text-align: center; margin-top: 24px; font-size: 13.5px; color: var(--gray-600);">
        Belum punya akun? <a href="register.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Daftar di sini</a>
      </div>

      <a href="index.php" class="back-link">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Kembali ke Beranda
      </a>

    </div>
  </div>

  <script>
    let activeRole = 'mahasiswa';

    function selectRole(role, button) {
      activeRole = role;
      document.querySelectorAll('.role-btn').forEach(item => item.classList.remove('active'));
      button.classList.add('active');

      const labels = {
        mahasiswa: 'NIM / Email',
        dosen: 'NUPTK / Email',
        admin: 'Email Admin'
      };

      const placeholders = {
        mahasiswa: 'Masukkan NIM atau Email',
        dosen: 'Masukkan NUPTK atau Email',
        admin: 'Masukkan email admin'
      };

      document.getElementById('nimLabel').textContent = labels[role];
      document.getElementById('nimInput').placeholder = placeholders[role];
      clearErrors();
    }

    function togglePwd() {
      const input = document.getElementById('pwInput');
      const eyeShow = document.getElementById('eyeShow');
      const eyeHide = document.getElementById('eyeHide');

      if (input.type === 'password') {
        input.type = 'text';
        eyeShow.style.display = 'none';
        eyeHide.style.display = 'block';
      } else {
        input.type = 'password';
        eyeShow.style.display = 'block';
        eyeHide.style.display = 'none';
      }
    }

    function fillCreds(nim, password) {
      document.getElementById('nimInput').value = nim;
      document.getElementById('pwInput').value = password;

      if (nim === 'user') document.getElementById('role-mahasiswa').click();
      if (nim === 'dosen') document.getElementById('role-dosen').click();
      if (nim === 'admin') document.getElementById('role-admin').click();
    }

    function clearErrors() {
      ['nimInput', 'pwInput'].forEach(id => document.getElementById(id).classList.remove('is-error'));
      ['nimError', 'pwError'].forEach(id => document.getElementById(id).classList.remove('show'));
      document.getElementById('alertBox').classList.remove('show');
    }

    async function handleLogin(event) {
      event.preventDefault();
      clearErrors();

      const username = document.getElementById('nimInput').value.trim();
      const password = document.getElementById('pwInput').value;
      let isValid = true;

      if (!username) {
        document.getElementById('nimInput').classList.add('is-error');
        document.getElementById('nimError').classList.add('show');
        isValid = false;
      }

      if (!password) {
        document.getElementById('pwInput').classList.add('is-error');
        document.getElementById('pwError').classList.add('show');
        isValid = false;
      }

      if (!isValid) return;

      const loginButton = document.getElementById('btnLogin');
      loginButton.classList.add('loading');
      loginButton.querySelector('.arrow-icon').style.display = 'none';

      try {
        const response = await fetch('api/auth.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            email: username,
            password: password,
            role: activeRole
          })
        });

        const result = await response.json();

        if (!response.ok || result.error) {
          throw new Error(result.message || 'Login gagal');
        }

        const pageTarget = {
          mahasiswa: 'mahasiswa/indexmhs.php',
          dosen: 'reviewer/index.php',
          admin: 'operator/index.php'
        };

        if (activeRole === 'dosen' && result.user && Array.isArray(result.user.peran_dosen) && !result.user.peran_dosen.includes('reviewer')) {
          window.location.href = 'pembimbing/index.php';
        } else {
          window.location.href = pageTarget[activeRole];
        }
      } catch (error) {
        document.getElementById('nimInput').classList.add('is-error');
        document.getElementById('pwInput').classList.add('is-error');
        document.getElementById('alertBox').classList.add('show');
        document.getElementById('alertText').textContent = error.message || 'Login gagal';
      } finally {
        loginButton.classList.remove('loading');
        loginButton.querySelector('.arrow-icon').style.display = '';
      }
    }
  </script>

</body>

</html>
