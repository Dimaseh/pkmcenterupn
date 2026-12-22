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
if (isset($_SESSION['user']['id'])) { $adminId = $_SESSION['user']['id']; } else { $adminId = 1; }
$activePage = 'kelolaberita';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) { $act = $_POST['action']; } else { $act = ''; }

    if ($act == 'save') {
        if (isset($_POST['id'])) { $id = (int)$_POST['id']; } else { $id = 0; }
        if (isset($_POST['judul'])) { $judul = trim($_POST['judul']); } else { $judul = ''; }
        if (isset($_POST['isi'])) { $isi = trim($_POST['isi']); } else { $isi = ''; }
        if (isset($_POST['kategori'])) { $kategori = trim($_POST['kategori']); } else { $kategori = 'Pengumuman'; }
        if (isset($_POST['tanggal'])) { $tanggal = trim($_POST['tanggal']); } else { $tanggal = date('Y-m-d H:i:s'); }
        $excerpt = mb_substr(strip_tags($isi), 0, 180);

        // Handle gambar upload (base64 dari input file)
        $gambar = null;
        if (isset($_POST['gambar_data']) && $_POST['gambar_data'] != '') {
            $gambar = $_POST['gambar_data']; // base64 data URL
        }

        if ($judul != '') {
            $j_esc = mysqli_real_escape_string($conn, $judul);
            $i_esc = mysqli_real_escape_string($conn, $isi);
            $k_esc = mysqli_real_escape_string($conn, $kategori);
            $t_esc = mysqli_real_escape_string($conn, $tanggal);
            $e_esc = mysqli_real_escape_string($conn, $excerpt);
            
            if ($id > 0) {
                if ($gambar !== null) {
                    $g_esc = mysqli_real_escape_string($conn, $gambar);
                    $q_upd = "UPDATE pengumuman SET judul='$j_esc', isi='$i_esc', kategori='$k_esc', tanggal='$t_esc', excerpt='$e_esc', gambar='$g_esc' WHERE id='$id'";
                } else {
                    $q_upd = "UPDATE pengumuman SET judul='$j_esc', isi='$i_esc', kategori='$k_esc', tanggal='$t_esc', excerpt='$e_esc' WHERE id='$id'";
                }
                mysqli_query($conn, $q_upd);
            } else {
                $g_esc = $gambar !== null ? mysqli_real_escape_string($conn, $gambar) : '';
                $q_ins = "INSERT INTO pengumuman (id_admin, judul, isi, kategori, tanggal, excerpt, gambar) VALUES ('$adminId', '$j_esc', '$i_esc', '$k_esc', '$t_esc', '$e_esc', '$g_esc')";
                mysqli_query($conn, $q_ins);
            }
        }
        header('Location: kelolaberita.php');
        exit;
    }

    if ($act == 'hapus') {
        if (isset($_POST['id'])) { $id = (int)$_POST['id']; } else { $id = 0; }
        if ($id > 0) {
            $q_del = "DELETE FROM pengumuman WHERE id='$id'";
            mysqli_query($conn, $q_del);
        }
        header('Location: kelolaberita.php');
        exit;
    }
}

// Query pengumuman
if (isset($_GET['kategori'])) { $filterKat = trim($_GET['kategori']); } else { $filterKat = ''; }
if (isset($_GET['q'])) { $searchQ = trim($_GET['q']); } else { $searchQ = ''; }

$sql = "SELECT * FROM pengumuman WHERE 1=1";

if ($filterKat != '') { 
    $k_esc = mysqli_real_escape_string($conn, $filterKat);
    $sql = $sql . " AND kategori='$k_esc'"; 
}
if ($searchQ != '') { 
    $q_esc = mysqli_real_escape_string($conn, $searchQ);
    $sql = $sql . " AND (judul LIKE '%$q_esc%' OR isi LIKE '%$q_esc%')"; 
}
$sql = $sql . " ORDER BY tanggal DESC, id DESC";

$h_berita = mysqli_query($conn, $sql);
$beritaList = array();
if ($h_berita) {
    while ($b = mysqli_fetch_assoc($h_berita)) {
        $beritaList[] = $b;
    }
}

$q_tp = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE sp.kode_status!='draft'";
$h_tp = mysqli_query($conn, $q_tp);
$r_tp = mysqli_fetch_assoc($h_tp);
if ($r_tp && isset($r_tp['cnt'])) { $totalProposal = (int)$r_tp['cnt']; } else { $totalProposal = 0; }

function katClass($k) {
    if ($k == 'Pengumuman') {
        return 'cat-gold';
    } else if ($k == 'Prestasi') {
        return 'cat-green';
    } else {
        return 'cat-blue';
    }
}
function fmtTgl($d) {
    if (!$d) return '—';
    return date('d M Y', strtotime($d));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Kelola Berita & Pengumuman — PKM Center</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .sidebar-accordion-body{display:none;margin:4px 0}.sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}.sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}.sidebar-accordion-toggle{cursor:pointer;user-select:none}
    /* News cards grid */
    .news-preview-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
    @media(max-width:900px){.news-preview-grid{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:560px){.news-preview-grid{grid-template-columns:1fr}}
    .news-preview-card{border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden;background:var(--white);transition:box-shadow var(--ease),transform var(--ease)}
    .news-preview-card:hover{box-shadow:var(--sh-md);transform:translateY(-2px)}
    .news-preview-img{width:100%;height:150px;object-fit:cover;background:var(--navy-bg);display:block}
    .news-preview-img-placeholder{display:flex;align-items:center;justify-content:center;height:150px;background:var(--navy-bg);font-size:2.5rem}
    .news-preview-body{padding:12px 14px}
    .news-preview-title{font-size:13px;font-weight:700;color:var(--text-900);line-height:1.4;margin-bottom:6px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .news-preview-date{font-size:11px;color:var(--text-400);margin-top:4px}
    /* Category badge */
    .cat-badge{display:inline-block;font-size:10.5px;font-weight:700;padding:2px 9px;border-radius:var(--r-full);margin-bottom:4px}
    .cat-gold{background:#FEF3C7;color:#D97706}
    .cat-green{background:#D1FAE5;color:#065F46}
    .cat-blue{background:#DBEAFE;color:#1D4ED8}
    /* Table thumb */
    .table-img-thumb{width:56px;height:56px;object-fit:cover;border-radius:var(--r-sm);background:var(--navy-bg);display:block}
    .table-img-placeholder{width:56px;height:56px;display:flex;align-items:center;justify-content:center;background:var(--navy-bg);border-radius:var(--r-sm);font-size:1.5rem}
    /* Modal scroll */
    .modal-backdrop{align-items:flex-start!important;overflow-y:auto!important;padding:32px 16px!important}
    .modal{max-height:none!important;overflow:visible!important}
    /* Image preview */
    .img-upload-preview{max-width:100%;max-height:180px;border-radius:var(--r-md);margin-top:8px;display:block}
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
          <nav class="breadcrumb"><a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span><span class="breadcrumb-current">Kelola Berita &amp; Pengumuman</span></nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">
        <!-- Greeting -->
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Kelola Berita &amp; Pengumuman 📰</div>
            <div class="greeting-sub">Tambah, ubah, dan hapus berita serta pengumuman yang tampil di halaman beranda.</div>
          </div>
          <div class="greeting-actions">
            <button class="btn btn-primary" onclick="openAdd()">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
              Tambah Berita
            </button>
          </div>
        </div>

        <!-- Filter Bar -->
        <div class="card animate-up">
          <div class="card-body" style="padding:14px 18px">
            <form method="GET" class="filter-bar">
              <select name="kategori" class="filter-select" onchange="this.form.submit()">
                <option value="" <?php if ($filterKat == '') { echo 'selected'; } ?>>Semua Kategori</option>
                <option value="Pengumuman" <?php if ($filterKat == 'Pengumuman') { echo 'selected'; } ?>>Pengumuman</option>
                <option value="Kegiatan"   <?php if ($filterKat == 'Kegiatan') { echo 'selected'; } ?>>Kegiatan</option>
                <option value="Prestasi"   <?php if ($filterKat == 'Prestasi') { echo 'selected'; } ?>>Prestasi</option>
              </select>
              <div class="search-wrap">
                <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="q" class="search-input" placeholder="Cari judul berita..." value="<?php echo htmlspecialchars($searchQ); ?>">
              </div>
              <button type="submit" class="btn btn-secondary btn-sm">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Cari
              </button>
            </form>
          </div>
        </div>

        <!-- Tabel Berita -->
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">📋 Daftar Berita &amp; Pengumuman</div>
            <span style="font-size:11px;font-weight:700;background:var(--navy-bg);color:var(--navy);padding:3px 10px;border-radius:var(--r-full)"><?php echo count($beritaList); ?> berita</span>
          </div>
          <div class="table-wrapper" style="overflow-x:auto">
            <?php if ($beritaList): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th style="width:70px">Gambar</th>
                  <th>Judul</th>
                  <th style="width:120px">Kategori</th>
                  <th style="width:110px">Tanggal</th>
                  <th style="width:120px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($beritaList as $b): ?>
                <tr>
                  <td style="vertical-align:middle">
                    <?php if ($b['gambar']): ?>
                    <img src="<?php echo htmlspecialchars($b['gambar']); ?>" class="table-img-thumb" alt="">
                    <?php else: ?>
                    <div class="table-img-placeholder">🖼️</div>
                    <?php endif; ?>
                  </td>
                  <td style="vertical-align:middle">
                    <div style="font-weight:600;font-size:13px;color:var(--text-900)"><?php echo htmlspecialchars($b['judul']); ?></div>
                    <?php if ($b['excerpt']): ?>
                    <div style="font-size:11px;color:var(--text-400);margin-top:2px;line-height:1.4"><?php echo htmlspecialchars(mb_substr($b['excerpt'],0,100)); ?>...</div>
                    <?php endif; ?>
                  </td>
                  <td style="vertical-align:middle">
                    <?php 
                    $kat = '—';
                    if (isset($b['kategori'])) { $kat = $b['kategori']; }
                    ?>
                    <span class="cat-badge <?php echo katClass($kat); ?>"><?php echo htmlspecialchars($kat); ?></span>
                  </td>
                  <td style="vertical-align:middle;font-size:12px;color:var(--text-500)"><?php echo fmtTgl($b['tanggal']); ?></td>
                  <td style="vertical-align:middle">
                    <div class="table-actions">
                      <button class="btn btn-warning btn-sm" onclick='openEdit(<?php echo htmlspecialchars(json_encode($b), ENT_QUOTES); ?>)'>✏️ Edit</button>
                      <button class="btn btn-outline-danger btn-sm" onclick="openHapus(<?php echo $b['id']; ?>,'<?php echo addslashes($b['judul']); ?>')">🗑️ Hapus</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon" style="font-size:2.5rem">📭</div>
              <div class="empty-title">Belum ada berita</div>
              <div class="empty-text">Klik <strong>Tambah Berita</strong> untuk mulai menambahkan.</div>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Preview 3 Terbaru -->
        <?php if ($beritaList): ?>
        <div class="card animate-up">
          <div class="card-header"><div class="card-title">👁️ Preview di Halaman Beranda (3 Terbaru)</div></div>
          <div class="card-body">
            <div class="news-preview-grid">
              <?php foreach (array_slice($beritaList,0,3) as $b): ?>
              <div class="news-preview-card">
                <?php if ($b['gambar']): ?>
                <img src="<?php echo htmlspecialchars($b['gambar']); ?>" class="news-preview-img" alt="<?php echo htmlspecialchars($b['judul']); ?>">
                <?php else: ?>
                <div class="news-preview-img-placeholder">🖼️</div>
                <?php endif; ?>
                <div class="news-preview-body">
                  <?php 
                  $kat = '';
                  if (isset($b['kategori'])) { $kat = $b['kategori']; }
                  ?>
                  <span class="cat-badge <?php echo katClass($kat); ?>"><?php echo htmlspecialchars($kat); ?></span>
                  <div class="news-preview-title"><?php echo htmlspecialchars($b['judul']); ?></div>
                  <?php if ($b['excerpt']): ?>
                  <div style="font-size:12px;color:var(--text-500);line-height:1.5"><?php echo htmlspecialchars(mb_substr($b['excerpt'],0,120)); ?>...</div>
                  <?php endif; ?>
                  <div class="news-preview-date"><?php echo fmtTgl($b['tanggal']); ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </main>
      <footer class="page-footer">© 2026 PKM Center UPN Veteran Yogyakarta</footer>
    </div>
  </div>

  <!-- Modal Tambah/Edit Berita -->
  <div class="modal-backdrop" id="modalBerita">
    <div class="modal" style="max-width:580px;width:100%">
      <div class="modal-header">
        <div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div>
          <div class="modal-title" id="modalBeritaTitle">Tambah Berita</div>
          <div class="modal-sub" id="modalBeritaSub">Isi form untuk menambahkan berita baru</div>
        </div>
      </div>
      <form method="POST" id="formBerita">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="fId">
        <input type="hidden" name="gambar_data" id="fGambarData">
        <div class="modal-body" style="padding:0 20px 20px;display:flex;flex-direction:column;gap:14px;max-height:65vh;overflow-y:auto">

          <div class="form-group" style="margin:0">
            <label class="form-label">Judul <span class="required">*</span></label>
            <input type="text" name="judul" class="form-control" id="fJudul" placeholder="Judul berita..." maxlength="200" required>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group" style="margin:0">
              <label class="form-label">Kategori <span class="required">*</span></label>
              <select name="kategori" class="form-control" id="fKategori">
                <option value="Pengumuman">Pengumuman</option>
                <option value="Kegiatan">Kegiatan</option>
                <option value="Prestasi">Prestasi</option>
              </select>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Tanggal <span class="required">*</span></label>
              <input type="date" name="tanggal" class="form-control" id="fTanggal" required>
            </div>
          </div>

          <div class="form-group" style="margin:0">
            <label class="form-label">Isi Lengkap</label>
            <textarea name="isi" class="form-control" id="fIsi" rows="5" placeholder="Tulis isi lengkap berita..."></textarea>
            <div style="font-size:11px;color:var(--text-400);margin-top:4px">💡 Ringkasan (excerpt) otomatis dibuat dari 180 karakter pertama.</div>
          </div>

          <div class="form-group" style="margin:0">
            <label class="form-label">Unggah Gambar</label>
            <input type="file" class="form-control" id="fGambar" accept="image/*" onchange="handleImageUpload(event)">
            <div id="imgPreviewWrap" style="display:none;margin-top:8px">
              <img id="imgPreview" class="img-upload-preview" src="" alt="Preview">
              <button type="button" class="btn btn-secondary btn-sm" style="margin-top:6px" onclick="clearImage()">Hapus Gambar</button>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeBeritaModal()">Batal</button>
          <button type="submit" class="btn btn-primary">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Hapus -->
  <div class="modal-backdrop" id="modalHapus" style="align-items:center;justify-content:center">
    <div class="modal" style="max-width:420px">
      <div class="modal-header">
        <div class="modal-icon danger">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div>
          <div class="modal-title">Hapus Berita</div>
          <div class="modal-sub">Tindakan ini tidak dapat dibatalkan</div>
        </div>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" id="hapusId">
        <div class="modal-body" style="padding:0 20px 16px">
          <p style="font-size:14px;color:var(--text-700);margin:0">Yakin ingin menghapus:<br><strong id="hapusJudul" style="color:var(--c-tolak)">—</strong>?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalHapus')">Batal</button>
          <button type="submit" class="btn btn-danger">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6"/></svg>
            Hapus
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php include '_footer.php'; ?>

  <script>
    /* ── Open Modal Tambah ──────────────────────────── */
    function openAdd() {
      document.getElementById('modalBeritaTitle').textContent = 'Tambah Berita';
      document.getElementById('modalBeritaSub').textContent   = 'Isi form untuk menambahkan berita baru';
      document.getElementById('fId').value       = '';
      document.getElementById('fJudul').value    = '';
      document.getElementById('fKategori').value = 'Pengumuman';
      document.getElementById('fTanggal').value  = new Date().toISOString().slice(0,10);
      document.getElementById('fIsi').value      = '';
      document.getElementById('fGambarData').value = '';
      clearImage();
      openModal('modalBerita');
    }

    /* ── Open Modal Edit ────────────────────────────── */
    function openEdit(b) {
      document.getElementById('modalBeritaTitle').textContent = 'Edit Berita';
      document.getElementById('modalBeritaSub').textContent   = 'Mengedit: ' + b.judul;
      document.getElementById('fId').value       = b.id;
      document.getElementById('fJudul').value    = b.judul    || '';
      document.getElementById('fKategori').value = b.kategori || 'Pengumuman';
      // Ambil bagian date saja dari datetime
      const tgl = b.tanggal ? b.tanggal.slice(0,10) : '';
      document.getElementById('fTanggal').value  = tgl;
      document.getElementById('fIsi').value      = b.isi      || '';
      document.getElementById('fGambarData').value = b.gambar || '';
      if (b.gambar) {
        document.getElementById('imgPreview').src = b.gambar;
        document.getElementById('imgPreviewWrap').style.display = 'block';
      } else {
        clearImage();
      }
      openModal('modalBerita');
    }

    function closeBeritaModal() { closeModal('modalBerita'); }

    /* ── Open Modal Hapus ───────────────────────────── */
    function openHapus(id, judul) {
      document.getElementById('hapusId').value        = id;
      document.getElementById('hapusJudul').textContent = judul;
      openModal('modalHapus');
    }

    /* ── Image Upload → base64 ─────────────────────── */
    function handleImageUpload(e) {
      const file = e.target.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        alert('File harus berupa gambar.'); return;
      }
      if (file.size > 5 * 1024 * 1024) {
        alert('Ukuran gambar maksimal 5MB.'); return;
      }
      const reader = new FileReader();
      reader.onload = function(ev) {
        document.getElementById('fGambarData').value = ev.target.result;
        document.getElementById('imgPreview').src    = ev.target.result;
        document.getElementById('imgPreviewWrap').style.display = 'block';
      };
      reader.readAsDataURL(file);
    }

    function clearImage() {
      document.getElementById('fGambar').value       = '';
      document.getElementById('fGambarData').value   = '';
      document.getElementById('imgPreview').src       = '';
      document.getElementById('imgPreviewWrap').style.display = 'none';
    }

    /* ── Tutup modal saat klik backdrop ──────────────── */
    document.getElementById('modalBerita').addEventListener('click', function(e){
      if (e.target === this) closeBeritaModal();
    });
    document.getElementById('modalHapus').addEventListener('click', function(e){
      if (e.target === this) closeModal('modalHapus');
    });
  </script>
</body>
</html>
