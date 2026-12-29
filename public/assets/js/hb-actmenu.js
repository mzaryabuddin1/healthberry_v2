/* Users table: one Action button opens the row menu. */
(function () {
  function closeAll() {
    document.querySelectorAll('.hb-actmenu-list').forEach(function (menu) { menu.hidden = true; });
    document.querySelectorAll('[data-actmenu]').forEach(function (btn) { btn.setAttribute('aria-expanded', 'false'); });
  }

  function place(btn, menu) {
    menu.hidden = false;
    var r = btn.getBoundingClientRect();
    var mw = menu.offsetWidth;
    var mh = menu.offsetHeight;
    var left = Math.min(r.right - mw, window.innerWidth - mw - 8);
    left = Math.max(8, left);
    var top = r.bottom + 4;
    if (top + mh > window.innerHeight - 8) top = Math.max(8, r.top - mh - 4);
    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-actmenu]');
    if (btn) {
      var menu = btn.parentNode.querySelector('.hb-actmenu-list');
      var open = menu.hidden;
      closeAll();
      if (open) {
        place(btn, menu);
        btn.setAttribute('aria-expanded', 'true');
      }
      return;
    }
    if (e.target.closest && e.target.closest('.hb-actmenu-list')) {
      if (e.target.closest('a, button')) closeAll();
      return;
    }
    closeAll();
  });

  window.addEventListener('scroll', closeAll, true);
  window.addEventListener('resize', closeAll);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
})();
