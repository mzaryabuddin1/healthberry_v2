/* Healthberry Track - offline-first field app.
 *  - plan:   visits, doctors, chemists, products, team point and settings are pulled from the server and kept in IndexedDB
 *  - outbox: attendance, visit punches and sales captured on the device are queued (with their photos) and pushed when online
 *  Every queued item has a uid, so a retry can never create a duplicate on the server. */
(function () {
  'use strict';

  var BASE = (document.querySelector('meta[name=hb-base]') || {}).content || '/';
  var UID = parseInt(document.body.getAttribute('data-uid') || '0', 10);
  var PAGE = document.body.getAttribute('data-hbf') || '';
  if (!UID) return;

  // ---------- tiny IndexedDB wrapper ----------
  function idb() {
    return new Promise(function (res, rej) {
      if (!window.indexedDB) return rej(new Error('no-idb'));
      var r = indexedDB.open('hb-field', 1);
      r.onupgradeneeded = function () {
        var d = r.result;
        if (!d.objectStoreNames.contains('kv')) d.createObjectStore('kv');
        if (!d.objectStoreNames.contains('outbox')) d.createObjectStore('outbox', { keyPath: 'uid' });
      };
      r.onsuccess = function () { res(r.result); };
      r.onerror = function () { rej(r.error); };
    });
  }
  function tx(store, mode, fn) {
    return idb().then(function (db) {
      return new Promise(function (res, rej) {
        var t = db.transaction(store, mode), req = fn(t.objectStore(store));
        t.oncomplete = function () { res(req && 'result' in req ? req.result : undefined); };
        t.onerror = t.onabort = function () { rej(t.error); };
      });
    });
  }
  function kvGet(k) { return tx('kv', 'readonly', function (s) { return s.get(k); }).catch(function () { return undefined; }); }
  function kvSet(k, v) { return tx('kv', 'readwrite', function (s) { return s.put(v, k); }).catch(function () {}); }
  function outAll() { return tx('outbox', 'readonly', function (s) { return s.getAll(); }).then(function (l) { return (l || []).filter(function (i) { return i.user === UID; }); }).catch(function () { return []; }); }
  function outPut(it) { return tx('outbox', 'readwrite', function (s) { return s.put(it); }); }
  function outDel(uid) { return tx('outbox', 'readwrite', function (s) { return s.delete(uid); }); }

  // ---------- helpers ----------
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function $(sel, root) { return (root || document).querySelector(sel); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function hhmm(ms) { var d = new Date(ms); return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function ymd(ms) { var d = new Date(ms); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function uuid() {
    var a = new Uint8Array(12); (window.crypto || window.msCrypto).getRandomValues(a);
    return Array.prototype.map.call(a, function (b) { return pad(b.toString(16)).slice(-2); }).join('') + Date.now().toString(36);
  }
  function dist(la1, lo1, la2, lo2) {
    var r = 6371000, p = Math.PI / 180, a1 = la1 * p, a2 = la2 * p, dl = (la2 - la1) * p, dg = (lo2 - lo1) * p;
    var h = Math.sin(dl / 2) * Math.sin(dl / 2) + Math.cos(a1) * Math.cos(a2) * Math.sin(dg / 2) * Math.sin(dg / 2);
    return 2 * r * Math.asin(Math.min(1, Math.sqrt(h)));
  }
  function fmtDist(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km' : Math.round(m) + ' m'; }
  function toast(icon, title) { if (window.HB) HB.toast(icon, title); }
  function alertBox(icon, title, text) { return window.Swal ? Swal.fire({ icon: icon, title: title, text: text, confirmButtonColor: '#21aa5b' }) : (alert(title + '\n' + text), Promise.resolve()); }
  function money(n) { return 'PKR ' + Math.round(n).toLocaleString(); }

  // ---------- plan (cached on the device) ----------
  var plan = null;
  function loadPlan() { return kvGet('plan:' + UID).then(function (p) { if (p) plan = p; return plan; }); }
  function refreshPlan() {
    if (!navigator.onLine) return Promise.resolve(plan);
    return fetch(BASE + 'field/sync/plan', { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if ((r.headers.get('content-type') || '').indexOf('json') < 0) throw new Error('auth'); return r.json(); })
      .then(function (p) { p.fetched = Date.now(); plan = p; return kvSet('plan:' + UID, p).then(function () { return p; }); })
      .catch(function () { return plan; });
  }

  // ---------- outbox + sync ----------
  var syncing = false;
  function pushLog(entry) {
    return kvGet('log:' + UID).then(function (l) { l = l || []; l.unshift(entry); return kvSet('log:' + UID, l.slice(0, 15)); });
  }
  function post(it) {
    var fd = new FormData();
    fd.append('uid', it.uid); fd.append('type', it.type); fd.append('captured_ms', it.captured_ms);
    if (it.lat != null) { fd.append('lat', it.lat); fd.append('lng', it.lng); }
    Object.keys(it.fields || {}).forEach(function (k) {
      var v = it.fields[k];
      if (Array.isArray(v)) v.forEach(function (x) { fd.append(k + '[]', x); }); else fd.append(k, v);
    });
    if (it.photo) fd.append('photo', it.photo, 'photo.jpg');
    Object.keys(it.files || {}).forEach(function (k) { fd.append(k, it.files[k], k + '.jpg'); });
    return fetch(BASE + 'field/sync/push', {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-HB-Sync': '1', 'Accept': 'application/json' }
    }).then(function (r) {
      if ((r.headers.get('content-type') || '').indexOf('json') < 0) throw { auth: true };
      return r.json();
    });
  }
  function sync() {
    if (syncing || !navigator.onLine) return Promise.resolve([]);
    syncing = true;
    var results = [];
    return outAll().then(function (items) {
      items = items.filter(function (i) { return !i.failed; }).sort(function (a, b) { return a.captured_ms - b.captured_ms; });
      var chain = Promise.resolve();
      items.forEach(function (it) {
        chain = chain.then(function () {
          return post(it).then(function (r) {
            results.push({ item: it, res: r });
            if (r.ok) return outDel(it.uid).then(function () { return pushLog({ at: Date.now(), type: it.type, label: it.label, status: r.status, message: r.message }); });
            it.failed = true; it.error = r.message; return outPut(it);
          });
        });
      });
      return chain;
    }).then(function () { return results.length ? refreshPlan() : null; })
      .catch(function (e) { if (e && e.auth) results.auth = true; })
      .then(function () { syncing = false; badge(); document.dispatchEvent(new CustomEvent('hbf:synced', { detail: results })); return results; });
  }
  function announce(results) {
    (results || []).forEach(function (x) {
      var r = x.res;
      if (r.ok && r.status === 'duplicate') alertBox('warning', 'Duplicate', r.message);
      else if (r.ok) toast('success', r.message);
      else alertBox('error', 'Not accepted', r.message);
    });
    if (results && results.auth) toast('info', 'Session expired. Sign in again - your saved items are kept.');
  }
  /** A new attempt replaces earlier rejected ones for the same thing (attendance, or the same visit). Rejected sales are kept. */
  function dropRejected(it) {
    return outAll().then(function (l) {
      var old = l.filter(function (i) {
        return i.failed && i.type === it.type && (it.type === 'attendance' || (it.type === 'punch' && i.fields.visit_id === it.fields.visit_id));
      });
      return Promise.all(old.map(function (i) { return outDel(i.uid); }));
    });
  }
  function enqueue(it) {
    it.uid = uuid(); it.user = UID; it.captured_ms = it.captured_ms || Date.now();
    return dropRejected(it).then(function () { return outPut(it); }).then(function () { badge(); document.dispatchEvent(new CustomEvent('hbf:synced', { detail: [] })); return sync(); }).then(function (res) {
      var mine = (res || []).filter(function (x) { return x.item.uid === it.uid; });
      if (!mine.length) toast('success', navigator.onLine ? 'Saved. Syncing...' : 'Saved on this device. It will upload when you are online.');
      announce(res);
      return mine[0] || null;
    });
  }

  function badge() {
    var el = document.getElementById('hbfSync'); if (!el) return;
    outAll().then(function (l) {
      var pend = l.filter(function (i) { return !i.failed; }).length, bad = l.length - pend;
      if (!pend && !bad && navigator.onLine) { el.style.display = 'none'; return; }
      el.style.display = '';
      el.className = 'hbf-syncbadge' + (bad ? ' bad' : '') + (!navigator.onLine ? ' off' : '');
      el.textContent = !navigator.onLine ? (pend ? pend + ' waiting' : 'Offline') : bad ? bad + ' need attention' : pend + ' syncing';
    });
  }

  // ---------- camera ----------
  function shrink(src) {
    return new Promise(function (res, rej) {
      var img = new Image(), url = URL.createObjectURL(src);
      img.onload = function () {
        var max = 1280, s = Math.min(1, max / Math.max(img.width, img.height)), w = Math.round(img.width * s), h = Math.round(img.height * s);
        var c = document.createElement('canvas'); c.width = w; c.height = h;
        var x = c.getContext('2d'); x.drawImage(img, 0, 0, w, h);
        var d = new Date(), stamp = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        var fs = Math.max(14, Math.round(w / 38)); x.font = '600 ' + fs + 'px sans-serif';
        var tw = x.measureText(stamp).width;
        x.fillStyle = 'rgba(0,0,0,.55)'; x.fillRect(0, h - fs * 1.9, tw + fs * 1.4, fs * 1.9);
        x.fillStyle = '#fff'; x.fillText(stamp, fs * .7, h - fs * .6);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { b ? res(b) : rej(new Error('encode')); }, 'image/jpeg', 0.72);
      };
      img.onerror = function () { URL.revokeObjectURL(url); rej(new Error('bad-image')); };
      img.src = url;
    });
  }
  function fileFallback(facing) {
    return new Promise(function (res, rej) {
      var inp = document.createElement('input'); inp.type = 'file'; inp.accept = 'image/*'; inp.setAttribute('capture', facing);
      inp.style.display = 'none'; document.body.appendChild(inp);
      inp.onchange = function () { var f = inp.files[0]; inp.remove(); if (!f) return rej({ cancel: true }); shrink(f).then(res, rej); };
      inp.click();
    });
  }
  /** Opens the camera, returns a JPEG Blob (with a time stamp burned in). facing: 'user' (selfie) | 'environment' */
  function capture(facing, title) {
    facing = facing || 'environment';
    if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext)) return fileFallback(facing);
    return new Promise(function (res, rej) {
      var stream = null, ov = document.createElement('div');
      ov.className = 'hbf-cam';
      ov.innerHTML = '<div class="hbf-cam-top"><b>' + esc(title || 'Take a photo') + '</b></div><video playsinline muted autoplay></video>' +
        '<div class="hbf-cam-bar"><button type="button" class="hbf-btn alt sm" data-x>Cancel</button><button type="button" class="hbf-shutter" data-s aria-label="Capture"></button><button type="button" class="hbf-btn alt sm" data-f>Flip</button></div>';
      document.body.appendChild(ov);
      var video = $('video', ov);
      function stop() { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); ov.remove(); }
      function start() {
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        return navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facing }, width: { ideal: 1280 } }, audio: false }).then(function (s) { stream = s; video.srcObject = s; return video.play(); });
      }
      start().catch(function () { stop(); fileFallback(facing).then(res, rej); });
      $('[data-x]', ov).onclick = function () { stop(); rej({ cancel: true }); };
      $('[data-f]', ov).onclick = function () { facing = facing === 'user' ? 'environment' : 'user'; start().catch(function () {}); };
      $('[data-s]', ov).onclick = function () {
        if (!video.videoWidth) return;
        var c = document.createElement('canvas'); c.width = video.videoWidth; c.height = video.videoHeight;
        c.getContext('2d').drawImage(video, 0, 0);
        c.toBlob(function (b) { stop(); if (!b) return rej(new Error('capture')); shrink(b).then(res, rej); }, 'image/jpeg', 0.92);
      };
    });
  }

  // ---------- location ----------
  function position() {
    return new Promise(function (res, rej) {
      if (!navigator.geolocation) return rej({ msg: 'Location is not supported on this device.' });
      navigator.geolocation.getCurrentPosition(function (p) { res({ lat: p.coords.latitude, lng: p.coords.longitude, acc: p.coords.accuracy }); }, function (e) {
        rej({ msg: e && e.code === 1 ? 'Location permission is blocked. Allow location for this app in your browser/phone settings.' : 'Could not get your location. Move to an open area and try again.' });
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 10000 });
    });
  }
  function working(text) { if (window.Swal) Swal.fire({ title: text, allowOutsideClick: false, showConfirmButton: false, didOpen: function () { Swal.showLoading(); } }); }
  function done() { if (window.Swal && Swal.isVisible()) Swal.close(); }

  // ---------- attendance state ----------
  /** Today's attendance still waiting to upload. A rejected one does not count. */
  function queuedAttendance(items) {
    return (items || []).filter(function (i) { return i.type === 'attendance' && !i.failed && ymd(i.captured_ms) === ymd(Date.now()); })[0];
  }
  function attendanceDone(items) {
    if (plan && plan.attendance && plan.attendance.marked && plan.today === ymd(Date.now())) return true;
    return !!queuedAttendance(items);
  }
  /** Attendance needs a team with a point on the map to check the location against. */
  function hasPoint() { return !!(plan && plan.team && plan.team.lat != null && plan.team.lng != null); }
  var NO_POINT = 'Your attendance point is not set. Ask the admin to add you to a team with an attendance point.';

  // =====================================================  PAGE: attendance
  function pageAttendance(root) {
    function draw(items) {
      if (!plan) { root.innerHTML = '<div class="hbf-card hbf-muted" style="text-align:center">Connect to the internet once so your team location can be loaded.</div>'; return; }
      var t = plan.team, marked = attendanceDone(items), local = queuedAttendance(items);
      var rejected = items.filter(function (i) { return i.type === 'attendance' && i.failed; });
      var h = '';
      if (plan.holiday) h += '<div class="hbf-note wait" style="margin-bottom:10px">Today is a holiday: ' + esc(plan.holiday) + '</div>';
      h += '<div class="hbf-card" style="text-align:center">';
      if (marked) {
        var at = plan.attendance.marked_at ? new Date(plan.attendance.marked_at.replace(' ', 'T')).getTime() : null;
        h += '<div class="hbf-bigok">&#10003;</div><h3>Attendance marked</h3><div class="hbf-muted">' + esc(new Date().toDateString()) + (at ? ' · ' + hhmm(at) : local ? ' · ' + hhmm(local.captured_ms) : '') + '</div>';
        if (local) h += '<div class="hbf-note wait">' + (navigator.onLine ? 'Uploading. Waiting for the server to confirm.' : 'Saved on this device. It will upload automatically when you are online.') + '</div>';
      } else if (!hasPoint()) {
        h += '<h3>Attendance not available</h3><div class="hbf-note bad">' + NO_POINT + '</div>';
      } else {
        h += '<h3>Mark today\'s attendance</h3>';
        h += '<div class="hbf-muted" style="margin:6px 0">Go to <b>' + esc(t.label || t.name) + '</b> (' + esc(t.name) + ') and mark attendance within <b>' + t.radius_m + ' m</b>.</div>' +
          '<div id="attDist" class="hbf-distpill">Checking your distance...</div>';
        h += '<button class="hbf-btn" id="attGo" style="margin-top:10px">' + 'Mark today\'s attendance' + '</button><div class="hbf-muted" style="margin-top:8px">A selfie will be taken and saved with the time and your location.</div>';
      }
      rejected.forEach(function (f) {
        h += '<div class="hbf-note bad">Attempt on ' + esc(new Date(f.captured_ms).toDateString()) + ' at ' + hhmm(f.captured_ms) + ' was not accepted: ' + esc(f.error) + ' <button class="hbf-link" data-dismiss="' + f.uid + '">Dismiss</button></div>';
      });
      h += '</div>';
      root.innerHTML = h;
      var go = $('#attGo', root); if (go) go.onclick = mark;
      if (!marked && hasPoint()) { watchDist(); showDist(); }
    }
    var watching = false, here = null;
    // Always measured against the latest plan, so a moved team point or new radius shows straight away.
    function showDist() {
      var el = $('#attDist'), t = plan && plan.team; if (!el || !here || !t || t.lat == null) return;
      var d = dist(here.lat, here.lng, t.lat, t.lng), ok = d <= t.radius_m;
      el.className = 'hbf-distpill ' + (ok ? 'ok' : 'far');
      el.textContent = ok ? 'You are inside the area (' + fmtDist(d) + ' from the point)' : fmtDist(d) + ' away - get within ' + t.radius_m + ' m';
    }
    function watchDist() {
      if (watching || !navigator.geolocation) return; watching = true;
      navigator.geolocation.watchPosition(function (p) { here = { lat: p.coords.latitude, lng: p.coords.longitude }; showDist(); },
        function () { var el = $('#attDist'); if (el) el.textContent = 'Location unavailable. Allow location access.'; }, { enableHighAccuracy: true, maximumAge: 5000 });
    }
    root.addEventListener('click', function (e) {
      var x = e.target.closest('[data-dismiss]'); if (x) outDel(x.getAttribute('data-dismiss')).then(function () { badge(); refresh(); });
    });
    function mark() {
      working('Getting your location...');
      // Check against the server's current team point, not only the copy saved on the device (waits at most 5 s).
      var latest = Promise.race([refreshPlan(), new Promise(function (r) { setTimeout(r, 5000); })]);
      Promise.all([position(), latest]).then(function (got) {
        var pos = got[0], t = plan && plan.team;
        done();
        if (!hasPoint()) { refresh(); throw { msg: NO_POINT }; }
        var d = dist(pos.lat, pos.lng, t.lat, t.lng);
        if (d > t.radius_m) throw { msg: 'You are ' + fmtDist(d) + ' from the team point. Move within ' + t.radius_m + ' m to mark attendance.' };
        return capture('user', 'Take a selfie for attendance').then(function (blob) { return { pos: pos, blob: blob }; });
      }).then(function (d) {
        return enqueue({ type: 'attendance', label: 'Attendance', lat: d.pos.lat, lng: d.pos.lng, photo: d.blob, fields: {} });
      }).catch(function (e) { done(); if (e && e.cancel) return; alertBox('error', 'Could not mark attendance', (e && e.msg) || 'Please try again.'); });
    }
    function refresh() { outAll().then(draw); }
    loadPlan().then(function (p) { refresh(); return refreshPlan(); }).then(refresh);
    document.addEventListener('hbf:synced', refresh);
  }

  // =====================================================  PAGE: visits
  function pageVisits(root) {
    var tab = location.hash === '#upcoming' ? 'upcoming' : 'today';
    var pos = null;

    function recentFor(v, items) {
      var gap = (plan.settings.gap_min || 10) * 60000, now = Date.now(), last = 0;
      (plan.recent || []).forEach(function (r) { if (r.type === v.type && r.id === v.party_id) last = Math.max(last, r.at); });
      items.forEach(function (i) { if (i.type === 'punch' && !i.failed && i.fields && +i.fields.party_id === v.party_id && i.fields.ptype === v.type) last = Math.max(last, i.captured_ms); });
      return last && now - last < gap ? last : 0;
    }
    function badgeFor(v, q) {
      if (q) return '<span class="hb-badge hb-badge-warning">Saved on device</span>';
      var tone = v.status === 'completed' || v.status === 'checked_in' ? 'success' : 'ink', lab = { planned: 'Planned', completed: 'Visited', checked_in: 'Checked in' }[v.status] || v.status;
      return '<span class="hb-badge hb-badge-' + tone + '">' + esc(lab) + '</span>';
    }
    function ownActions() {
      return '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">' +
        '<a class="hbf-btn" href="' + BASE + 'field/plan">Plan my visits</a>' +
        '<a class="hbf-btn alt" href="' + BASE + 'field/doctors">Call a doctor</a></div>';
    }
    function draw(items) {
      if (!plan) { root.innerHTML = ownActions() + '<div class="hbf-card hbf-muted" style="text-align:center">Connect to the internet once to download your visit plan.</div>'; return; }
      var today = ymd(Date.now()), att = attendanceDone(items), s = plan.settings;
      var h = ownActions() + '<div class="hbf-seg"><a data-tab="today" class="' + (tab === 'today' ? 'on' : '') + '">Today</a><a data-tab="upcoming" class="' + (tab === 'upcoming' ? 'on' : '') + '">Upcoming</a></div>';
      h += '<div class="hbf-muted" style="margin:0 2px 8px">Plan saved on this device' + (plan.fetched ? ' · updated ' + hhmm(plan.fetched) : '') + (navigator.onLine ? '' : ' · <b>offline</b>') + '</div>';
      if (tab === 'today') {
        if (plan.holiday) h += '<div class="hbf-note wait" style="margin-bottom:10px">Holiday today: ' + esc(plan.holiday) + '</div>';
        if (s.require_attendance && !att) h += '<a class="hbf-note bad" style="display:block;margin-bottom:10px;text-decoration:none" href="' + BASE + 'field/attendance"><b>Mark attendance first.</b> Visits can be marked after today\'s attendance. Tap to mark.</a>';
      }
      var list = plan.visits.filter(function (v) { return tab === 'today' ? v.date === today : v.date > today; });
      var last = null;
      list.forEach(function (v) {
        if (tab === 'upcoming' && last !== v.date) { last = v.date; h += '<div class="hbf-muted" style="margin:10px 2px 6px;font-weight:700">' + esc(new Date(v.date + 'T00:00').toDateString()) + '</div>'; }
        var q = items.filter(function (i) { return i.type === 'punch' && i.fields && +i.fields.visit_id === v.id && !i.failed; })[0];
        var f = items.filter(function (i) { return i.type === 'punch' && i.fields && +i.fields.visit_id === v.id && i.failed; })[0];
        var can = tab === 'today' && v.status === 'planned' && !q;
        h += '<div class="hbf-card hbf-visit" id="v' + v.id + '"><div class="hbf-row"><h3>' + esc(v.name) + '</h3>' + badgeFor(v, q) + '</div>' +
          '<div class="hbf-muted">' + esc([v.sub || (v.type === 'chemist' ? 'Chemist' : 'Doctor'), v.area, v.from ? v.from + '-' + (v.to || '') : ''].filter(Boolean).join(' · ')) + '</div>' +
          (can && v.lat != null ? '<div class="hbf-distpill" data-d="' + v.id + '">Distance: waiting for GPS...</div>' : '') +
          (v.status === 'completed' && v.done_at ? '<div class="hbf-muted">Visited ' + esc(v.done_at.slice(11, 16)) + (v.result ? ' · ' + esc(v.result) : '') + (v.with_manager ? ' · with manager' : '') + '</div>' : '') +
          (q && q.fields.with_manager === '1' ? '<div class="hbf-muted">With manager</div>' : '') +
          (f ? '<div class="hbf-note bad">Not accepted: ' + esc(f.error) + ' <button class="hbf-link" data-dismiss="' + f.uid + '">Dismiss</button></div>' : '') +
          '<div class="hbf-actions">' +
          (can ? '<button class="hbf-btn sm" data-punch="' + v.id + '">Mark visited</button>' : '') +
          (v.lat != null ? '<a class="hbf-btn alt sm" target="_blank" rel="noopener" href="https://maps.google.com/?q=' + v.lat + ',' + v.lng + '">Map</a>' : '') +
          (v.status === 'completed' ? '<a class="hbf-btn alt sm" href="' + BASE + 'field/sales/new?' + v.type + '=' + v.party_id + '">Add sale</a>' : '') +
          '</div></div>';
      });
      if (!list.length) h += '<div class="hbf-card hbf-muted" style="text-align:center">' + (tab === 'today' ? 'No visits planned for today.' : 'No upcoming visits in the next 7 days.') + '</div>';
      root.innerHTML = h;
      updateDist();
    }
    function updateDist() {
      if (!pos) return;
      (plan.visits || []).forEach(function (v) {
        var el = $('[data-d="' + v.id + '"]'); if (!el || v.lat == null) return;
        var d = dist(pos.lat, pos.lng, v.lat, v.lng), ok = d <= plan.settings.radius_m;
        el.className = 'hbf-distpill ' + (ok ? 'ok' : 'far');
        el.textContent = ok ? 'In range (' + fmtDist(d) + ')' : fmtDist(d) + ' away - get within ' + plan.settings.radius_m + ' m';
      });
    }
    var watching = false;
    function watch() {
      if (watching || !navigator.geolocation) return; watching = true;
      navigator.geolocation.watchPosition(function (p) { pos = { lat: p.coords.latitude, lng: p.coords.longitude }; updateDist(); }, function () {}, { enableHighAccuracy: true, maximumAge: 5000 });
    }

    function askResult(name) {
      // Only a Field User can be joined by a manager; the switch always starts off (without manager).
      var mgr = plan.user && plan.user.role === 'field_user'
        ? '<label class="hbf-switch"><span id="swMgrText">Without manager</span><input type="checkbox" id="swMgr" role="switch"><i></i></label>' : '';
      return Swal.fire({
        title: name, confirmButtonText: 'Take photo', confirmButtonColor: '#21aa5b', showCancelButton: true,
        didOpen: function () {
          var c = $('#swMgr'); if (c) c.onchange = function () { $('#swMgrText').textContent = c.checked ? 'With manager' : 'Without manager'; };
        },
        html: '<div style="text-align:left">' + mgr + '<label style="font-weight:700;font-size:13px">Result (optional)</label><select id="swRes" class="swal2-select" style="margin:4px 0 10px;width:100%">' +
          '<option value="">Select result</option><option>Met doctor - interested</option><option>Met doctor - follow-up needed</option><option>Order booked</option><option>Doctor not available</option><option>Other</option></select>' +
          '<label style="font-weight:700;font-size:13px">Notes (optional)</label><textarea id="swNotes" class="swal2-textarea" style="margin:4px 0 0;width:100%" rows="2"></textarea></div>',
        preConfirm: function () {
          return { result: $('#swRes').value, notes: $('#swNotes').value.trim(), with_manager: $('#swMgr') && $('#swMgr').checked ? '1' : '0' };
        }
      }).then(function (r) { if (!r.isConfirmed) throw { cancel: true }; return r.value; });
    }

    function punch(id) {
      var v = plan.visits.filter(function (x) { return x.id === id; })[0]; if (!v) return;
      outAll().then(function (items) {
        if (plan.settings.require_attendance && !attendanceDone(items)) { alertBox('info', 'Mark attendance first', 'Mark today\'s attendance, then mark your visits.'); return; }
        var last = recentFor(v, items);
        if (last) { var gap = (plan.settings.gap_min || 10) * 60000; return alertBox('warning', 'Duplicate call', 'You already marked ' + v.name + ' at ' + hhmm(last) + '. A repeat within ' + plan.settings.gap_min + ' minutes counts as a duplicate. Try again after ' + hhmm(last + gap) + '.'); }
        working('Getting your location...');
        return position().then(function (p) {
          done();
          var d = null;
          if (v.lat != null) { d = dist(p.lat, p.lng, v.lat, v.lng); if (d > plan.settings.radius_m) throw { msg: 'You are ' + fmtDist(d) + ' from ' + v.name + '. Get within ' + plan.settings.radius_m + ' m to mark the visit.' }; }
          return askResult(v.name).then(function (form) {
            return capture('environment', 'Photo at ' + v.name).then(function (blob) {
              return enqueue({ type: 'punch', label: 'Visit: ' + v.name, lat: p.lat, lng: p.lng, photo: blob, fields: { visit_id: v.id, party_id: v.party_id, ptype: v.type, result: form.result, notes: form.notes, with_manager: form.with_manager } });
            });
          });
        });
      }).catch(function (e) { done(); if (e && e.cancel) return; alertBox('error', 'Could not mark visit', (e && e.msg) || 'Please try again.'); });
    }

    root.addEventListener('click', function (e) {
      var t = e.target.closest('[data-tab]'); if (t) { tab = t.getAttribute('data-tab'); location.hash = tab === 'today' ? '' : '#upcoming'; refresh(); return; }
      var b = e.target.closest('[data-punch]'); if (b) { punch(+b.getAttribute('data-punch')); return; }
      var x = e.target.closest('[data-dismiss]'); if (x) outDel(x.getAttribute('data-dismiss')).then(function () { badge(); refresh(); });
    });
    function refresh() { outAll().then(draw); }
    loadPlan().then(function () { refresh(); watch(); return refreshPlan(); }).then(refresh);
    document.addEventListener('hbf:synced', refresh);
  }

  // =====================================================  PAGE: sale (offline sales entry)
  function pageSale(root) {
    var params = new URLSearchParams(location.search);
    var kind = params.get('chemist') ? 'chemist' : 'doctor', preset = +(params.get('chemist') || params.get('doctor') || 0);
    function lineHtml(sel) {
      return '<div class="hbf-card line"><div class="hbf-field"><label>Medicine</label><select class="ln-p"><option value="">Select medicine</option>' +
        plan.products.map(function (p) { var tp = p.price == null ? '' : p.price; return '<option value="' + p.id + '" data-price="' + tp + '"' + (sel == p.id ? ' selected' : '') + '>' + esc(p.name) + (tp === '' ? ' - No TP' : ' - TP ' + money(tp)) + '</option>'; }).join('') +
        '</select></div><div class="hbf-row" style="align-items:end;gap:10px"><div class="hbf-field" style="flex:1;margin:0"><label>Quantity</label><input class="ln-q" type="number" min="1" value="1" inputmode="numeric"></div>' +
        '<button type="button" class="hbf-btn danger sm" data-rm>Remove</button></div></div>';
    }
    function partyOptions(k, q) {
      var list = (k === 'chemist' ? plan.chemists : plan.doctors); q = (q || '').toLowerCase();
      return '<option value="">Select ' + k + '</option>' + list.filter(function (d) { return !q || (d.name + ' ' + (d.area || '')).toLowerCase().indexOf(q) > -1 || d.id === preset; }).slice(0, 400)
        .map(function (d) { return '<option value="' + d.id + '"' + (d.id === preset ? ' selected' : '') + '>' + esc(d.name) + (d.area ? ' - ' + esc(d.area) : '') + '</option>'; }).join('');
    }
    function build() {
      if (!plan) { root.innerHTML = '<div class="hbf-card hbf-muted" style="text-align:center">Connect to the internet once to download doctors and products.</div>'; return; }
      root.innerHTML = '<form id="saleForm" novalidate data-noajax>' +
        '<div class="hbf-card"><div class="hbf-seg" style="margin-bottom:10px"><a data-k="doctor" class="' + (kind === 'doctor' ? 'on' : '') + '">Doctor</a><a data-k="chemist" class="' + (kind === 'chemist' ? 'on' : '') + '">Chemist</a></div>' +
        '<div class="hbf-field"><input type="search" id="pFilter" placeholder="Search by name or area" autocomplete="off"></div>' +
        '<div class="hbf-field" style="margin:0"><select id="pSel">' + partyOptions(kind) + '</select></div></div>' +
        '<div id="lines">' + lineHtml('') + '</div>' +
        '<button type="button" class="hbf-btn alt" id="addLine" style="margin-bottom:12px">+ Add medicine</button>' +
        '<div class="hbf-card"><div class="hbf-row"><span>TP total</span><b id="gross">PKR 0</b></div>' +
        '<div class="hbf-field" style="margin:10px 0 0"><label for="discount">Discount (%)</label><input id="discount" type="number" min="0" max="100" step="0.01" value="0" inputmode="decimal"></div>' +
        '<div class="hbf-row" style="margin-top:8px"><span>Net total</span><b id="tot" style="font-size:20px">PKR 0</b></div><div class="hbf-muted">Quantity times trade price (TP), then this discount.</div></div>' +
        '<button class="hbf-btn" id="saleGo" type="submit">Save sale</button></form>' +
        '<h3 style="margin:18px 2px 8px;font-size:15px">Waiting to upload</h3><div id="pending"></div>' +
        '<a class="hbf-btn alt" style="margin-top:12px" href="' + BASE + 'field/invoices">View submitted invoices</a>';
      bind(); calc(); drawPending();
    }
    function discountPct() {
      var n = +($('#discount') && $('#discount').value);
      if (!isFinite(n) || n < 0) n = 0;
      if (n > 100) n = 100;
      return n;
    }
    function grossTotal() {
      var t = 0; root.querySelectorAll('.line').forEach(function (l) { var o = $('.ln-p', l).selectedOptions[0]; t += (+(o && o.dataset.price) || 0) * (+$('.ln-q', l).value || 0); });
      return t;
    }
    function calc() {
      var gross = grossTotal(), net = gross * (1 - discountPct() / 100);
      if ($('#gross')) $('#gross').textContent = money(gross);
      if ($('#tot')) $('#tot').textContent = money(net);
    }
    function bind() {
      root.onclick = function (e) {
        var k = e.target.closest('[data-k]'); if (k) { kind = k.getAttribute('data-k'); preset = 0; root.querySelectorAll('[data-k]').forEach(function (a) { a.classList.toggle('on', a === k); }); $('#pSel').innerHTML = partyOptions(kind, $('#pFilter').value); return; }
        if (e.target.closest('#addLine')) { $('#lines').insertAdjacentHTML('beforeend', lineHtml('')); calc(); return; }
        var rm = e.target.closest('[data-rm]'); if (rm && root.querySelectorAll('.line').length > 1) { rm.closest('.line').remove(); calc(); return; }
        var del = e.target.closest('[data-del]'); if (del) { var u = del.getAttribute('data-del'); Swal.fire({ icon: 'question', title: 'Remove this saved sale?', showCancelButton: true, confirmButtonColor: '#21aa5b' }).then(function (r) { if (r.isConfirmed) outDel(u).then(function () { badge(); drawPending(); }); }); }
      };
      root.oninput = function (e) { if (e.target.id === 'pFilter') $('#pSel').innerHTML = partyOptions(kind, e.target.value); calc(); };
      root.onchange = calc;
      $('#saleForm').onsubmit = function (e) {
        e.preventDefault();
        var pid = +$('#pSel').value, items = [];
        root.querySelectorAll('.line').forEach(function (l) { var p = +$('.ln-p', l).value, q = +$('.ln-q', l).value; if (p && q > 0) items.push({ product_id: p, qty: q }); });
        if (!pid) return alertBox('warning', 'Choose a ' + kind, 'Select who the sale is for.');
        if (!items.length) return alertBox('warning', 'Add a medicine', 'Select at least one medicine and quantity.');
        if (!grossTotal()) return alertBox('warning', 'No trade price', 'Set a TP on the medicine before saving this sale.');
        var list = kind === 'chemist' ? plan.chemists : plan.doctors, nm = (list.filter(function (d) { return d.id === pid; })[0] || {}).name || '';
        var disc = discountPct();
        var f = { items: JSON.stringify(items), discount: disc }; f[kind === 'chemist' ? 'chemist_id' : 'doctor_id'] = pid;
        var btn = $('#saleGo'); btn.disabled = true;
        enqueue({ type: 'sale', label: 'Sale: ' + nm, fields: f, meta: { total: grossTotal() * (1 - disc / 100) } })
          .then(function (r) { if (!r || r.res.ok) { preset = 0; build(); } }).catch(function () {}).then(function () { btn.disabled = false; });
      };
    }
    function drawPending() {
      outAll().then(function (items) {
        var el = $('#pending'); if (!el) return;
        items = items.filter(function (i) { return i.type === 'sale'; });
        el.innerHTML = items.length ? items.map(function (i) {
          return '<div class="hbf-card"><div class="hbf-row"><h3>' + esc(i.label) + '</h3><b>' + (i.meta ? money(i.meta.total) : '') + '</b></div><div class="hbf-muted">' + hhmm(i.captured_ms) + ' · ' + (i.failed ? 'not accepted' : navigator.onLine ? 'uploading...' : 'waiting for internet') + '</div>' +
            (i.failed ? '<div class="hbf-note bad">' + esc(i.error) + '</div>' : '') +
            '<button class="hbf-btn alt sm" style="margin-top:8px" data-del="' + i.uid + '">' + (i.failed ? 'Dismiss' : 'Remove') + '</button></div>';
        }).join('') : '<div class="hbf-card hbf-muted" style="text-align:center">Nothing waiting. Saved sales upload automatically.</div>';
      });
    }
    loadPlan().then(function () { build(); return refreshPlan(); }).then(function () { if (plan) build(); });
    document.addEventListener('hbf:synced', drawPending);
  }

  // =====================================================  PAGE: new doctor / chemist (offline capable)
  function pageParty() {
    var form = $('#partyForm'); if (!form) return;
    var type = form.getAttribute('data-type'), label = form.getAttribute('data-label');
    var draftId = new URLSearchParams(location.search).get('draft'), draft = null, busy = false;
    var photos = Array.prototype.slice.call(form.querySelectorAll('input[type=file]'));
    // A reopened entry brings its own map pin, so the map must not jump to the current position.
    var map = $('#map', form); if (draftId && map) map.setAttribute('data-nolocate', '');

    function fire(el, name) { el.dispatchEvent(new Event(name, { bubbles: true })); }
    function restore(it) {
      Object.keys(it.fields).forEach(function (k) {
        if (k === 'ptype') return;
        var v = it.fields[k];
        if (Array.isArray(v)) {
          form.querySelectorAll('[name="' + k + '[]"]').forEach(function (c) { c.checked = v.indexOf(c.value) > -1; });
          return;
        }
        var el = form.querySelector('[name="' + k + '"]'); if (!el) return;
        var pills = el.type === 'hidden' && el.closest('[data-pills]');
        if (pills) {
          var input = pills.querySelector('.hb-pills-input');
          v.split(',').filter(Boolean).forEach(function (t) { input.value = t; fire(input, 'change'); });
        } else { el.value = v; if (el.tagName === 'SELECT') fire(el, 'change'); }
      });
      var lat = $('#lat', form); if (lat) fire(lat, 'change');
      photos.forEach(function (p) {
        if (!it.files || !it.files[p.name]) return;
        p.required = false;
        p.insertAdjacentHTML('afterend', '<div class="hbf-muted">Photo kept. Choose a new one only to replace it.</div>');
      });
    }
    if (draftId) outAll().then(function (l) {
      draft = l.filter(function (i) { return i.uid === draftId && i.type === 'party'; })[0] || null;
      if (!draft) return;
      restore(draft);
      if (draft.error) alertBox('warning', 'Please correct and send again', draft.error);
    });

    function fields() {
      var f = { ptype: type };
      new FormData(form).forEach(function (v, k) {
        if (typeof v !== 'string') return;
        if (k.slice(-2) === '[]') { k = k.slice(0, -2); (f[k] = f[k] || []).push(v); } else f[k] = v.trim();
      });
      return f;
    }
    function problem() {
      var bad = Array.prototype.filter.call(form.elements, function (el) { return el.willValidate && !el.checkValidity(); })[0];
      if (!bad) return '';
      var box = bad.closest('.hbf-field'), lab = box && box.querySelector('label');
      var name = lab ? lab.textContent.replace('*', '').trim() : bad.name;
      bad.scrollIntoView({ block: 'center' });
      if (bad.name === 'lat' || bad.name === 'lng') return 'Please set the map pin.';
      return name + ': ' + bad.validationMessage;
    }
    function leave() {
      // Offline the list can only open from the saved copy, which needs the service worker.
      if (navigator.onLine || (navigator.serviceWorker && navigator.serviceWorker.controller)) location.href = BASE + 'field/' + type;
      else location.reload();
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      form.classList.add('hb-touched');
      var msg = problem();
      if (msg) return alertBox('warning', 'Please check', msg);
      var btn = form.querySelector('[type=submit]'), data = fields(), files = {};
      busy = true; btn.disabled = true;
      var jobs = photos.map(function (p) {
        if (p.files[0]) return shrink(p.files[0]).then(function (b) { files[p.name] = b; });
        if (draft && draft.files && draft.files[p.name]) files[p.name] = draft.files[p.name];
        return Promise.resolve();
      });
      var item = { type: 'party', label: label + ': ' + data[form.getAttribute('data-name')], fields: data, files: files };
      Promise.all(jobs).then(function () { return enqueue(item); }).then(function (r) {
        // Refused while online: the message is already shown and the form still holds everything.
        if (r && !r.res.ok) return outDel(item.uid).then(function () { badge(); busy = false; btn.disabled = false; });
        return (draft ? outDel(draft.uid) : Promise.resolve()).then(function () { badge(); setTimeout(leave, 1800); });
      }).catch(function () {
        busy = false; btn.disabled = false;
        alertBox('error', 'Could not save', 'The photos could not be read or the phone storage is full. Please try again.');
      });
    });
  }

  // =====================================================  PAGE: doctor / chemist list (entries still on the phone)
  function pageParties(root) {
    var type = root.getAttribute('data-type');
    function draw() {
      outAll().then(function (l) {
        root.innerHTML = l.filter(function (i) { return i.type === 'party' && i.fields.ptype === type; }).map(function (i) {
          return '<div class="hbf-card"><div class="hbf-row"><h3>' + esc(i.label.replace(/^[^:]+: /, '')) + '</h3><span class="hb-badge hb-badge-' + (i.failed ? 'danger">Not accepted' : 'warning">Saved on device') + '</span></div>' +
            '<div class="hbf-muted">' + esc(i.fields.area || '') + ' · ' + (i.failed ? 'needs correction' : navigator.onLine ? 'uploading...' : 'will upload when you are online') + '</div>' +
            (i.failed ? '<div class="hbf-note bad">' + esc(i.error) + '</div>' : '') +
            '<div class="hbf-actions">' + (i.failed ? '<a class="hbf-btn sm" href="' + BASE + 'field/' + type + '/new?draft=' + i.uid + '">Correct &amp; resend</a>' : '') +
            '<button class="hbf-btn alt sm" data-del="' + i.uid + '">Remove</button></div></div>';
        }).join('');
      });
    }
    root.addEventListener('click', function (e) {
      var d = e.target.closest('[data-del]'); if (!d) return;
      Swal.fire({ icon: 'question', title: 'Delete this entry from the phone?', showCancelButton: true, confirmButtonColor: '#21aa5b' })
        .then(function (r) { if (r.isConfirmed) outDel(d.getAttribute('data-del')).then(function () { badge(); draw(); }); });
    });
    document.addEventListener('hbf:synced', function (e) {
      draw();
      // Reload so a freshly uploaded entry appears in the server list.
      if ((e.detail || []).some(function (x) { return x.item.type === 'party' && x.res.ok && x.item.fields.ptype === type; })) setTimeout(function () { location.reload(); }, 1200);
    });
    draw();
  }

  // =====================================================  home widget
  function pageHome(root) {
    function draw(items) {
      if (!plan) { root.innerHTML = ''; return; }
      var att = attendanceDone(items), q = items.filter(function (i) { return !i.failed; }).length;
      root.innerHTML = '<a class="hbf-card hbf-attcard ' + (att ? 'ok' : 'todo') + '" href="' + BASE + 'field/attendance"><div class="ico">' + (att ? '&#10003;' : '&#128247;') + '</div><div style="flex:1"><b>' + (att ? 'Attendance marked' : 'Mark today\'s attendance') + '</b><div class="hbf-muted">' +
        (plan.holiday ? 'Holiday: ' + esc(plan.holiday) : att ? 'You can now mark your visits.' : hasPoint() ? 'Selfie + location at your team point.' : 'Attendance point not set. Ask the admin.') + '</div></div>' + (q ? '<span class="hb-badge hb-badge-warning">' + q + ' waiting</span>' : '') + '</a>';
    }
    function refresh() { outAll().then(draw); }
    loadPlan().then(function () { refresh(); return refreshPlan(); }).then(refresh);
    document.addEventListener('hbf:synced', refresh);
  }

  // ---------- boot ----------
  window.addEventListener('online', function () { badge(); refreshPlan().then(sync); });
  window.addEventListener('offline', badge);
  setInterval(function () { if (navigator.onLine) sync(); }, 60000);
  badge();
  if (navigator.onLine) refreshPlan().then(sync); else loadPlan();
  // Keep the main field pages in the device cache so the app opens offline
  try {
    if (navigator.onLine && !sessionStorage.getItem('hbf-warm')) {
      sessionStorage.setItem('hbf-warm', '1');
      ['field', 'field/visits', 'field/attendance', 'field/sales/new', 'field/invoices', 'field/more', 'field/doctors', 'field/doctors/new', 'field/chemists', 'field/chemists/new'].forEach(function (p) { fetch(BASE + p, { credentials: 'same-origin', headers: { 'X-HB-Page': '1' } }).catch(function () {}); });
    }
  } catch (e) {}

  var root = document.getElementById('hbfRoot');
  var pages = { attendance: pageAttendance, visits: pageVisits, sale: pageSale, home: pageHome, party: pageParty, parties: pageParties };
  if (root && pages[PAGE]) pages[PAGE](root);

  /** Called on sign-out: remove everything that belongs to this device user. */
  window.HBF = {
    sync: sync, enqueue: enqueue, capture: capture,
    /** Sign-out guard: warns when something is still waiting to upload, otherwise clears this device. Resolves true to continue. */
    logoutGuard: function () {
      return outAll().then(function (l) {
        if (!l.length) return window.HBF.wipe().then(function () { return true; });
        return Swal.fire({ icon: 'warning', title: l.length + ' item(s) not uploaded yet', text: 'Signing out now will delete them from this device. Connect to the internet and let them upload first.', showCancelButton: true, confirmButtonText: 'Sign out anyway', confirmButtonColor: '#d12626', cancelButtonText: 'Stay signed in' })
          .then(function (r) { return r.isConfirmed ? window.HBF.wipe().then(function () { return true; }) : false; });
      });
    },
    wipe: function () {
      var jobs = [];
      try { if (window.caches) jobs.push(caches.keys().then(function (k) { return Promise.all(k.filter(function (n) { return n.indexOf('hb-pages') === 0; }).map(function (n) { return caches.delete(n); })); })); } catch (e) {}
      try { jobs.push(new Promise(function (r) { var q = indexedDB.deleteDatabase('hb-field'); q.onsuccess = q.onerror = q.onblocked = function () { r(); }; })); } catch (e) {}
      return Promise.all(jobs);
    }
  };
})();
