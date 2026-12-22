<?php
$currentFile = basename($_SERVER['PHP_SELF']);
function rvActive($f, $cur) {
    $targets = is_array($f) ? $f : array($f);
    return in_array($cur, $targets, true) ? ' active' : '';
}
if (isset($user['nama'])) { $rvNama = $user['nama']; } else { $rvNama = 'Reviewer'; }
if (isset($user['identitas'])) { $rvNuptk = $user['identitas']; } else if (isset($user['id'])) { $rvNuptk = $user['id']; } else { $rvNuptk = ''; }

// Hitung badge penugasan aktif
$rvBadge = 0;
if (isset($conn) && isset($dosenId)) {
    $q_badge = "SELECT COUNT(*) AS cnt FROM proposal p JOIN status_proposal sp ON sp.id=p.id_status WHERE p.nuptk_reviewer='$dosenId' AND sp.kode_status IN ('direview_t2','review_t3')";
    $h_badge = mysqli_query($conn, $q_badge);
    if ($h_badge) {
        $r_badge = mysqli_fetch_assoc($h_badge);
        if ($r_badge && isset($r_badge['cnt'])) {
            $rvBadge = (int)$r_badge['cnt'];
        }
    }
}
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-inner">
    <div class="sidebar-header">
      <img src="../assets/images/logo.png" class="sidebar-logo" alt="Logo" onerror="this.src='';this.style.background='rgba(255,255,255,0.2)'">
      <div class="sidebar-brand"><div class="sidebar-brand-name">PKM Center</div><div class="sidebar-brand-sub">Panel Reviewer</div></div>
    </div>
    <nav class="sidebar-nav">
      <a href="index.php" class="sidebar-link<?php echo rvActive('index.php',$currentFile); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span class="link-text">Dashboard</span>
      </a>
      <a href="penugasan.php" class="sidebar-link<?php echo rvActive(array('penugasan.php', 'review-detail.php'), $currentFile); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <span class="link-text">Penugasan Review</span>
        <?php if ($rvBadge > 0): ?><span class="sidebar-badge"><?php echo $rvBadge; ?></span><?php endif; ?>
      </a>
      <a href="riwayat.php" class="sidebar-link<?php echo rvActive('riwayat.php',$currentFile); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span class="link-text">Riwayat Review</span>
      </a>
      <a href="panduan-reviewer.php" class="sidebar-link<?php echo rvActive('panduan-reviewer.php',$currentFile); ?>">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        <span class="link-text">Panduan Penilaian</span>
      </a>
      <?php if (isset($user['peran_dosen']) && in_array('pembimbing', $user['peran_dosen'])): ?>
      <a href="../pembimbing/index.php" class="sidebar-link<?php echo rvActive('../pembimbing/index.php',$currentFile); ?>">
        <span class="link-text">Modul Pembimbing</span>
      </a>
      <?php endif; ?>
      <div class="sidebar-sep"></div>
      <a href="ubah-sandi.php" class="sidebar-link<?php echo rvActive('ubah-sandi.php', $currentFile); ?>" title="Ubah kata sandi">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V7a4.5 4.5 0 00-9 0v3.5m-1.5 0h12a1.5 1.5 0 011.5 1.5v8A1.5 1.5 0 0118 21.5H6A1.5 1.5 0 014.5 20v-8A1.5 1.5 0 016 10.5zm6 4v3"/></svg>
        <span class="link-text">Ubah kata sandi</span>
      </a>
      <a href="../login.php?logout=1" class="sidebar-link" style="color:rgba(255,160,160,0.85)">
        <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        <span class="link-text">Logout</span>
      </a>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($rvNama); ?>&background=1B3A6B&color=fff&size=64" class="sidebar-avatar" alt="Avatar">
        <div class="sidebar-user-info">
          <div class="sidebar-user-name"><?php echo htmlspecialchars($rvNama); ?></div>
          <div class="sidebar-user-role"><?php if ($rvNuptk != '') { echo htmlspecialchars($rvNuptk) . ' · '; } ?>Reviewer</div>
        </div>
        </div>
    </div>
  </div>
</aside>
