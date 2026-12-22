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
$activePage = 'data-pembimbing';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'hapus') {
  $nuptk = isset($_POST['id']) ? trim((string)$_POST['id']) : '';
  if (ctype_digit($nuptk)) {
    mysqli_begin_transaction($conn);
    $updateProposals = mysqli_prepare(
      $conn,
      'UPDATE proposal SET nuptk_dosen_pembimbing = NULL WHERE nuptk_dosen_pembimbing = ?'
    );
    $deleteDosen = mysqli_prepare($conn, 'DELETE FROM dosen WHERE nuptk = ? AND peran = ?');
    $peranPembimbing = 'pembimbing';

    $updateSukses = $updateProposals
      && mysqli_stmt_bind_param($updateProposals, 's', $nuptk)
      && mysqli_stmt_execute($updateProposals);
    $hapusSukses = $updateSukses
      && $deleteDosen
      && mysqli_stmt_bind_param($deleteDosen, 'ss', $nuptk, $peranPembimbing)
      && mysqli_stmt_execute($deleteDosen);

    if ($hapusSukses) {
      mysqli_commit($conn);
    } else {
      mysqli_rollback($conn);
    }
    }
    header('Location: data-pembimbing.php');
    exit;
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = "d.peran='pembimbing'";
if ($q != '') {
    $qEsc = mysqli_real_escape_string($conn, $q);
    $where .= " AND (d.nama_lengkap LIKE '%$qEsc%' OR d.nuptk LIKE '%$qEsc%' OR d.email LIKE '%$qEsc%')";
}

$sql = "SELECT d.nuptk AS id, d.nuptk, d.nama_lengkap, d.email, d.hp,
               pr.nama AS prodi, pr.fakultas, d.created_at,
               COUNT(DISTINCT p.id) AS jumlah_bimbingan
        FROM dosen d
        LEFT JOIN prodi pr ON pr.id=d.id_prodi
        LEFT JOIN proposal p ON p.nuptk_dosen_pembimbing=d.nuptk
        WHERE $where
        GROUP BY d.nuptk
        ORDER BY d.nama_lengkap";
$hasil = mysqli_query($conn, $sql);
$pembimbing = array();
if ($hasil) {
    while ($row = mysqli_fetch_assoc($hasil)) {
        $pembimbing[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Data Dosen Pembimbing — PKM Center UPNYK</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .sidebar-accordion-body{display:none;margin:4px 0}.sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}.sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}.sidebar-accordion-toggle{cursor:pointer;user-select:none}
    .pembimbing-page,.pembimbing-page button,.pembimbing-page input{font-family:inherit}
    .pembimbing-name-wrap{display:flex;align-items:center;gap:10px;min-width:0}
    .pembimbing-name-block{min-width:0;display:flex;flex-direction:column;justify-content:center;line-height:1.35}
    .pembimbing-name-block .name-text{font-weight:700;font-size:13px;color:var(--text-900);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .pembimbing-name-block .meta-text{font-size:11px;color:var(--text-400);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .modal-label{font-size:11px;color:var(--text-400);margin-bottom:2px;display:block}
    .modal-value{font-size:13px;color:var(--text-700);display:block}
  </style>
</head>
<body class="dashboard-body pembimbing-page">
  <div class="sidebar-overlay" id="overlay" onclick="closeMobile()"></div>
  <div class="app-shell">
    <?php include '_sidebar.php'; ?>
    <div class="main-content" id="main">
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-hamburger" onclick="openMobile()"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <button class="btn-sidebar-toggle" onclick="toggleSidebar()"><svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Data Dosen Pembimbing</span></nav>
        </div>
        <div class="topbar-right"><div class="topbar-user"><div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div><img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar"></div></div>
      </header>
      <main class="page-content">
        <div class="greeting animate-up">
          <div class="greeting-left"><div class="greeting-title">Data Dosen Pembimbing 👨‍🏫</div><div class="greeting-sub">Daftar dosen yang berperan sebagai pembimbing mahasiswa di sistem PKM Center.</div></div>
        </div>
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">👨‍🏫 Daftar Dosen Pembimbing</div>
            <div style="display:flex;gap:8px;align-items:center">
              <span style="font-size:11px;font-weight:700;background:var(--navy-bg);color:var(--navy);padding:3px 10px;border-radius:var(--r-full)"><?php echo count($pembimbing); ?> dosen</span>
              <form method="GET" style="display:contents"><div class="search-wrap"><svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg><input type="text" name="q" class="search-input" placeholder="Cari nama, NUPTK, email..." value="<?php echo htmlspecialchars($q); ?>"></div><button type="submit" class="btn btn-primary btn-sm">Cari</button></form>
            </div>
          </div>
          <div class="table-wrapper table-wrap-mobile">
            <?php if ($pembimbing): ?>
            <table class="data-table">
              <thead><tr><th class="col-no">No</th><th>Nama</th><th>NUPTK</th><th>Email</th><th>Proposal</th><th style="width:130px;text-align:center">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($pembimbing as $i => $d): ?>
                <tr>
                  <td class="col-no" style="color:var(--text-400);font-size:12px"><?php echo $i+1; ?></td>
                  <td>
                    <div class="pembimbing-name-wrap">
                      <div style="width:34px;height:34px;border-radius:50%;background:var(--gold);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0"><?php echo strtoupper(mb_substr($d['nama_lengkap'],0,1)); ?></div>
                      <div class="pembimbing-name-block">
                        <div class="name-text"><?php echo htmlspecialchars($d['nama_lengkap']); ?></div>
                        <div class="meta-text"><?php echo htmlspecialchars($d['prodi'] ? $d['prodi'] : '—'); ?><?php echo $d['fakultas'] ? ' · '.htmlspecialchars($d['fakultas']) : ''; ?></div>
                      </div>
                    </div>
                  </td>
                  <td style="font-size:13px;font-weight:600;color:var(--text-700)"><?php echo htmlspecialchars($d['nuptk']); ?></td>
                  <td style="font-size:13px;color:var(--text-500)"><?php echo $d['email'] ? htmlspecialchars($d['email']) : '—'; ?></td>
                  <td style="font-size:13px;text-align:center"><?php echo (int)$d['jumlah_bimbingan']; ?></td>
                  <td>
                    <div style="display:flex;gap:6px;justify-content:center">
                      <button class="btn btn-secondary btn-sm" onclick="openDetail(<?php echo (int)$d['id']; ?>,'<?php echo addslashes($d['nama_lengkap']); ?>','<?php echo addslashes($d['nuptk']); ?>','<?php echo addslashes($d['email']); ?>','<?php echo addslashes($d['hp']); ?>','<?php echo addslashes($d['fakultas']); ?>','<?php echo addslashes($d['prodi']); ?>','<?php echo addslashes($d['created_at']); ?>',<?php echo (int)$d['jumlah_bimbingan']; ?>)">Info Detail</button>
                      <button class="btn btn-sm" style="background:#fef2f2;color:var(--c-tolak);border:1px solid #fecaca" onclick="openHapus('<?php echo htmlspecialchars((string)$d['nuptk'], ENT_QUOTES, 'UTF-8'); ?>','<?php echo addslashes($d['nama_lengkap']); ?>')">Hapus</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?><div style="text-align:center;padding:48px 24px;color:var(--text-400)"><div style="font-size:14px">Belum ada data dosen pembimbing.</div></div><?php endif; ?>
          </div>
        </div>
      </main>
      <footer class="page-footer">© <?php echo date('Y'); ?> PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <div class="modal-backdrop" id="modalDetail"><div class="modal" style="max-width:480px"><div class="modal-header"><div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div><div><div class="modal-title">Detail Dosen Pembimbing</div><div class="modal-sub" id="detailSub">—</div></div></div><div class="modal-body"><div style="display:grid;gap:14px"><div style="display:flex;justify-content:center"><div id="detailAvatar" style="width:64px;height:64px;border-radius:50%;background:var(--gold);color:#fff;font-size:1.5rem;font-weight:800;display:flex;align-items:center;justify-content:center">?</div></div><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Nama Lengkap</div><div id="detailNama" style="font-size:14px;font-weight:700;color:var(--text-900)">—</div></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px"><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">NUPTK</div><div id="detailNuptk" style="font-size:13px;font-weight:600;color:var(--text-700)">—</div></div><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Email</div><div id="detailEmail" style="font-size:13px;color:var(--text-700)">—</div></div></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px"><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">No HP / WhatsApp</div><div id="detailHp" style="font-size:13px;color:var(--text-700)">—</div></div><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Fakultas</div><div id="detailFakultas" style="font-size:13px;color:var(--text-700)">—</div></div></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px"><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Jurusan / Prodi</div><div id="detailProdi" style="font-size:13px;color:var(--text-700)">—</div></div><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Proposal</div><div id="detailProposal" style="font-size:13px;color:var(--text-700)">—</div></div></div><div><div style="font-size:11px;color:var(--text-400);margin-bottom:2px">Terdaftar Sejak</div><div id="detailTgl" style="font-size:13px;color:var(--text-700)">—</div></div></div></div><div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('modalDetail')">Tutup</button></div></div></div>
  <div class="modal-backdrop" id="modalHapus"><div class="modal" style="max-width:420px"><div class="modal-header"><div class="modal-icon" style="background:#fef2f2;color:var(--c-tolak)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></div><div><div class="modal-title">Hapus Dosen Pembimbing</div><div class="modal-sub">Tindakan ini tidak dapat dibatalkan</div></div></div><form method="POST"><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" id="hapusId"><div class="modal-body"><p style="font-size:14px;color:var(--text-700);margin:0">Yakin hapus: <strong id="hapusNama" style="color:var(--c-tolak)">—</strong>?</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('modalHapus')">Batal</button><button type="submit" class="btn" style="background:var(--c-tolak);color:#fff;border:none">Hapus</button></div></form></div></div>
  <?php include '_footer.php'; ?>
  <script>
    function openDetail(id,nama,nip,email,hp,fakultas,prodi,tgl,jumlah){document.getElementById('detailAvatar').textContent=(nama||'?')[0].toUpperCase();document.getElementById('detailSub').textContent='NUPTK: '+nip;document.getElementById('detailNama').textContent=nama;document.getElementById('detailNuptk').textContent=nip;document.getElementById('detailEmail').textContent=email||'—';document.getElementById('detailHp').textContent=hp||'—';document.getElementById('detailFakultas').textContent=fakultas||'—';document.getElementById('detailProdi').textContent=prodi||'—';document.getElementById('detailProposal').textContent=jumlah+' proposal';document.getElementById('detailTgl').textContent=tgl?new Date(tgl).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}):'—';openModal('modalDetail')}
    function openHapus(id,nama){document.getElementById('hapusId').value=id;document.getElementById('hapusNama').textContent=nama;openModal('modalHapus')}
  </script>
</body>
</html>
