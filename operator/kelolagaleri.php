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
$activePage = 'kelolagaleri';

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) { $act = $_POST['action']; } else { $act = ''; }

    if ($act == 'save') {
        if (isset($_POST['id'])) { $id = (int)$_POST['id']; } else { $id = 0; }
        if (isset($_POST['judul'])) { $judul = trim($_POST['judul']); } else { $judul = ''; }
        if (isset($_POST['deskripsi'])) { $deskripsi = trim($_POST['deskripsi']); } else { $deskripsi = ''; }
        if (isset($_POST['tanggal'])) { $tanggal = trim($_POST['tanggal']); } else { $tanggal = date('Y-m-d'); }
        
        $gambar = null;
        if (isset($_POST['gambar_data']) && $_POST['gambar_data'] != '') {
            $gambar = $_POST['gambar_data'];
        }

        if ($judul != '') {
            $j_esc = mysqli_real_escape_string($conn, $judul);
            $d_esc = mysqli_real_escape_string($conn, $deskripsi);
            $t_esc = mysqli_real_escape_string($conn, $tanggal);
            
            if ($id > 0) {
                if ($gambar !== null) {
                    $g_esc = mysqli_real_escape_string($conn, $gambar);
                    $q_upd = "UPDATE galeri SET judul='$j_esc', deskripsi='$d_esc', tanggal='$t_esc', gambar='$g_esc' WHERE id='$id'";
                } else {
                    $q_upd = "UPDATE galeri SET judul='$j_esc', deskripsi='$d_esc', tanggal='$t_esc' WHERE id='$id'";
                }
                mysqli_query($conn, $q_upd);
            } else {
                $g_esc = $gambar !== null ? mysqli_real_escape_string($conn, $gambar) : '';
                $q_ins = "INSERT INTO galeri (id_admin, judul, deskripsi, tanggal, gambar) VALUES ('$adminId', '$j_esc', '$d_esc', '$t_esc', '$g_esc')";
                mysqli_query($conn, $q_ins);
            }
        }
        header('Location: kelolagaleri.php?saved=1');
        exit;
    }

    if ($act == 'hapus') {
        if (isset($_POST['id'])) { $id = (int)$_POST['id']; } else { $id = 0; }
        if ($id > 0) {
            $q_del = "DELETE FROM galeri WHERE id='$id'";
            mysqli_query($conn, $q_del);
        }
        header('Location: kelolagaleri.php');
        exit;
    }
}

// ── Query galeri ─────────────────────────────────────────────────────────────
if (isset($_GET['q'])) { $searchQ = trim($_GET['q']); } else { $searchQ = ''; }
$sql = "SELECT * FROM galeri WHERE 1=1";

if ($searchQ != '') { 
    $q_esc = mysqli_real_escape_string($conn, $searchQ);
    $sql = $sql . " AND (judul LIKE '%$q_esc%' OR deskripsi LIKE '%$q_esc%')"; 
}
$sql = $sql . " ORDER BY tanggal DESC, id DESC";

$h_galeri = mysqli_query($conn, $sql);
$galeriList = array();
if ($h_galeri) {
    while ($b = mysqli_fetch_assoc($h_galeri)) {
        $galeriList[] = $b;
    }
}

$saved = false;
if (isset($_GET['saved'])) {
    $saved = true;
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
  <title>Kelola Galeri Kegiatan — PKM Center</title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <style>
    .sidebar-accordion-body{display:none;margin:4px 0}.sidebar-accordion.open .sidebar-accordion-body{display:block}
    .sidebar-accordion.open .accordion-arrow{transform:rotate(180deg)}.sidebar-link-sub{padding-left:48px!important;margin-bottom:4px}.sidebar-accordion-toggle{cursor:pointer;user-select:none}
    /* Gallery preview grid */
    .gallery-preview-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
    @media(max-width:900px){.gallery-preview-grid{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:560px){.gallery-preview-grid{grid-template-columns:1fr}}
    .gallery-preview-card{border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden;background:var(--white);transition:box-shadow var(--ease),transform var(--ease)}
    .gallery-preview-card:hover{box-shadow:var(--sh-md);transform:translateY(-2px)}
    .gallery-preview-img{width:100%;height:180px;object-fit:cover;background:var(--navy-bg);display:block}
    .gallery-preview-img-placeholder{display:flex;align-items:center;justify-content:center;height:180px;background:var(--navy-bg);font-size:3rem}
    .gallery-preview-body{padding:12px 14px}
    .gallery-preview-title{font-size:13px;font-weight:700;color:var(--text-900);line-height:1.4;margin-bottom:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .gallery-preview-date{font-size:11px;color:var(--text-400);margin-top:4px}
    .gallery-preview-actions{display:flex;gap:6px;padding:8px 14px 12px;border-top:1px solid var(--border)}
    /* Table thumb */
    .table-img-thumb{width:64px;height:64px;object-fit:cover;border-radius:var(--r-md);display:block}
    .table-img-placeholder{width:64px;height:64px;display:flex;align-items:center;justify-content:center;background:var(--navy-bg);border-radius:var(--r-md);font-size:1.8rem}
    /* Modal */
    .modal-backdrop{align-items:flex-start!important;overflow-y:auto!important;padding:32px 16px!important}
    .modal{max-height:none!important;overflow:visible!important}
    .img-upload-preview{max-width:100%;max-height:200px;border-radius:var(--r-md);margin-top:8px;display:block}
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
          <nav class="breadcrumb">
            <a href="index.php">PKM Center</a><span class="breadcrumb-sep">›</span>
            <a href="kelolaberita.php">Kelola Konten</a><span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current">Kelola Galeri</span>
          </nav>
        </div>
        <div class="topbar-right">
          <div class="topbar-user">
            <div class="topbar-user-info"><span class="topbar-user-name"><?php echo htmlspecialchars($adminNama); ?></span><span class="topbar-user-role">Operator</span></div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64" class="topbar-avatar" alt="Avatar">
          </div>
        </div>
      </header>

      <main class="page-content">

        <?php if ($saved): ?>
        <div style="background:#D1FAE5;border:1px solid #6EE7B7;border-radius:8px;padding:12px 16px;font-size:13px;font-weight:600;color:#065F46;margin-bottom:16px;display:flex;align-items:center;gap:8px">
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          Galeri berhasil disimpan.
        </div>
        <?php endif; ?>

        <!-- Greeting -->
        <div class="greeting animate-up">
          <div class="greeting-left">
            <div class="greeting-title">Kelola Galeri Kegiatan 🖼️</div>
            <div class="greeting-sub">Tambah, ubah, dan hapus foto dokumentasi yang tampil di halaman Galeri beranda.</div>
          </div>
          <div class="greeting-actions">
            <a href="kelolaberita.php" class="btn btn-outline-navy btn-sm">📰 Kelola Berita</a>
            <button class="btn btn-primary" onclick="openAdd()">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
              Tambah Foto
            </button>
          </div>
        </div>

        <!-- Filter -->
        <div class="card animate-up">
          <div class="card-body" style="padding:14px 18px">
            <form method="GET" class="filter-bar">
              <div class="search-wrap">
                <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="q" class="search-input" placeholder="Cari judul atau deskripsi..." value="<?php echo htmlspecialchars($searchQ); ?>">
              </div>
              <button type="submit" class="btn btn-secondary btn-sm">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Cari
              </button>
              <?php if ($searchQ): ?><a href="kelolagaleri.php" class="btn btn-secondary btn-sm">✕ Reset</a><?php endif; ?>
            </form>
          </div>
        </div>

        <!-- Tabel Galeri -->
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">📋 Daftar Foto Galeri</div>
            <span style="font-size:11px;font-weight:700;background:var(--navy-bg);color:var(--navy);padding:3px 10px;border-radius:var(--r-full)"><?php echo count($galeriList); ?> foto</span>
          </div>
          <div class="table-wrapper" style="overflow-x:auto">
            <?php if ($galeriList): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th style="width:80px">Foto</th>
                  <th>Judul &amp; Deskripsi</th>
                  <th style="width:120px">Tanggal</th>
                  <th style="width:130px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($galeriList as $g): ?>
                <tr>
                  <td style="vertical-align:middle">
                    <?php if ($g['gambar']): ?>
                    <img src="<?php echo htmlspecialchars($g['gambar']); ?>" class="table-img-thumb" alt="">
                    <?php else: ?>
                    <div class="table-img-placeholder">🖼️</div>
                    <?php endif; ?>
                  </td>
                  <td style="vertical-align:middle">
                    <div style="font-weight:600;font-size:13px;color:var(--text-900)"><?php echo htmlspecialchars($g['judul']); ?></div>
                    <?php if ($g['deskripsi']): ?>
                    <div style="font-size:11.5px;color:var(--text-400);margin-top:3px;line-height:1.4"><?php echo htmlspecialchars(mb_substr($g['deskripsi'],0,100)); ?><?php echo mb_strlen($g['deskripsi'])>100?'...':''; ?></div>
                    <?php endif; ?>
                  </td>
                  <td style="vertical-align:middle;font-size:12px;color:var(--text-500)"><?php echo fmtTgl($g['tanggal']); ?></td>
                  <td style="vertical-align:middle">
                    <div class="table-actions">
                      <button class="btn btn-warning btn-sm" onclick='openEdit(<?php echo htmlspecialchars(json_encode($g), ENT_QUOTES); ?>)'>✏️ Edit</button>
                      <button class="btn btn-outline-danger btn-sm" onclick="openHapus(<?php echo $g['id']; ?>,'<?php echo addslashes($g['judul']); ?>')">🗑️ Hapus</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon" style="font-size:2.5rem">🖼️</div>
              <div class="empty-title">Belum ada foto galeri</div>
              <div class="empty-text">Klik <strong>Tambah Foto</strong> untuk mulai menambahkan dokumentasi kegiatan.</div>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Preview Grid (6 terbaru) -->
        <?php if ($galeriList): ?>
        <div class="card animate-up">
          <div class="card-header">
            <div class="card-title">👁️ Preview di Halaman Galeri (6 Terbaru)</div>
            <a href="../galeri.html" target="_blank" class="btn btn-ghost btn-sm" style="font-size:11.5px">Buka Halaman Galeri ↗</a>
          </div>
          <div class="card-body">
            <div class="gallery-preview-grid">
              <?php foreach (array_slice($galeriList,0,6) as $g): ?>
              <div class="gallery-preview-card">
                <?php if ($g['gambar']): ?>
                <img src="<?php echo htmlspecialchars($g['gambar']); ?>" class="gallery-preview-img" alt="<?php echo htmlspecialchars($g['judul']); ?>">
                <?php else: ?>
                <div class="gallery-preview-img-placeholder">🖼️</div>
                <?php endif; ?>
                <div class="gallery-preview-body">
                  <div class="gallery-preview-title"><?php echo htmlspecialchars($g['judul']); ?></div>
                  <?php if ($g['deskripsi']): ?>
                  <div style="font-size:12px;color:var(--text-500);line-height:1.5;margin-top:2px"><?php echo htmlspecialchars(mb_substr($g['deskripsi'],0,80)); ?>...</div>
                  <?php endif; ?>
                  <div class="gallery-preview-date"><?php echo fmtTgl($g['tanggal']); ?></div>
                </div>
                <div class="gallery-preview-actions">
                  <button class="btn btn-warning btn-sm" style="flex:1" onclick='openEdit(<?php echo htmlspecialchars(json_encode($g), ENT_QUOTES); ?>)'>✏️ Edit</button>
                  <button class="btn btn-outline-danger btn-sm" style="flex:1" onclick="openHapus(<?php echo $g['id']; ?>,'<?php echo addslashes($g['judul']); ?>')">🗑️ Hapus</button>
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

  <!-- Modal Tambah/Edit Galeri -->
  <div class="modal-backdrop" id="modalGaleri">
    <div class="modal" style="max-width:560px;width:100%">
      <div class="modal-header">
        <div class="modal-icon" style="background:var(--navy-bg);color:var(--navy)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
          <div class="modal-title" id="modalGaleriTitle">Tambah Foto Kegiatan</div>
          <div class="modal-sub" id="modalGaleriSub">Foto akan tampil di halaman Galeri beranda</div>
        </div>
      </div>
      <form method="POST" id="formGaleri">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="gId">
        <input type="hidden" name="gambar_data" id="gGambarData">
        <div class="modal-body" style="padding:0 20px 20px;display:flex;flex-direction:column;gap:14px;max-height:65vh;overflow-y:auto">

          <div class="form-group" style="margin:0">
            <label class="form-label">Judul / Caption <span class="required">*</span></label>
            <input type="text" name="judul" class="form-control" id="gJudul" placeholder="Contoh: Coaching Clinic PKM 2026" maxlength="300" required>
          </div>

          <div class="form-group" style="margin:0">
            <label class="form-label">Tanggal <span class="required">*</span></label>
            <input type="date" name="tanggal" class="form-control" id="gTanggal" required>
          </div>

          <div class="form-group" style="margin:0">
            <label class="form-label">Deskripsi <span style="font-size:11px;color:var(--text-400)">(opsional)</span></label>
            <textarea name="deskripsi" class="form-control" id="gDeskripsi" rows="3" placeholder="Deskripsi singkat kegiatan..."></textarea>
          </div>

          <div class="form-group" style="margin:0">
            <label class="form-label">Unggah Foto</label>
            <input type="file" class="form-control" id="gGambarFile" accept="image/*" onchange="handleGaleriImg(event)">
            <div style="font-size:11px;color:var(--text-400);margin-top:4px">💡 Maksimal 5MB. Format: JPG, PNG, WebP.</div>
            <div id="gImgPreviewWrap" style="display:none;margin-top:10px">
              <img id="gImgPreview" class="img-upload-preview" src="" alt="Preview">
              <button type="button" class="btn btn-secondary btn-sm" style="margin-top:6px" onclick="clearGaleriImg()">Hapus Foto</button>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeGaleriModal()">Batal</button>
          <button type="submit" class="btn btn-primary">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Hapus -->
  <div class="modal-backdrop" id="modalHapus">
    <div class="modal" style="max-width:420px">
      <div class="modal-header">
        <div class="modal-icon danger"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></div>
        <div><div class="modal-title">Hapus Foto</div><div class="modal-sub">Tindakan ini tidak dapat dibatalkan</div></div>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" id="hapusId">
        <div class="modal-body" style="padding:0 20px 16px">
          <p style="font-size:14px;color:var(--text-700);margin:0">Yakin ingin menghapus foto:<br><strong id="hapusJudul" style="color:var(--c-tolak)">—</strong>?</p>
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
    /* ── Buka modal Tambah ───────────────────────── */
    function openAdd() {
      document.getElementById('modalGaleriTitle').textContent = 'Tambah Foto Kegiatan';
      document.getElementById('modalGaleriSub').textContent   = 'Foto akan tampil di halaman Galeri beranda';
      document.getElementById('gId').value          = '';
      document.getElementById('gJudul').value       = '';
      document.getElementById('gTanggal').value     = new Date().toISOString().slice(0,10);
      document.getElementById('gDeskripsi').value   = '';
      document.getElementById('gGambarData').value  = '';
      clearGaleriImg();
      openModal('modalGaleri');
    }

    /* ── Buka modal Edit ─────────────────────────── */
    function openEdit(g) {
      document.getElementById('modalGaleriTitle').textContent = 'Edit Foto Kegiatan';
      document.getElementById('modalGaleriSub').textContent   = 'Mengedit: ' + g.judul;
      document.getElementById('gId').value          = g.id;
      document.getElementById('gJudul').value       = g.judul     || '';
      document.getElementById('gTanggal').value     = (g.tanggal  || '').slice(0,10);
      document.getElementById('gDeskripsi').value   = g.deskripsi || '';
      document.getElementById('gGambarData').value  = g.gambar    || '';
      if (g.gambar) {
        document.getElementById('gImgPreview').src   = g.gambar;
        document.getElementById('gImgPreviewWrap').style.display = 'block';
      } else {
        clearGaleriImg();
      }
      openModal('modalGaleri');
    }

    function closeGaleriModal() { closeModal('modalGaleri'); }

    /* ── Buka modal Hapus ─────────────────────────── */
    function openHapus(id, judul) {
      document.getElementById('hapusId').value          = id;
      document.getElementById('hapusJudul').textContent = judul;
      openModal('modalHapus');
    }

    /* ── Upload gambar → base64 ───────────────────── */
    function handleGaleriImg(e) {
      const file = e.target.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) { alert('File harus berupa gambar.'); return; }
      if (file.size > 5 * 1024 * 1024)   { alert('Ukuran gambar maksimal 5MB.'); return; }
      const reader = new FileReader();
      reader.onload = function(ev) {
        document.getElementById('gGambarData').value      = ev.target.result;
        document.getElementById('gImgPreview').src        = ev.target.result;
        document.getElementById('gImgPreviewWrap').style.display = 'block';
      };
      reader.readAsDataURL(file);
    }

    function clearGaleriImg() {
      document.getElementById('gGambarFile').value        = '';
      document.getElementById('gGambarData').value        = '';
      document.getElementById('gImgPreview').src          = '';
      document.getElementById('gImgPreviewWrap').style.display = 'none';
    }

    /* ── Tutup modal saat klik backdrop ─────────────── */
    document.getElementById('modalGaleri').addEventListener('click', function(e){ if (e.target === this) closeGaleriModal(); });
    document.getElementById('modalHapus').addEventListener('click',  function(e){ if (e.target === this) closeModal('modalHapus'); });
  </script>
</body>
</html>
