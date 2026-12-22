<?php
session_start();
require_once '../api/admin_auth.php';
requireAdminAccess($conn, array('super_admin'));
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['user']['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../api/config.php';

if (isset($_SESSION['user']['nama'])) { $adminNama = $_SESSION['user']['nama']; } else { $adminNama = 'Admin PKM'; }
$activePage = 'data-mahasiswa';

// Handle DELETE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'hapus') {
    if (isset($_POST['id'])) { $id = (int)$_POST['id']; } else { $id = 0; }
    if ($id > 0) {
        $q_del = "DELETE FROM mahasiswa WHERE nim='$id'";
        mysqli_query($conn, $q_del);
    }
    header('Location: data-mahasiswa.php');
    exit;
}

if (isset($_GET['q'])) { $q = trim($_GET['q']); } else { $q = ''; }
$sql  = "SELECT m.nim AS id, m.nim, m.nama, m.email, m.hp,
                pr.nama AS jurusan, pr.fakultas,
                m.created_at, COUNT(p.id) AS jumlah_proposal
         FROM mahasiswa m
         LEFT JOIN prodi pr ON pr.id = m.id_prodi
         LEFT JOIN proposal p ON p.nim_pengusul = m.nim";

if ($q != '') { 
    $q_esc = mysqli_real_escape_string($conn, $q);
    $sql = $sql . " WHERE m.nama LIKE '%$q_esc%' OR m.nim LIKE '%$q_esc%' OR m.email LIKE '%$q_esc%'";
}
$sql = $sql . " GROUP BY m.nim ORDER BY m.created_at DESC";

$h_mhs = mysqli_query($conn, $sql);
$mahasiswa = array();
if ($h_mhs) {
    while ($b = mysqli_fetch_assoc($h_mhs)) {
        $mahasiswa[] = $b;
    }
}

$q_tp = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status!='draft'";
$h_tp = mysqli_query($conn, $q_tp);
$r_tp = mysqli_fetch_assoc($h_tp);
if ($r_tp && isset($r_tp['cnt'])) { $totalProposal = (int)$r_tp['cnt']; } else { $totalProposal = 0; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Data Mahasiswa — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .sidebar-accordion-body{display:none;margin:4px 0}.sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}.sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}.sidebar-accordion-toggle{cursor:pointer;user-select:none}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Data Mahasiswa</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>
      <main class="page-content">
        <div class="greeting animate-up">
          <div class="greeting-left"><div class="greeting-title">Data Mahasiswa 🎓</div><div class="greeting-sub">Daftar seluruh mahasiswa yang terdaftar di sistem PKM Center.</div></div>
        </div>
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">👤 Daftar Mahasiswa</div>
            <div style="display:flex;gap:8px;align-items:center">
              <span style="font-size:11px;font-weight:700;background:var(--navy-bg);color:var(--navy);padding:3px 10px;border-radius:var(--r-full)"><?php echo count($mahasiswa); ?> mahasiswa</span>
              <form method="GET" style="display:contents">
                <div class="search-wrap">
                  <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input type="text" name="q" class="search-input" placeholder="Cari nama, NIM, email..." value="<?php echo htmlspecialchars($q); ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </form>
            </div>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($mahasiswa): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Nama</th><th>NIM</th><th>Email</th><th>Proposal</th><th style="width:130px;text-align:center">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($mahasiswa as $i => $m): ?>
                <tr>
                  <td class="col-no" style="color:var(--text-400);font-size:12px"><?php echo $i+1; ?></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px">
                      <div style="width:34px;height:34px;border-radius:50%;background:var(--navy);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0"><?php echo strtoupper(mb_substr($m['nama'],0,1)); ?></div>
                      <div><div style="font-weight:700;font-size:13px;color:var(--text-900)"><?php echo htmlspecialchars($m['nama']); ?></div><div style="font-size:11px;color:var(--text-400)"><?php if (isset($m['jurusan'])) { echo htmlspecialchars($m['jurusan']); } ?> <?php if (isset($m['fakultas']) && $m['fakultas'] != '') { echo '· '.htmlspecialchars($m['fakultas']); } ?></div></div>
                    </div>
                  </td>
                  <td style="font-size:13px;font-weight:600;color:var(--text-700)"><?php echo htmlspecialchars($m['nim']); ?></td>
                  <td style="font-size:13px;color:var(--text-500)"><?php if (isset($m['email']) && $m['email'] != '') { echo htmlspecialchars($m['email']); } else { echo '—'; } ?></td>
                  <td style="font-size:13px;text-align:center"><?php echo $m['jumlah_proposal']; ?></td>
                  <td>
                    <div style="display:flex;gap:6px;justify-content:center">
                      <button class="btn btn-secondary btn-sm" onclick="openDetail(<?php echo $m['id']; ?>,'<?php echo addslashes($m['nama']); ?>','<?php echo addslashes($m['nim']); ?>','<?php if(isset($m['email'])){echo addslashes($m['email']);} ?>','<?php if(isset($m['hp'])){echo addslashes($m['hp']);} ?>','<?php if(isset($m['fakultas'])){echo addslashes($m['fakultas']);} ?>','<?php if(isset($m['jurusan'])){echo addslashes($m['jurusan']);} ?>','<?php if(isset($m['created_at'])){echo addslashes($m['created_at']);} ?>')">Lihat Detail</button>
                      <button class="btn btn-sm" style="background:#fef2f2;color:var(--c-tolak);border:1px solid #fecaca" onclick="openHapus(<?php echo $m['id']; ?>,'<?php echo addslashes($m['nama']); ?>')">Hapus</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div style="text-align:center;padding:48px 24px;color:var(--text-400)"><div style="font-size:2.5rem;margin-bottom:10px">🎓</div><div style="font-size:14px">Belum ada data mahasiswa.</div></div>
            <?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Detail -->
  <div class="modal-backdrop" id="modalDetail">
    <div class="modal" style="max-width:480px">
      <div class="modal-header">
        <div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div>
        <div><div class="modal-title">Detail Mahasiswa</div><div class="modal-sub" id="detailSub">—</div></div>
      </div>
      <div class="modal-body">
        <div style="display:grid;gap:14px">
          <div style="display:flex;justify-content:center"><div id="detailAvatar" style="width:64px;height:64px;border-radius:50%;background:var(--navy);color:#fff;font-size:1.5rem;font-weight:800;display:flex;align-items:center;justify-content:center">?</div></div>
          <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Nama Lengkap</div><div id="detailNama" style="font-size:14px;font-weight:700;color:var(--text-900)">—</div></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">NIM</div><div id="detailNim" style="font-size:13px;font-weight:600;color:var(--text-700)">—</div></div>
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Email</div><div id="detailEmail" style="font-size:13px;color:var(--text-700)">—</div></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">No HP / WhatsApp</div><div id="detailHp" style="font-size:13px;color:var(--text-700)">—</div></div>
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Fakultas</div><div id="detailFakultas" style="font-size:13px;color:var(--text-700)">—</div></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Jurusan/Prodi</div><div id="detailJurusan" style="font-size:13px;color:var(--text-700)">—</div></div>
            <div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Terdaftar Sejak</div><div id="detailTgl" style="font-size:13px;color:var(--text-700)">—</div></div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('modalDetail')">Tutup</button></div>
    </div>
  </div>

  <!-- Modal Hapus -->
  <div class="modal-backdrop" id="modalHapus">
    <div class="modal" style="max-width:420px">
      <div class="modal-header">
        <div class="modal-icon" style="background:#fef2f2;color:var(--c-tolak)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></div>
        <div><div class="modal-title">Hapus Mahasiswa</div><div class="modal-sub">Tindakan ini tidak dapat dibatalkan</div></div>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" id="hapusId">
        <div class="modal-body"><p style="font-size:14px;color:var(--text-700);margin:0">Apakah Anda yakin ingin menghapus <strong id="hapusNama" style="color:var(--c-tolak)">—</strong>?</p></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalHapus')">Batal</button>
          <button type="submit" class="btn" style="background:var(--c-tolak);color:#fff;border:none">Hapus</button>
        </div>
      </form>
    </div>
  </div>

  <?php include '_footer.php'; ?>
  <script>
    function openDetail(id,nama,nim,email,hp,fakultas,jurusan,tgl) {
      document.getElementById('detailAvatar').textContent = nama[0]?.toUpperCase()||'?';
      document.getElementById('detailSub').textContent = 'NIM: '+nim;
      document.getElementById('detailNama').textContent = nama;
      document.getElementById('detailNim').textContent = nim;
      document.getElementById('detailEmail').textContent = email||'—';
      document.getElementById('detailHp').textContent = hp||'—';
      document.getElementById('detailFakultas').textContent = fakultas||'—';
      document.getElementById('detailJurusan').textContent = jurusan||'—';
      document.getElementById('detailTgl').textContent = tgl ? new Date(tgl).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';
      openModal('modalDetail');
    }
    function openHapus(id,nama) {
      document.getElementById('hapusId').value = id;
      document.getElementById('hapusNama').textContent = nama;
      openModal('modalHapus');
    }
  </script>
</body>
</html>
