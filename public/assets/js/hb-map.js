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

  function write(latlng) {
    latIn.value = latlng.lat.toFixed(7);
    lngIn.value = latlng.lng.toFixed(7);
  }

  function place(latlng, zoom) {
    if (!marker) {
      marker = L.marker(latlng, { draggable: true }).addTo(map);
      marker.on('dragend', function () { write(marker.getLatLng()); });
    } else {
      marker.setLatLng(latlng);
    }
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

  // Use my location
  document.getElementById('map_locate_btn').addEventListener('click', function () {
    if (!navigator.geolocation) return toast('error', 'Location is not supported on this device.');
    navigator.geolocation.getCurrentPosition(function (p) {
      place(L.latLng(p.coords.latitude, p.coords.longitude), 17);
    }, function () { toast('error', 'Could not get your location. Allow location access or click the map.'); },
    { enableHighAccuracy: true, timeout: 15000 });
  });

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
