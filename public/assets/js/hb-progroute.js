/* User progress page: the route a person took on a chosen day (attendance point + every call, joined by a line). */
(function () {
  var box = document.getElementById('progRoute');
  if (!box || typeof L === 'undefined') return;
  var date = document.getElementById('prDate'), status = document.getElementById('prStatus'), list = document.getElementById('prList');
  var url = box.getAttribute('data-url'), seq = 0;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }

  var map = L.map('prMap').setView([30.3753, 69.3451], 5);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);
  var layer = L.layerGroup().addTo(map);

  function draw(d) {
    var n = 0, line = [];
    d.points.forEach(function (p) {
      var label = p.type === 'attendance' ? 'A' : ++n;
      var kind = p.type === 'attendance' ? '' : (p.type === 'doctor' ? 'Doctor' : 'Chemist') + ': ';
      var pin = '<span class="hb-pin ' + esc(p.type) + '">' + label + '</span>';
      var m = L.marker([p.lat, p.lng], { icon: L.divIcon({ className: '', html: pin, iconSize: [24, 24] }) })
        .bindPopup('<b>' + esc(kind + p.name) + '</b><br>' + esc(p.time)).addTo(layer);
      line.push([p.lat, p.lng]);
      var li = document.createElement('li');
      li.innerHTML = pin + '<span><b>' + esc(p.time) + '</b> ' + esc(kind + p.name) + '</span>';
      li.addEventListener('click', function () { map.setView([p.lat, p.lng], 16); m.openPopup(); });
      list.appendChild(li);
    });
    if (line.length > 1) {
      var pl = L.polyline(line, { color: '#21aa5b', weight: 4, opacity: .8 }).addTo(layer);
      if (L.polylineDecorator) { /* optional arrows */ }
      pl.bringToBack();
    }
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
      .then(function (d) { if (mine === seq) draw(d); })
      .catch(function () { if (mine === seq) status.textContent = 'Could not load the route. Try again.'; });
  }

  date.addEventListener('change', load);
  // The calendar above calls this when a day is clicked.
  window.HBRoute = {
    show: function (d) {
      if (!d || d > date.max) return;
      date.value = d; load();
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };
  setTimeout(function () { map.invalidateSize(); }, 200);
  load();
})();
