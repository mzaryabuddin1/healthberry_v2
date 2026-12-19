/* Administrator dashboard graphs (sections: Sales, Field activity, Attendance, Doctors & gifts). */
(function () {
  var root = document.getElementById('chartSections');
  if (!root || !window.HBCharts) return;
  var C = HBCharts;
  var VIS = { completed: '#21aa5b', planned: '#3b82f6', checked_in: '#14b8a6', missed: '#ef4444', cancelled: '#9ca3af', pending_approval: '#f59e0b', rejected: '#6b7280' };

  function empty(id, isEmpty) {
    var n = root.querySelector('[data-empty="' + id + '"]'), c = document.getElementById(id);
    if (n) n.style.display = isEmpty ? 'block' : 'none';
    if (c) c.parentNode.style.display = isEmpty ? 'none' : '';
    return isEmpty;
  }

  fetch(root.getAttribute('data-url') + location.search, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var s = d.sales, f = d.field, a = d.attendance, n = d.network;

      C.bar('cSalesTarget', s.months, (s.target.some(Boolean) ? [{ name: 'Target', data: s.target, color: C.AMBER }] : []).concat([{ name: 'Approved sales', data: s.approved, color: C.G }]), { legend: true, yfmt: C.k, height: 280 });
      C.bar('cSalesMonth', s.months, [{ name: 'Approved', data: s.approved, color: C.G }, { name: 'Entered', data: s.entered, color: C.G2 }], { legend: true, yfmt: C.k });
      if (!empty('cSalesTop', !s.top.data.length)) C.bar('cSalesTop', s.top.labels, [{ name: 'Approved sales', data: s.top.data, color: C.G }], { horizontal: true, yfmt: C.k });
      if (!empty('cPipe', !s.pipeline.data.length)) C.donut('cPipe', s.pipeline.labels, s.pipeline.data);

      C.bar('cCalls', f.days, [{ name: 'Valid calls', data: f.calls, color: C.BLUE }]);
      if (!empty('cVisits', !f.visits.data.length)) C.donut('cVisits', f.visits.labels, f.visits.data, f.visits.keys.map(function (k) { return VIS[k] || '#9ca3af'; }));

      C.area('cAtt', a.days, [{ name: 'Present %', data: a.pct.map(function (v) { return v === null ? null : v; }), color: C.AMBER }], { max: 100, yfmt: function (v) { return Math.round(v) + '%'; } });
      if (!empty('cTeams', !a.teams.labels.length)) C.bar('cTeams', a.teams.labels, [{ name: 'Present', data: a.teams.present, color: C.G }, { name: 'On leave', data: a.teams.leave, color: '#0d9488' }, { name: 'Below target', data: a.teams.absent, color: '#f3b4b4' }], { stacked: true, legend: true });

      var sp = d.speciality;
      if (!empty('cSpecProduct', !sp.product.data.length)) C.bar('cSpecProduct', sp.product.labels, [{ name: 'Approved sales', data: sp.product.data, color: C.G }], { horizontal: true, yfmt: C.k, labelWidth: 260 });
      if (!empty('cSpecSales', !sp.sales.data.length)) C.bar('cSpecSales', sp.sales.labels, [{ name: 'Approved sales', data: sp.sales.data, color: C.BLUE }], { horizontal: true, yfmt: C.k, labelWidth: 160 });
      if (!empty('cSpecQty', !sp.qty.data.length)) C.bar('cSpecQty', sp.qty.labels, [{ name: 'Quantity', data: sp.qty.data, color: C.G }, { name: 'Bonus', data: sp.qty.bonus, color: C.AMBER || '#f59e0b' }], { horizontal: true, stacked: true, legend: true, labelWidth: 160 });

      C.bar('cDocs', n.months, [{ name: 'Doctors', data: n.added, color: C.PURPLE }]);
      if (!empty('cCities', !n.cities.data.length)) C.bar('cCities', n.cities.labels, [{ name: 'Doctors', data: n.cities.data, color: C.PURPLE }], { horizontal: true });
      if (!empty('cGifts', !n.gifts.data.length)) C.bar('cGifts', n.gifts.labels, [{ name: 'Given', data: n.gifts.data, color: C.PINK }]);
    })
    .catch(function () { root.insertAdjacentHTML('afterbegin', '<div class="hb-flash hb-flash-error">Charts could not be loaded.</div>'); });
})();
