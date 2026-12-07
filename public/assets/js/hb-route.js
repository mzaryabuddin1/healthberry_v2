/* Users page: popup with the route a person took on a chosen day. */
(function () {
  var dlg = document.getElementById('routeDlg');
  if (!dlg || typeof L === 'undefined') return;
  var date = document.getElementById('routeDate'), status = document.getElementById('routeStatus'), list = document.getElementById('routeList');
  var map = null, layer = null, url = '', seq = 0;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }

  function setup() {
    if (map) return;
    map = L.map('routeMap').setView([30.3753, 69.3451], 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    layer = L.layerGroup().addTo(map);
  }

  function draw(d) {
    var n = 0, line = [];
    d.points.forEach(function (p) {
      var label = p.type === 'attendance' ? 'A' : ++n;
      var kind = p.type === 'attendance' ? '' : (p.type === 'doctor' ? 'Doctor' : 'Chemist') + ': ';
      var pin = '<span class="hb-pin ' + esc(p.type) + '">' + label + '</span>';
      var m = L.marker([p.lat, p.lng], { icon: L.divIcon({ className: '', html: pin, iconSize: [24, 24] }) })
        .bindPopup('<b>' + esc(kind + p.name) + '</b><br>' + esc(p.time))
        .addTo(layer);
      line.push([p.lat, p.lng]);
      var li = document.createElement('li');
      li.innerHTML = pin + '<span><b>' + esc(p.time) + '</b> ' + esc(kind + p.name) + '</span>';
      li.addEventListener('click', function () { map.setView([p.lat, p.lng], 16); m.openPopup(); });
      list.appendChild(li);
    });
    if (line.length > 1) L.polyline(line, { color: '#21aa5b', weight: 4, opacity: .75, dashArray: '8 8' }).addTo(layer);
    if (line.length) map.fitBounds(line, { padding: [40, 40], maxZoom: 15 });

    var text = line.length
      ? line.length + (line.length === 1 ? ' stop' : ' stops') + (line.length > 1 ? ' · ' + (d.km ? 'about ' + d.km : 'under 0.1') + ' km in a straight line' : '')
      : 'No attendance or calls with a location on this date.';
    if (d.no_location) text += ' · ' + d.no_location + ' call(s) had no location';
    status.textContent = text;
  }

  function load() {
    if (!date.value) return;
    var mine = ++seq;
    layer.clearLayers(); list.innerHTML = ''; status.textContent = 'Loading…';
    fetch(url + '?date=' + encodeURIComponent(date.value), { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (d) { if (mine === seq) draw(d); }) // a slower reply for an older date is ignored
      .catch(function () { if (mine === seq) status.textContent = 'Could not load the route. Try again.'; });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-route]');
    if (!b) return;
    url = b.getAttribute('data-route');
    document.getElementById('routeTitle').textContent = 'Visit route · ' + b.getAttribute('data-name');
    date.value = dlg.dataset.today;
    dlg.showModal();
    setup();
    map.invalidateSize();
    load();
  });
  date.addEventListener('change', load);
  dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) { var r = dlg.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dlg.close(); } });
})();
