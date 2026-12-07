/* Searchable dropdowns: any <select data-search> becomes a type-to-filter list (works offline, keeps the real select for the form). */
(function () {
  'use strict';

  function build(sel) {
    if (sel.dataset.sbuilt) return;
    sel.dataset.sbuilt = '1';
    var wrap = document.createElement('div'); wrap.className = 'hb-ss';
    var input = document.createElement('input'); input.type = 'text'; input.className = sel.className + ' hb-ss-input'; input.autocomplete = 'off'; input.setAttribute('role', 'combobox');
    var list = document.createElement('div'); list.className = 'hb-ss-list'; list.hidden = true;
    sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(sel); wrap.appendChild(input); wrap.appendChild(list);
    sel.classList.add('hb-ss-native'); sel.tabIndex = -1;
    var placeholder = (sel.options[0] && sel.options[0].value === '' ? sel.options[0].text : 'Select') ;
    input.placeholder = placeholder + ' (type to search)';
    var active = -1;

    function label() { var o = sel.selectedOptions[0]; return o && o.value !== '' ? o.text : ''; }
    function show() { input.value = label(); }
    function render(q) {
      q = (q || '').toLowerCase().trim(); list.innerHTML = ''; active = -1;
      var any = false, grp = null, last = null;
      Array.prototype.forEach.call(sel.querySelectorAll('option'), function (o) {
        if (o.value === '') return;
        if (q && o.text.toLowerCase().indexOf(q) < 0) return;
        var g = o.parentNode.tagName === 'OPTGROUP' ? o.parentNode.label : '';
        if (g !== last) { last = g; if (g) { var h = document.createElement('div'); h.className = 'hb-ss-grp'; h.textContent = g; list.appendChild(h); } }
        var d = document.createElement('div'); d.className = 'hb-ss-opt' + (o.selected ? ' on' : ''); d.textContent = o.text; d.dataset.v = o.value;
        list.appendChild(d); any = true;
      });
      if (!any) { var n = document.createElement('div'); n.className = 'hb-ss-none'; n.textContent = 'No match'; list.appendChild(n); }
    }
    function open() { render(''); list.hidden = false; input.select(); var on = list.querySelector('.on'); if (on) on.scrollIntoView({ block: 'nearest' }); }
    function close() { list.hidden = true; show(); }
    function pick(v) { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); close(); }
    function opts() { return list.querySelectorAll('.hb-ss-opt'); }
    function mark(i) {
      var o = opts(); if (!o.length) return; active = (i + o.length) % o.length;
      Array.prototype.forEach.call(o, function (x, k) { x.classList.toggle('act', k === active); });
      o[active].scrollIntoView({ block: 'nearest' });
    }

    input.addEventListener('focus', open);
    input.addEventListener('click', function () { if (list.hidden) open(); });
    input.addEventListener('input', function () { list.hidden = false; render(input.value); mark(0); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) open(); else mark(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
      else if (e.key === 'Enter') { if (!list.hidden) { e.preventDefault(); var o = opts()[active >= 0 ? active : 0]; if (o) pick(o.dataset.v); } }
      else if (e.key === 'Escape') close();
    });
    list.addEventListener('mousedown', function (e) { e.preventDefault(); var o = e.target.closest('.hb-ss-opt'); if (o) pick(o.dataset.v); });
    input.addEventListener('blur', function () {
      if (input.value.trim() === '' && sel.value !== '' && !sel.required) { sel.value = ''; sel.dispatchEvent(new Event('change', { bubbles: true })); }
      close();
    });
    sel.addEventListener('change', show);
    if (sel.required) input.required = true;
    sel.required = false;   // validation is done on the visible box
    show();
  }

  function init() { document.querySelectorAll('select[data-search]').forEach(build); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
