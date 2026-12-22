<?php
// _footer.php — shared JS untuk sidebar, modal, toast — identik dengan HTML original
?>
  <div class="toast-wrap" id="toastWrap"></div>

  <script>
    /* ── Sidebar ───────────────────────────────────── */
    const LS_KEY  = 'pkm_sidebar';
    const sidebar = document.getElementById('sidebar');
    const mainEl  = document.getElementById('main');
    const overlay = document.getElementById('overlay');

    function setCollapsed(c) {
      sidebar.classList.toggle('collapsed', c);
      if (mainEl) mainEl.classList.toggle('sidebar-collapsed', c);
      try { localStorage.setItem(LS_KEY, c ? '1' : '0'); } catch(e) {}
    }
    function toggleSidebar() { setCollapsed(!sidebar.classList.contains('collapsed')); }
    try { if (localStorage.getItem(LS_KEY) === '1') setCollapsed(true); } catch(e) {}

    function openMobile()  { sidebar.classList.add('mobile-open'); overlay.classList.add('show'); document.body.style.overflow='hidden'; }
    function closeMobile() { sidebar.classList.remove('mobile-open'); overlay.classList.remove('show'); document.body.style.overflow=''; }

    /* ── Accordion ─────────────────────────────────── */
    function toggleAccordion(id) { document.getElementById(id)?.classList.toggle('open'); }

    /* ── Modal ─────────────────────────────────────── */
    function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
    function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

    /* ── Toast ─────────────────────────────────────── */
    const TOAST_ICONS = {
      success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
      danger:  '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
      warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
      info:    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
    };
    function toast(type, title, message) {
      const id = 'toast-' + Date.now();
      const el = document.createElement('div');
      el.className = `toast t-${type}`;
      el.id = id;
      el.innerHTML = `
        <div class="toast-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">${TOAST_ICONS[type]||TOAST_ICONS.info}</svg></div>
        <div class="toast-msg"><div class="toast-titl">${title}</div><div class="toast-text">${message||''}</div></div>
        <button class="toast-close" onclick="document.getElementById('${id}')?.remove()">
          <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>`;
      document.getElementById('toastWrap').appendChild(el);
      setTimeout(() => document.getElementById(id)?.remove(), 4500);
    }
  </script>
