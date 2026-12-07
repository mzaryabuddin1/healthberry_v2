/* Dashboard map: the latest doctor calls as blinking circles, refreshed every minute. */
(function () {
  var el = document.getElementById('liveMap');
  if (!el || typeof L === 'undefined') return;
  var status = document.getElementById('liveStatus');

  var map = L.map(el, { scrollWheelZoom: false }).setView([30.3753, 69.3451], 5); // Pakistan
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);
  var layer = L.layerGroup().addTo(map);
  var icon = L.divIcon({ className: 'hb-blip', html: '<span></span>', iconSize: [18, 18] });
  var fitted = false, open = null;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }

  function load() {
    fetch(el.dataset.url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (d) {
        var reopen = open, bounds = [];
        layer.clearLayers();
        d.calls.slice().reverse().forEach(function (c) { // newest drawn last, so it sits on top
          var key = c.lat + ',' + c.lng + ',' + c.at;
          var m = L.marker([c.lat, c.lng], { icon: icon, title: c.doctor })
            .bindPopup('<b>' + esc(c.doctor) + '</b>' + (c.clinic ? '<br>' + esc(c.clinic) : '') + '<br>' + esc(c.rep) + ' · ' + esc(c.at))
            .addTo(layer);
          m.on('popupopen', function () { open = key; });
          m.on('popupclose', function () { if (open === key) open = null; });
          if (key === reopen) m.openPopup();
          bounds.push([c.lat, c.lng]);
        });
        // Fit once; later refreshes leave the zoom the viewer chose.
        if (!fitted && bounds.length) { map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 }); fitted = true; }
        status.textContent = (d.calls.length ? d.calls.length + ' calls shown' : 'No doctor calls with a location yet') + ' · updated ' + d.updated;
      })
      .catch(function () { status.textContent = 'Could not refresh the map. Trying again in a minute.'; });
  }

  load();
  setInterval(load, 60000);
  setTimeout(function () { map.invalidateSize(); }, 250);
})();
