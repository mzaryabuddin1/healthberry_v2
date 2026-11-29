/* Chart helpers (Chart.js) for the progress dashboards. Brand palette; text colour follows the page. */
(function () {
  if (typeof Chart === 'undefined') return;
  var G = '#21aa5b', G2 = '#a8dcbc', AMBER = '#f59e0b', RED = '#d94c4c', BLUE = '#3b82f6', INK = '#6b7280';
  Chart.defaults.font.family = 'inherit';
  Chart.defaults.color = INK;
  Chart.defaults.plugins.legend.labels.boxWidth = 10;
  Chart.defaults.maintainAspectRatio = false;

  window.HBCharts = {
    G: G, G2: G2, AMBER: AMBER, RED: RED, BLUE: BLUE,
    bar: function (id, labels, datasets, opts) {
      var el = document.getElementById(id); if (!el) return null;
      return new Chart(el, { type: 'bar', data: { labels: labels, datasets: datasets }, options: Object.assign({
        plugins: { legend: { display: datasets.length > 1 } }, scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.06)' }, ticks: { precision: 0 } }, x: { grid: { display: false } } }
      }, opts || {}) });
    },
    line: function (id, labels, datasets, opts) {
      var el = document.getElementById(id); if (!el) return null;
      return new Chart(el, { type: 'line', data: { labels: labels, datasets: datasets }, options: Object.assign({
        interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: datasets.length > 1 } },
        scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.06)' } }, x: { grid: { display: false } } }
      }, opts || {}) });
    },
    doughnut: function (id, labels, data, colors) {
      var el = document.getElementById(id); if (!el) return null;
      return new Chart(el, { type: 'doughnut', data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
        options: { cutout: '62%', plugins: { legend: { position: 'bottom' } } } });
    },
    ds: function (label, data, color, extra) {
      return Object.assign({ label: label, data: data, backgroundColor: color, borderColor: color, borderRadius: 4, tension: .3, fill: false }, extra || {});
    },
    k: function (v) { return v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : v >= 1000 ? (v / 1000).toFixed(v >= 10000 ? 0 : 1) + 'k' : v; }
  };

  var P = window.HB_PROGRESS;
  if (P) {
    var C = HBCharts;
    C.bar('chCalls', P.labels, [C.ds('Valid calls', P.calls, C.G), C.ds('Goal', P.labels.map(function () { return P.goal; }), C.AMBER, { type: 'line', pointRadius: 0, borderDash: [5, 4], borderWidth: 2, backgroundColor: 'transparent' })], { plugins: { legend: { display: false } } });
    C.bar('chSales', P.labels, [C.ds('Approved', P.approved, C.G), C.ds('Entered', P.entered, C.G2)], { scales: { y: { beginAtZero: true, ticks: { callback: C.k }, grid: { color: 'rgba(0,0,0,.06)' } }, x: { grid: { display: false } } } });
  }
})();
