/* Leaflet location picker: click the map or drag the pin to set latitude / longitude. */
(function () {
  var el = document.querySelector('[data-map]');
  if (!el || typeof L === 'undefined') return;

  L.Icon.Default.prototype.options.imagePath = el.dataset.icons;
  L.Icon.Default.imagePath = el.dataset.icons;

  var latIn = document.querySelector(el.dataset.lat);
  var lngIn = document.querySelector(el.dataset.lng);
  var DEFAULT = [24.8607, 67.0011]; // Karachi

  var hasPin = latIn.value !== '' && lngIn.value !== '' && !isNaN(parseFloat(latIn.value)) && !isNaN(parseFloat(lngIn.value));
  var start = hasPin ? [parseFloat(latIn.value), parseFloat(lngIn.value)] : DEFAULT;

  var map = L.map(el, { scrollWheelZoom: true }).setView(start, hasPin ? 16 : 12);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);

  var marker = null;

  // Optional radius ring showing the allowed area around the pin; it always moves with the pin.
  // data-radius="#selector" reads an editable field, data-radius-m="150" is a fixed number of metres.
  var radIn = el.dataset.radius ? document.querySelector(el.dataset.radius) : null, ring = null;
  function drawRing(latlng) {
    var r = parseFloat(radIn ? radIn.value : el.dataset.radiusM);
    if (ring) { map.removeLayer(ring); ring = null; }
    if (latlng && r > 0) ring = L.circle(latlng, { radius: r, weight: 2, color: '#21aa5b', fillColor: '#21aa5b', fillOpacity: .12, interactive: false }).addTo(map);
  }
  if (radIn) radIn.addEventListener('input', function () { if (marker) drawRing(marker.getLatLng()); });

  function write(latlng) {
    latIn.value = latlng.lat.toFixed(7);
    lngIn.value = latlng.lng.toFixed(7);
    drawRing(latlng);
  }

  function place(latlng, zoom) {
    if (!marker) {
      marker = L.marker(latlng, { draggable: true }).addTo(map);
      marker.on('dragend', function () { write(marker.getLatLng()); });
    } else {
      marker.setLatLng(latlng);
    }
    marker.off('drag').on('drag', function () { if (ring) ring.setLatLng(marker.getLatLng()); });
    write(latlng);
    if (zoom) map.setView(latlng, zoom);
  }

  if (hasPin) place(L.latLng(start[0], start[1]));

  map.on('click', function (e) { place(e.latlng); });

  function fromInputs() {
    var la = parseFloat(latIn.value), lo = parseFloat(lngIn.value);
    if (!isNaN(la) && !isNaN(lo) && la >= -90 && la <= 90 && lo >= -180 && lo <= 180) {
      place(L.latLng(la, lo), Math.max(map.getZoom(), 15));
    }
  }
  latIn.addEventListener('change', fromInputs);
  lngIn.addEventListener('change', fromInputs);

  function toast(icon, text) {
    if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: icon, title: text, showConfirmButton: false, timer: 2500 });
    else alert(text);
  }

  // Use my location: button under the search box + a crosshair control on the map
  var locating = false;
  var locateBtn = document.getElementById('map_locate_btn');

  function setLocating(on) {
    locating = on;
    locateBtn.disabled = on;
    if (on) { locateBtn.dataset.label = locateBtn.textContent; locateBtn.textContent = 'Locating…'; }
    else if (locateBtn.dataset.label) locateBtn.textContent = locateBtn.dataset.label;
  }

  function locate() {
    if (locating) return;
    if (!navigator.geolocation) return toast('error', 'Location is not supported on this device.');
    setLocating(true);
    function ok(p) {
      setLocating(false);
      var ll = L.latLng(p.coords.latitude, p.coords.longitude);
      place(ll, 17);
      toast('success', 'Location set (±' + Math.round(p.coords.accuracy || 0) + ' m)');
    }
    function fail(err) {
      setLocating(false);
      var msg = err && err.code === 1 ? 'Location permission is blocked. Allow it in the browser address bar, or click the map.'
        : err && err.code === 3 ? 'Location request timed out. Try again or click the map.'
        : 'Could not get your location. Click the map instead.';
      toast('error', msg);
    }
    // Precise GPS first; if it fails (common on desktops) retry with network location.
    navigator.geolocation.getCurrentPosition(ok, function (err) {
      if (err && err.code === 1) return fail(err);
      navigator.geolocation.getCurrentPosition(ok, fail, { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 });
    }, { enableHighAccuracy: true, timeout: 8000 });
  }

  locateBtn.addEventListener('click', locate);

  var LocateControl = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function () {
      var a = L.DomUtil.create('a', 'leaflet-bar leaflet-control hb-locate-ctl');
      a.href = '#'; a.title = 'Use my location'; a.setAttribute('role', 'button');
      a.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/><path d="M12 1v4M12 19v4M1 12h4M19 12h4"/></svg>';
      L.DomEvent.disableClickPropagation(a);
      L.DomEvent.on(a, 'click', function (e) { L.DomEvent.preventDefault(e); locate(); });
      return a;
    }
  });
  new LocateControl().addTo(map);

  // Add form, or an edit with no saved location: drop the pin on the user's current position straight away.
  if (!hasPin && !el.hasAttribute('data-nolocate')) locate();

  // Search a place (OpenStreetMap Nominatim, only when the user presses Search)
  function search() {
    var q = document.getElementById('map_search').value.trim();
    if (!q) return;
    fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.length) return toast('warning', 'Place not found. Try a different search or click the map.');
        place(L.latLng(parseFloat(res[0].lat), parseFloat(res[0].lon)), 17);
      })
      .catch(function () { toast('error', 'Search failed. Click the map instead.'); });
  }
  document.getElementById('map_search_btn').addEventListener('click', search);
  document.getElementById('map_search').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); search(); }
  });

  // Map size can be wrong when the container is laid out late
  setTimeout(function () { map.invalidateSize(); }, 250);
})();
