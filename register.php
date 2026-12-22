<?php
// register.php
// File ini berfungsi sebagai halaman pendaftaran user.
// Alurnya:
// 1. ambil data program studi dari database
// 2. tampilkan form berdasarkan role pengguna
// 3. saat submit, data dikirim ke api/auth.php untuk diproses

require_once 'api/config.php';

// Ambil semua program studi untuk ditampilkan pada form registrasi.
$queryDaftarProdi = "SELECT id, nama, fakultas FROM prodi ORDER BY fakultas, nama";
$hasilDaftarProdi = mysqli_query($conn, $queryDaftarProdi);

$daftarProdiPerFakultas = array();
$daftarBarisProdi = array();

while ($barisProdi = mysqli_fetch_assoc($hasilDaftarProdi)) {
    $namaFakultas = $barisProdi['fakultas'];
    $namaProdi = $barisProdi['nama'];

    $daftarProdiPerFakultas[$namaFakultas][] = $namaProdi;
    $daftarBarisProdi[] = $barisProdi;
}

$fakultasList = array_keys($daftarProdiPerFakultas);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Login Sistem Seleksi Internal PKM Center UPN Veteran Yogyakarta" />
  <title>Registrasi — PKM Center UPNYK</title>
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
      justify-content: flex-start;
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
      margin-top: 78px;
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
      margin-top: auto;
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
        <h1 class="login-title">Buat Akun PKM</h1>
        <p class="login-sub">Lengkapi data diri Anda untuk membuat akun</p>
      </div>

      <!-- Alert Error -->
      <div class="alert-box error" id="alertBox">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span id="alertText">NIM/Email atau kata sandi salah. Periksa kembali.</span>
      </div>

      <!-- Form -->
              <!-- Form -->
        <form id="registerForm" onsubmit="handleRegister(event)" novalidate>

          <div class="form-group">
            <label class="form-label">Daftar sebagai</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <button type="button" id="roleMahasiswa" class="form-input" style="cursor:pointer;border-color:var(--primary);background:var(--primary-light);font-weight:700;display:flex;align-items:center;justify-content:flex-start;gap:8px;padding-left:18px;" onclick="setRegistrationRole('mahasiswa')">
                <span aria-hidden="true" style="font-size:18px;line-height:1;display:inline-flex;align-items:center;justify-content:center;">🎓</span>
                <span>Mahasiswa</span>
              </button>
              <button type="button" id="roleDosen" class="form-input" style="cursor:pointer;display:flex;align-items:center;justify-content:flex-start;gap:8px;padding-left:18px;" onclick="setRegistrationRole('dosen')">
                <span aria-hidden="true" style="font-size:18px;line-height:1;display:inline-flex;align-items:center;justify-content:center;">👨‍🏫</span>
                <span>Dosen</span>
              </button>
            </div>
            <input type="hidden" id="roleInput" value="mahasiswa">
          </div>

          <div class="form-group" id="peranDosenGroup" style="display:none">
            <label class="form-label" for="peranDosenInput">Mendaftar sebagai</label>
            <div class="input-wrapper">
              <select id="peranDosenInput" class="form-input" style="padding-left:14px">
                <option value="">Pilih peran dosen...</option>
                <option value="pembimbing">Dosen Pembimbing</option>
                <option value="reviewer">Dosen Reviewer</option>
              </select>
            </div>
            <div class="error-msg" id="peranDosenError">Pilih peran dosen yang didaftarkan.</div>
          </div>

          <div class="form-group">
            <label class="form-label" for="namaInput">Nama Lengkap</label>
            <div class="input-wrapper">
              <input type="text" id="namaInput" class="form-input" placeholder="Masukkan nama lengkap" required style="padding-left:14px" />
            </div>
            <div class="error-msg" id="namaError">Nama lengkap tidak boleh kosong.</div>
          </div>

          <div class="form-group">
            <label class="form-label" for="identitasInput" id="identitasLabel">NIM</label>
            <div class="input-wrapper">
              <input type="text" id="identitasInput" class="form-input" inputmode="numeric" pattern="[0-9]*" maxlength="50" placeholder="Masukkan NIM" required style="padding-left:14px" oninput="sanitizeNumericInput(this, 50)" />
            </div>
            <div class="error-msg" id="identitasError">NIM/NUPTK wajib diisi dengan angka (maksimal 50 digit).</div>
          </div>
          
          <div id="academicInfo" style="display:flex;gap:12px">
            <div class="form-group" style="flex:1">
              <label class="form-label" for="fakultasInput">Fakultas</label>
              <div class="input-wrapper">
                <select id="fakultasInput" class="form-input" required style="padding-left:14px" onchange="updateProdi('fakultasInput', 'prodiInput')">
                  <option value="">Pilih Fakultas...</option>
                  <?php foreach ($fakultasList as $f): ?>
                  <option value="<?php echo htmlspecialchars($f); ?>"><?php echo htmlspecialchars($f); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-group" style="flex:1">
              <label class="form-label" for="prodiInput">Program Studi</label>
              <div class="input-wrapper">
                <select id="prodiInput" class="form-input" required style="padding-left:14px">
                  <option value="">Pilih Prodi...</option>
                </select>
              </div>
            </div>
          </div>

            <div class="form-group">
              <label class="form-label" for="hpInput">No. WhatsApp / HP</label>
              <div class="input-wrapper">
                <input type="text" id="hpInput" class="form-input" inputmode="numeric" pattern="[0-9]*" maxlength="20" placeholder="Contoh: 08123456789" required style="padding-left:14px" oninput="sanitizeNumericInput(this, 20)" />
              </div>
              <div class="error-msg" id="hpError">No. WhatsApp harus diisi dengan angka dan maksimal 20 digit.</div>
            </div>

            <div class="form-group">
              <label class="form-label" for="emailInput">Email Lengkap</label>
              <div class="input-wrapper">
                <input type="email" id="emailInput" class="form-input" placeholder="Contoh: nama@domain.com" required style="padding-left:14px" />
              </div>
              <div class="error-msg" id="emailError">Email tidak boleh kosong.</div>
            </div>

            <div class="form-group">
              <label class="form-label" for="pwInput">Kata Sandi</label>
              <div class="input-wrapper">
                <input type="password" id="pwInput" class="form-input" placeholder="Buat kata sandi" required style="padding-left:14px" />
                <button type="button" class="toggle-pwd" onclick="togglePwd()" id="eyeBtn">
                  <svg id="eyeShow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                  <svg id="eyeHide" style="display:none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 011.76-3.043m1.708-1.71A9.956 9.956 0 0112 5c4.478 0 8.269 2.944 9.542 7a9.956 9.956 0 01-4.293 5.293M15 12a3 3 0 11-6 0 3 3 0 016 0zM3 3l18 18" />
                  </svg>
                </button>
              </div>
              <div class="error-msg" id="pwError">Kata sandi tidak boleh kosong.</div>
            </div>
  
            <button type="submit" class="btn-login" id="btnRegister">
              <span class="spinner"></span>
              <span class="btn-text">Daftar Sekarang</span>
            </button>
        </form>

        <p class="bottom-text" style="margin-top:24px; text-align:center;">
          Sudah memiliki akun? <a href="login.php" style="color:var(--primary); font-weight:600; text-decoration:none;">Masuk di sini</a>
        </p>

        <a href="index.php" class="back-link" style="margin-top:16px; display:flex; align-items:center; justify-content:center; color:var(--gray-500); font-size:14px; text-decoration:none;">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px; height:16px; margin-right:6px;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
          Kembali ke Beranda
        </a>
      </div>
    </div>
  </div>
  <script>
    const FAKULTAS_DATA = <?php echo json_encode($daftarProdiPerFakultas, JSON_UNESCAPED_UNICODE); ?>;
    const PRODI_ID_MAP  = <?php
        $petaIdProdi = [];
        foreach ($daftarBarisProdi as $barisProdi) { $petaIdProdi[$barisProdi['nama']] = (int)$barisProdi['id']; }
        echo json_encode($petaIdProdi, JSON_UNESCAPED_UNICODE);
    ?>;

    function updateProdi(fakultasId, prodiId) {
      const prodiSelect = document.getElementById(prodiId);
      const fakultasVal = document.getElementById(fakultasId).value;
      if (!prodiSelect) return;
      prodiSelect.innerHTML = '<option value="">Pilih Prodi...</option>';
      if (fakultasVal && FAKULTAS_DATA[fakultasVal]) {
        FAKULTAS_DATA[fakultasVal].forEach(p => {
          const opt = document.createElement('option');
          opt.value = p; opt.textContent = p;
          prodiSelect.appendChild(opt);
        });
      }
    }

    function setRegistrationRole(role) {
      const isLecturer = role === 'dosen';
      document.getElementById('roleInput').value = role;
      document.getElementById('peranDosenGroup').style.display = isLecturer ? 'block' : 'none';
      document.getElementById('peranDosenInput').required = isLecturer;
      document.getElementById('identitasLabel').textContent = isLecturer ? 'NUPTK' : 'NIM';
      document.getElementById('identitasInput').placeholder = isLecturer ? 'Masukkan NUPTK dosen' : 'Masukkan NIM';
      document.getElementById('roleMahasiswa').style.cssText = isLecturer ? 'cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;' : 'cursor:pointer;border-color:var(--primary);background:var(--primary-light);font-weight:700;display:flex;align-items:center;justify-content:center;gap:8px;';
      document.getElementById('roleDosen').style.cssText = isLecturer ? 'cursor:pointer;border-color:var(--primary);background:var(--primary-light);font-weight:700;display:flex;align-items:center;justify-content:center;gap:8px;' : 'cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;';
      clearErrors();
    }

    function sanitizeNumericInput(el, maxLen) {
      if (!el) return;
      el.value = el.value.replace(/\D/g, '').slice(0, maxLen);
    }

    function togglePwd() {
      const input = document.getElementById('pwInput');
      const show = document.getElementById('eyeShow');
      const hide = document.getElementById('eyeHide');
      if (input.type === 'password') {
        input.type = 'text';
        show.style.display = 'none';
        hide.style.display = 'block';
      } else {
        input.type = 'password';
        show.style.display = 'block';
        hide.style.display = 'none';
      }
    }

    function clearErrors() {
      document.querySelectorAll('.is-error').forEach(e => e.classList.remove('is-error'));
      document.querySelectorAll('.error-msg.show').forEach(e => e.classList.remove('show'));
    }

    async function handleRegister(e) {
      e.preventDefault();
      clearErrors();

      const role = document.getElementById('roleInput').value;
      const isLecturer = role === 'dosen';
      const inputs = ['namaInput', 'identitasInput', 'fakultasInput', 'prodiInput', 'hpInput', 'emailInput', 'pwInput'];
      let valid = true;

      const data = {};
      inputs.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const rawValue = el.value.trim();
        const sanitizedValue = rawValue.replace(/\D/g, '');

        if (!rawValue) {
          el.classList.add('is-error');
          const err = document.getElementById(id.replace('Input', 'Error'));
          if (err) err.classList.add('show');
          valid = false;
          return;
        }

        if (id === 'identitasInput' && (!/^\d+$/.test(rawValue) || rawValue.length > 50)) {
          el.classList.add('is-error');
          const err = document.getElementById('identitasError');
          if (err) err.classList.add('show');
          valid = false;
          return;
        }

        if (id === 'hpInput' && (!/^\d+$/.test(rawValue) || rawValue.length > 20)) {
          el.classList.add('is-error');
          const err = document.getElementById('hpError');
          if (err) err.classList.add('show');
          valid = false;
          return;
        }

        el.value = id === 'identitasInput' ? sanitizedValue.slice(0, 50) : id === 'hpInput' ? sanitizedValue.slice(0, 20) : rawValue;
        data[id.replace('Input', '')] = el.value;
      });

      if (isLecturer && !document.getElementById('peranDosenInput').value) {
        document.getElementById('peranDosenInput').classList.add('is-error');
        document.getElementById('peranDosenError').classList.add('show');
        valid = false;
      }

      if (!valid) return;

      const btn = document.getElementById('btnRegister');
      const originalBtnText = btn.innerHTML;
      btn.innerHTML = '<span class="spinner"></span> Mendaftar...';
      btn.disabled = true;

      try {
        const response = await fetch('api/auth.php?action=register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            role: role,
            nama: data.nama,
            identitas: data.identitas,
            peran: isLecturer ? document.getElementById('peranDosenInput').value : '',
            prodi: data.prodi,
            id_prodi: PRODI_ID_MAP[data.prodi] || null,
            hp: data.hp,
            email: data.email,
            password: data.pw
          })
        });

        const result = await response.json();

        if (!response.ok || result.error) {
          throw new Error(result.message || 'Registrasi gagal');
        }

        alert(isLecturer ? 'Pendaftaran dosen berhasil dikirim. Akun dapat digunakan setelah diverifikasi admin.' : 'Registrasi berhasil! Silakan login dengan akun Anda.');
        window.location.href = 'login.php';
      } catch (error) {
        document.getElementById('alertBox').classList.add('show');
        document.getElementById('alertText').textContent = error.message || 'Registrasi gagal';
      } finally {
        btn.disabled = false;
        btn.innerHTML = originalBtnText;
      }
    }
  </script>
</body>
</html>
