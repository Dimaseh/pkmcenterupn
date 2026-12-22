<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin'));
require_once '../api/config.php';

$adminNama = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Admin PKM';
$activePage = 'verifikasi-dosen';
$pesan = '';
$jenisPesan = '';

if (!isset($_SESSION['csrf_verifikasi_dosen'])) {
    $_SESSION['csrf_verifikasi_dosen'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals($_SESSION['csrf_verifikasi_dosen'], $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $applicationId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $note = isset($_POST['catatan']) ? trim($_POST['catatan']) : '';
    $adminId = (int)$_SESSION['user']['id'];

    if ($applicationId <= 0 || !in_array($action, array('approve', 'reject'), true)) {
        $pesan = 'Permohonan tidak valid.';
        $jenisPesan = 'danger';
    } else {
        mysqli_begin_transaction($conn);
        $select = mysqli_prepare($conn, "SELECT * FROM pendaftaran_dosen WHERE id = ? AND status = 'menunggu' FOR UPDATE");
        mysqli_stmt_bind_param($select, 'i', $applicationId);
        mysqli_stmt_execute($select);
        $result = mysqli_stmt_get_result($select);
        $application = $result ? mysqli_fetch_assoc($result) : false;

        if (!$application) {
            mysqli_rollback($conn);
            $pesan = 'Permohonan tidak ditemukan atau sudah diproses.';
            $jenisPesan = 'danger';
        } elseif ($action === 'approve') {
            $check = mysqli_prepare($conn, 'SELECT nuptk FROM dosen WHERE nuptk = ? OR email = ? LIMIT 1');
            mysqli_stmt_bind_param($check, 'ss', $application['nuptk'], $application['email']);
            mysqli_stmt_execute($check);
            $existing = mysqli_stmt_get_result($check);

            if ($existing && mysqli_num_rows($existing) > 0) {
                mysqli_rollback($conn);
                $pesan = 'NUPTK atau email sudah digunakan akun dosen aktif.';
                $jenisPesan = 'danger';
            } else {
                $insert = mysqli_prepare($conn, 'INSERT INTO dosen (nuptk, peran, nama_lengkap, hp, email, password, id_prodi) VALUES (?, ?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($insert, 'ssssssi', $application['nuptk'], $application['peran'], $application['nama_lengkap'], $application['hp'], $application['email'], $application['password'], $application['id_prodi']);
                $inserted = mysqli_stmt_execute($insert);

                if ($inserted) {
                    $update = mysqli_prepare($conn, "UPDATE pendaftaran_dosen SET status = 'disetujui', id_admin_verifikasi = ?, catatan_verifikasi = NULL, updated_at = NOW() WHERE id = ? AND status = 'menunggu'");
                    mysqli_stmt_bind_param($update, 'ii', $adminId, $applicationId);
                    $updated = mysqli_stmt_execute($update) && mysqli_stmt_affected_rows($update) === 1;
                } else {
                    $updated = false;
                }

                if ($updated) {
                    mysqli_commit($conn);
                    $pesan = 'Akun dosen disetujui dan sudah aktif.';
                    $jenisPesan = 'success';
                } else {
                    mysqli_rollback($conn);
                    $pesan = 'Gagal mengaktifkan akun dosen. Periksa kembali struktur database.';
                    $jenisPesan = 'danger';
                }
            }
        } else {
            $update = mysqli_prepare($conn, "UPDATE pendaftaran_dosen SET status = 'ditolak', id_admin_verifikasi = ?, catatan_verifikasi = ?, updated_at = NOW() WHERE id = ? AND status = 'menunggu'");
            mysqli_stmt_bind_param($update, 'isi', $adminId, $note, $applicationId);
            if (mysqli_stmt_execute($update) && mysqli_stmt_affected_rows($update) === 1) {
                mysqli_commit($conn);
                $pesan = 'Permohonan pendaftaran dosen ditolak.';
                $jenisPesan = 'success';
            } else {
                mysqli_rollback($conn);
                $pesan = 'Gagal memproses penolakan permohonan.';
                $jenisPesan = 'danger';
            }
        }
    }
}

$applications = array();
$result = mysqli_query($conn, "SELECT pd.*, pr.nama AS prodi_nama, pr.fakultas FROM pendaftaran_dosen pd LEFT JOIN prodi pr ON pr.id = pd.id_prodi WHERE pd.status = 'menunggu' ORDER BY pd.created_at ASC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $applications[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Verifikasi Dosen — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.2" rel="stylesheet">
  <style>
    .application-actions{display:flex;gap:8px;flex-wrap:wrap}
    .application-note{max-width:220px}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Verifikasi Dosen</span></nav>
        </div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Super Administrator</span></div></div></div>
      </header>
      <main class="page-content">
        <div class="page-header"><div class="page-title">Verifikasi Pendaftaran Dosen</div><div class="page-subtitle">Periksa identitas dan peran dosen sebelum mengaktifkan akun.</div></div>
        <?php if ($pesan !== ''): ?><div class="info-box <?php echo $jenisPesan === 'success' ? 'success' : 'danger'; ?>" style="margin-bottom:16px"><?php echo htmlspecialchars($pesan); ?></div><?php endif; ?>
        <div class="card">
          <div class="card-header"><div class="card-title">Menunggu Verifikasi</div><span class="sidebar-badge" style="position:static"><?php echo count($applications); ?></span></div>
          <div class="table-wrap">
            <?php if ($applications): ?>
            <table class="data-table">
              <thead><tr><th>Nama</th><th>NUPTK</th><th>Peran</th><th>Kontak</th><th>Program Studi</th><th>Tanggal Daftar</th><th>Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($applications as $application): ?>
                <tr>
                  <td><?php echo htmlspecialchars($application['nama_lengkap']); ?></td>
                  <td><?php echo htmlspecialchars($application['nuptk']); ?></td>
                  <td><?php echo $application['peran'] === 'reviewer' ? 'Reviewer' : 'Pembimbing'; ?></td>
                  <td><?php echo htmlspecialchars($application['email']); ?><br><?php echo htmlspecialchars($application['hp']); ?></td>
                  <td><?php echo htmlspecialchars($application['prodi_nama'] ? $application['prodi_nama'] : '—'); ?><br><small><?php echo htmlspecialchars($application['fakultas'] ? $application['fakultas'] : ''); ?></small></td>
                  <td><?php echo date('d M Y', strtotime($application['created_at'])); ?></td>
                  <td>
                    <div class="application-actions">
                      <form method="POST"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_verifikasi_dosen']); ?>"><input type="hidden" name="id" value="<?php echo (int)$application['id']; ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-primary btn-sm" type="submit">Setujui</button></form>
                      <form method="POST" onsubmit="return confirm('Tolak pendaftaran dosen ini?')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_verifikasi_dosen']); ?>"><input type="hidden" name="id" value="<?php echo (int)$application['id']; ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="catatan" value="Tidak lolos verifikasi admin"><button class="btn btn-secondary btn-sm" type="submit">Tolak</button></form>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?><div style="padding:36px;text-align:center;color:var(--text-500)">Tidak ada pendaftaran dosen yang menunggu verifikasi.</div><?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <?php include '_footer.php'; ?>
</body>
</html>
