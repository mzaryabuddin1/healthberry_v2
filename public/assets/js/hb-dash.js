/* Administrator dashboard graphs (sections: Sales, Field activity, Attendance, Doctors & gifts). */
(function () {
  var root = document.getElementById('chartSections');
  if (!root || !window.HBCharts) return;
  var C = HBCharts;
  var PAL = ['#21aa5b', '#3b82f6', '#f59e0b', '#8b5cf6', '#ef4444', '#14b8a6', '#6b7280', '#ec4899'];
  var VIS = { completed: '#21aa5b', planned: '#3b82f6', checked_in: '#14b8a6', missed: '#ef4444', cancelled: '#9ca3af', pending_approval: '#f59e0b', rejected: '#6b7280' };

  function empty(id, isEmpty) {
    var n = root.querySelector('[data-empty="' + id + '"]'), c = document.getElementById(id);
    if (!n || !c) return isEmpty;
    n.style.display = isEmpty ? 'block' : 'none';
    c.parentNode.style.display = isEmpty ? 'none' : '';
    return isEmpty;
  }
  var kAxis = { y: { beginAtZero: true, ticks: { callback: C.k }, grid: { color: 'rgba(0,0,0,.06)' } }, x: { grid: { display: false } } };

  fetch(root.getAttribute('data-url'), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var s = d.sales, f = d.field, a = d.attendance, n = d.network;

      C.bar('cSalesMonth', s.months, [C.ds('Approved', s.approved, C.G), C.ds('Entered', s.entered, C.G2)], { scales: kAxis });
      if (!empty('cSalesTop', !s.top.data.length)) C.bar('cSalesTop', s.top.labels, [C.ds('Approved sales', s.top.data, C.G)], { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { callback: C.k }, grid: { color: 'rgba(0,0,0,.06)' } }, y: { grid: { display: false } } } });
      if (!empty('cPipe', !s.pipeline.data.length)) C.doughnut('cPipe', s.pipeline.labels, s.pipeline.data, PAL);

      C.bar('cCalls', f.days, [C.ds('Valid calls', f.calls, C.BLUE)], { plugins: { legend: { display: false } } });
      if (!empty('cVisits', !f.visits.data.length)) C.doughnut('cVisits', f.visits.labels, f.visits.data, f.visits.keys.map(function (k) { return VIS[k] || '#9ca3af'; }));

      C.line('cAtt', a.days, [C.ds('Present %', a.pct, C.AMBER, { fill: true, backgroundColor: 'rgba(245,158,11,.12)', spanGaps: false, pointRadius: 3 })], { plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100, ticks: { callback: function (v) { return v + '%'; } }, grid: { color: 'rgba(0,0,0,.06)' } }, x: { grid: { display: false } } } });
      if (!empty('cTeams', !a.teams.labels.length)) C.bar('cTeams', a.teams.labels, [C.ds('Present', a.teams.present, C.G), C.ds('Not in', a.teams.absent, '#f3b4b4')], { scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,.06)' } } } });

      C.bar('cDocs', n.months, [C.ds('Doctors', n.added, '#8b5cf6')], { plugins: { legend: { display: false } } });
      if (!empty('cCities', !n.cities.data.length)) C.bar('cCities', n.cities.labels, [C.ds('Doctors', n.cities.data, '#8b5cf6')], { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,.06)' } }, y: { grid: { display: false } } } });
      if (!empty('cGifts', !n.gifts.data.length)) C.bar('cGifts', n.gifts.labels, [C.ds('Given', n.gifts.data, '#ec4899')], { plugins: { legend: { display: false } } });
    })
    .catch(function () { root.insertAdjacentHTML('afterbegin', '<div class="hb-flash hb-flash-error">Charts could not be loaded.</div>'); });
})();
