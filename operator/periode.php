<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin'));
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../api/config.php';
$adminNama = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Admin PKM';
$activePage = 'periode';
$pesan = '';
$jenisPesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action == 'tambah') {
        $nama = isset($_POST['nama_periode']) ? trim($_POST['nama_periode']) : '';
        $tahun = isset($_POST['tahun']) ? (int)$_POST['tahun'] : 0;
        $mulai = isset($_POST['tanggal_mulai']) && $_POST['tanggal_mulai'] != '' ? $_POST['tanggal_mulai'] : null;
        $selesai = isset($_POST['tanggal_selesai']) && $_POST['tanggal_selesai'] != '' ? $_POST['tanggal_selesai'] : null;

        if ($nama == '' || $tahun < 2020 || $tahun > 2100) {
            $pesan = 'Nama periode dan tahun wajib diisi dengan benar.';
            $jenisPesan = 'danger';
        } else {
            $namaAman = mysqli_real_escape_string($conn, $nama);
            $mulaiSql = $mulai ? "'" . mysqli_real_escape_string($conn, $mulai) . "'" : 'NULL';
            $selesaiSql = $selesai ? "'" . mysqli_real_escape_string($conn, $selesai) . "'" : 'NULL';
            $query = "INSERT INTO periode (nama_periode, tahun, tanggal_mulai, tanggal_selesai, status) VALUES ('$namaAman', '$tahun', $mulaiSql, $selesaiSql, 'draft')";

            if (mysqli_query($conn, $query)) {
                $pesan = 'Periode berhasil dibuat sebagai draft.';
                $jenisPesan = 'success';
            } else {
                $pesan = 'Gagal membuat periode: ' . mysqli_error($conn);
                $jenisPesan = 'danger';
            }
        }
    } else if ($action == 'aktifkan') {
        $periodeId = isset($_POST['id_periode']) ? (int)$_POST['id_periode'] : 0;
        if ($periodeId <= 0) {
            $pesan = 'Periode tidak valid.';
            $jenisPesan = 'danger';
        } else {
            mysqli_begin_transaction($conn);
            $ok = mysqli_query($conn, "UPDATE periode SET status='selesai' WHERE status='aktif'");
            $ok = $ok && mysqli_query($conn, "UPDATE periode SET status='aktif' WHERE id_periode='$periodeId' AND status != 'selesai'");
            if ($ok) {
                mysqli_commit($conn);
                $pesan = 'Periode aktif berhasil diubah.';
                $jenisPesan = 'success';
            } else {
                mysqli_rollback($conn);
                $pesan = 'Gagal mengaktifkan periode: ' . mysqli_error($conn);
                $jenisPesan = 'danger';
            }
        }
    }
}

$h_periode = mysqli_query($conn, "SELECT * FROM periode ORDER BY tahun DESC");
$periodeRows = array();
if ($h_periode) {
    while ($row = mysqli_fetch_assoc($h_periode)) {
        $periodeRows[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Periode Seleksi — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .period-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .period-grid .full{grid-column:1/-1}
    @media(max-width:700px){.period-grid{grid-template-columns:1fr}.period-grid .full{grid-column:auto}}
    .period-status{font-size:11px;font-weight:700;padding:4px 9px;border-radius:99px}
    .status-aktif{background:#D1FAE5;color:#065F46}.status-draft{background:#FEF3C7;color:#92400E}.status-selesai{background:#F1F5F9;color:#64748B}
  </style>
</head>
<body class="dashboard-body">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <?php include '_sidebar.php'; ?>
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18H4"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18H4"/></svg></button>
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Periode Seleksi</span></nav>
        </div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Administrator</span></div><img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar"></div></div>
      </header>
      <main class="page-content">
        <div class="page-header"><div class="page-title">Periode Seleksi</div><div class="page-subtitle">Kelola satu periode seleksi PKM setiap tahun tanpa menghapus riwayat periode sebelumnya.</div></div>
        <?php if ($pesan != ''): ?><div class="info-box <?php echo $jenisPesan == 'success' ? 'success' : 'danger'; ?>" style="max-width:900px;margin:0 auto 18px"><?php echo htmlspecialchars($pesan); ?></div><?php endif; ?>
        <div class="card" style="max-width:900px;margin:0 auto 20px">
          <div class="card-header"><div class="card-title">➕ Buat Periode Baru</div></div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="action" value="tambah">
              <div class="period-grid">
                <div class="form-group full"><label class="form-label">Nama Periode <span class="required">*</span></label><input type="text" name="nama_periode" class="form-control" placeholder="Contoh: PKM 2027" required></div>
                <div class="form-group"><label class="form-label">Tahun <span class="required">*</span></label><input type="number" name="tahun" class="form-control" min="2020" max="2100" placeholder="2027" required></div>
                <div class="form-group"><label class="form-label">Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-control"></div>
                <div class="form-group"><label class="form-label">Tanggal Selesai</label><input type="date" name="tanggal_selesai" class="form-control"></div>
              </div>
              <div style="margin-top:16px;text-align:right"><button type="submit" class="btn btn-primary">Simpan Periode</button></div>
            </form>
          </div>
        </div>
        <div class="card" style="max-width:900px;margin:0 auto">
          <div class="card-header"><div class="card-title">📅 Daftar Periode</div></div>
          <div class="table-wrapper table-wrap-mobile"><table class="data-table"><thead><tr><th>Periode</th><th>Tahun</th><th>Rentang</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
          <?php foreach ($periodeRows as $row): ?>
            <tr><td style="font-weight:700"><?php echo htmlspecialchars($row['nama_periode']); ?></td><td><?php echo htmlspecialchars($row['tahun']); ?></td><td><?php echo $row['tanggal_mulai'] ? date('d M Y', strtotime($row['tanggal_mulai'])) : '—'; ?> - <?php echo $row['tanggal_selesai'] ? date('d M Y', strtotime($row['tanggal_selesai'])) : '—'; ?></td><td><span class="period-status status-<?php echo $row['status']; ?>"><?php echo strtoupper($row['status']); ?></span></td><td><?php if ($row['status'] == 'draft'): ?><form method="POST" style="display:inline"><input type="hidden" name="action" value="aktifkan"><input type="hidden" name="id_periode" value="<?php echo $row['id_periode']; ?>"><button class="btn btn-primary btn-sm" type="submit">Aktifkan</button></form><?php elseif ($row['status'] == 'aktif'): ?><span style="font-size:12px;color:#065F46;font-weight:700">Sedang digunakan</span><?php else: ?><span style="font-size:12px;color:var(--text-400)">Riwayat</span><?php endif; ?></td></tr>
          <?php endforeach; ?>
          </tbody></table></div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>
  <?php include '_footer.php'; ?>
</body>
</html>
