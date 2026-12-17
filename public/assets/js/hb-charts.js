/* ApexCharts helpers for the dashboards. Series: [{name, data, color, type?}] */
(function () {
  if (typeof ApexCharts === 'undefined') return;
  var G = '#21aa5b', G2 = '#a8dcbc', AMBER = '#f59e0b', RED = '#ef4444', BLUE = '#3b82f6', PURPLE = '#8b5cf6', PINK = '#ec4899';
  var PAL = [G, BLUE, AMBER, PURPLE, RED, '#14b8a6', '#6b7280', PINK];

  function k(v) { return v >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : v >= 1e3 ? (v / 1e3).toFixed(v >= 1e4 ? 0 : 1) + 'k' : Math.round(v); }

  function base(type, o) {
    o = o || {};
    return {
      chart: { type: type, height: o.height || 240, toolbar: { show: false }, fontFamily: 'inherit', foreColor: '#6b7280', zoom: { enabled: false }, animations: { speed: 350 }, stacked: !!o.stacked, parentHeightOffset: 0 },
      grid: { borderColor: 'rgba(0,0,0,.07)', strokeDashArray: 4, padding: { left: 4, right: 8 } },
      dataLabels: { enabled: false },
      legend: { show: !!o.legend, position: 'top', horizontalAlign: 'right', markers: { radius: 3 }, fontSize: '12px' },
      tooltip: { theme: 'light' },
      noData: { text: 'No data' }
    };
  }
  function draw(id, cfg) {
    var el = document.getElementById(id); if (!el) return null;
    var c = new ApexCharts(el, cfg); c.render(); return c;
  }

  window.HBCharts = {
    G: G, G2: G2, AMBER: AMBER, RED: RED, BLUE: BLUE, PURPLE: PURPLE, PINK: PINK, PAL: PAL, k: k,

    /** Column / bar chart. opts: horizontal, stacked, legend, yfmt, goal (adds a dashed goal line) */
    bar: function (id, cats, series, opts) {
      opts = opts || {};
      var cfg = base('bar', opts);
      cfg.series = series.map(function (s) { return { name: s.name, data: s.data, type: s.type || 'bar' }; });
      cfg.colors = series.map(function (s) { return s.color; });
      cfg.plotOptions = { bar: { horizontal: !!opts.horizontal, borderRadius: 5, columnWidth: '55%', barHeight: '60%' } };
      cfg.xaxis = { categories: cats, axisBorder: { show: false }, axisTicks: { show: false }, labels: opts.horizontal ? { formatter: opts.yfmt || undefined } : { rotate: 0, hideOverlappingLabels: true } };
      var mx = Math.max.apply(null, [0].concat.apply([], series.map(function (x) { return x.data.map(Number); })));
      cfg.yaxis = opts.horizontal ? { labels: { maxWidth: opts.labelWidth || 110 } } : { labels: { formatter: opts.yfmt || function (v) { return Math.round(v); } }, min: 0, max: mx === 0 ? 4 : undefined, tickAmount: mx > 0 && mx < 5 ? Math.ceil(mx) : (mx === 0 ? 4 : undefined), forceNiceScale: true };
      if (opts.goal != null) {
        cfg.chart.type = 'line';
        cfg.series.push({ name: 'Goal', type: 'line', data: cats.map(function () { return opts.goal; }) });
        cfg.colors.push(AMBER);
        cfg.stroke = { width: series.map(function () { return 0; }).concat([2]), dashArray: series.map(function () { return 0; }).concat([5]) };
        cfg.markers = { size: 0 };
      }
      return draw(id, cfg);
    },

    area: function (id, cats, series, opts) {
      opts = opts || {};
      var cfg = base('area', opts);
      cfg.series = series.map(function (s) { return { name: s.name, data: s.data }; });
      cfg.colors = series.map(function (s) { return s.color; });
      cfg.stroke = { curve: 'smooth', width: 3 };
      cfg.fill = { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .02, stops: [0, 95] } };
      cfg.markers = { size: 3 };
      cfg.xaxis = { categories: cats, axisBorder: { show: false }, axisTicks: { show: false }, labels: { rotate: 0, hideOverlappingLabels: true } };
      cfg.yaxis = { min: 0, max: opts.max, labels: { formatter: opts.yfmt || function (v) { return Math.round(v); } } };
      return draw(id, cfg);
    },

    donut: function (id, labels, data, colors) {
      var cfg = base('donut', { legend: true });
      cfg.series = data; cfg.labels = labels; cfg.colors = colors || PAL;
      cfg.legend.position = 'bottom'; cfg.legend.horizontalAlign = 'center';
      cfg.stroke = { width: 2, colors: ['#fff'] };
      cfg.plotOptions = { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total', color: '#6b7280', fontSize: '12px' }, value: { fontSize: '22px', fontWeight: 700, color: '#1f2937' } } } } };
      return draw(id, cfg);
    }
  };

  /* Progress dashboard of one user (window.HB_PROGRESS is set by the partial) */
  var P = window.HB_PROGRESS;
  if (P) {
    var C = window.HBCharts;
    C.bar('chCalls', P.labels, [{ name: 'Valid calls', data: P.calls, color: C.G }], { goal: P.goal });
    C.bar('chSales', P.labels, [{ name: 'Approved', data: P.approved, color: C.G }, { name: 'Entered', data: P.entered, color: C.G2 }], { legend: true, yfmt: C.k });
  }
})();
