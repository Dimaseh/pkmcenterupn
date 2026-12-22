<?php
// _sidebar.php — sidebar admin identik dengan index.html
// Requires: $adminNama, $activePage
if (isset($activePage)) { $_ap = $activePage; } else { $_ap = ''; }
$isAdminPkm = isset($_SESSION['user']['admin_role']) && $_SESSION['user']['admin_role'] === 'admin_pkm';
$isSuperAdmin = isset($_SESSION['user']['admin_role']) && $_SESSION['user']['admin_role'] === 'super_admin';
function navActive($page, $current) {
    if ($page == $current) { return ' active'; } else { return ''; }
}
// Badge proposal — ambil dari DB jika belum ditetapkan di halaman pemanggil
if (!isset($totalProposal) && isset($conn)) {
  $badgeScope = $isAdminPkm ? "sp.kode_status IN ('diajukan','lolos_t1')" : "sp.kode_status != 'draft'";
  $q_badge = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id = p.id_status WHERE $badgeScope";
    $h_badge = mysqli_query($conn, $q_badge);
    if ($h_badge) {
        $r_badge = mysqli_fetch_assoc($h_badge);
        if ($r_badge && isset($r_badge['cnt'])) {
            $totalProposal = (int)$r_badge['cnt'];
        } else {
            $totalProposal = 0;
        }
    } else {
        $totalProposal = 0;
    }
}
if (!isset($totalProposal)) { $totalProposal = 0; }
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-inner">
    <div class="sidebar-header">
      <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo"
        onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
      <div class="sidebar-brand">
        <div class="sidebar-brand-name">PKM Center</div>
        <div class="sidebar-brand-sub">Admin Panel</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a href="index.php" class="sidebar-link<?php echo navActive('dashboard',$_ap); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        <span class="link-text">Dashboard</span>
      </a>

      <a href="data-usulan.php" class="sidebar-link<?php echo navActive('data-usulan',$_ap); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <span class="link-text"><?php echo $isAdminPkm ? 'Review Tahap 1' : 'Data Usulan'; ?></span>
        <span class="sidebar-badge"><?php if (isset($totalProposal)) { echo $totalProposal; } else { echo 0; } ?></span>
      </a>

      <?php if (!$isAdminPkm): ?>
      <a href="periode.php" class="sidebar-link<?php echo navActive('periode',$_ap); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
        </svg>
        <span class="link-text">Periode Seleksi</span>
      </a>
      <?php endif; ?>

      <a href="assign-reviewer.php" class="sidebar-link<?php echo navActive('assign-reviewer',$_ap); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <span class="link-text">Assign Reviewer</span>
      </a>

      <?php if (!$isAdminPkm): ?>
      <div class="sidebar-accordion<?php echo in_array($_ap,['data-mahasiswa','data-reviewer','data-pembimbing','tambah-akun','admin-internal','verifikasi-dosen']) ? ' open' : ''; ?>" id="accordionAkun">
        <div class="sidebar-link sidebar-accordion-toggle" onclick="toggleAccordion('accordionAkun')">
          <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
          <span class="link-text" style="flex:1">Manajemen Akun</span>
          <svg class="accordion-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor"
            style="width:16px;height:16px;transition:transform 0.2s">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </div>
        <div class="sidebar-accordion-body">
          <a href="data-mahasiswa.php" class="sidebar-link sidebar-link-sub<?php echo navActive('data-mahasiswa',$_ap); ?>">
            <span class="link-text">Data Mahasiswa</span>
          </a>
          <a href="data-reviewer.php" class="sidebar-link sidebar-link-sub<?php echo navActive('data-reviewer',$_ap); ?>">
            <span class="link-text">Data Reviewer</span>
          </a>
          <a href="data-pembimbing.php" class="sidebar-link sidebar-link-sub<?php echo navActive('data-pembimbing',$_ap); ?>">
            <span class="link-text">Data Dosen Pembimbing</span>
          </a>
          <a href="verifikasi-dosen.php" class="sidebar-link sidebar-link-sub<?php echo navActive('verifikasi-dosen',$_ap); ?>">
            <span class="link-text">Verifikasi Dosen</span>
          </a>
          <a href="admin-internal.php" class="sidebar-link sidebar-link-sub<?php echo navActive('admin-internal',$_ap); ?>">
            <span class="link-text">Admin Internal</span>
          </a>
        </div>
      </div>

      <div class="sidebar-accordion<?php echo in_array($_ap,['kelolaberita','kelolagaleri']) ? ' open' : ''; ?>" id="accordionKonten">
        <div class="sidebar-link sidebar-accordion-toggle" onclick="toggleAccordion('accordionKonten')">
          <div class="sidebar-icon" style="font-size:16px">📰</div>
          <span class="link-text" style="flex:1">Kelola Konten</span>
          <svg class="accordion-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor"
            style="width:16px;height:16px;transition:transform 0.2s">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </div>
        <div class="sidebar-accordion-body">
          <a href="kelolaberita.php" class="sidebar-link sidebar-link-sub<?php echo navActive('kelolaberita',$_ap); ?>">
            <span class="link-text">Berita &amp; Pengumuman</span>
          </a>
          <a href="kelolagaleri.php" class="sidebar-link sidebar-link-sub<?php echo navActive('kelolagaleri',$_ap); ?>">
            <span class="link-text">Galeri Kegiatan 🖼️</span>
          </a>
        </div>
      </div>
      <?php endif; ?>

      <div class="sidebar-sep"></div>
      <?php if ($isSuperAdmin): ?>
      <a href="ubah-sandi.php" class="sidebar-link<?php echo navActive('ubah-sandi',$_ap); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg>
        <span class="link-text">Ubah kata sandi</span>
      </a>
      <?php endif; ?>
      <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
        </svg>
        <span class="link-text">Keluar</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminNama); ?>&background=1B3A6B&color=fff&size=64"
          class="sidebar-avatar" alt="Avatar">
        <div class="sidebar-user-info">
          <div class="sidebar-user-name"><?php echo htmlspecialchars($adminNama); ?></div>
          <div class="sidebar-user-role"><?php echo $isAdminPkm ? 'Admin PKM Internal' : 'Super Administrator'; ?></div>
        </div>
      </div>
    </div>
  </div>
</aside>
