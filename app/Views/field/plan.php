<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if ($city === ''): ?>
  <div class="hbf-card hbf-muted"><?= $me['role'] === 'field_user' ? 'Your account has no city, so you cannot plan visits. Ask Super Admin to set your city.' : 'No active doctors yet, so there is nothing to plan.' ?></div>
<?php else: ?>
<form class="hbf-card" method="post" action="<?= site_url('field/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="_back" value="/field/visits">
  <input type="hidden" name="assigned_to" value="<?= (int) $me['id'] ?>">
  <p class="hbf-muted" style="margin-top:0"><?= $me['role'] === 'field_user' ? 'Doctors in ' . esc($city) . ' only, nearest first. Select the ones to visit. No Super Admin approval is needed.' : 'This plan is yours. Pick a city, then select doctors. Nearest are listed first. No Super Admin approval is needed.' ?></p>
  <p class="hbf-muted" id="nearNote" style="margin-top:-6px">Allow location to sort by distance.</p>
  <div class="hbf-field"><label for="visit_date">Visit date</label><input id="visit_date" type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <?php if ($me['role'] !== 'field_user'): ?>
  <div class="hbf-field"><label for="citySel">City</label>
    <select id="citySel"><?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === $city ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <input type="hidden" name="target_type" value="doctor">
  <div class="hbf-field"><input type="search" id="pf" placeholder="Search doctor by name or area" autocomplete="off"></div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected</div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>" data-lat="<?= esc($d['lat'] ?? '', 'attr') ?>" data-lng="<?= esc($d['lng'] ?? '', 'attr') ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>" <?= (int) ($pick ?? 0) === (int) $d['id'] ? 'checked' : '' ?>><span><?= esc($d['name']) ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?><span class="near-dist"></span></small></span></label>
    <?php endforeach; ?>
    <?php if (! $doctors): ?><div class="hbf-muted">No active doctors in <?= esc($city) ?>.</div><?php endif; ?>
  </div>
  <button class="hbf-btn" type="submit" style="margin-top:14px">Plan visits</button>
</form>
<?php endif; ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var form = document.getElementById('planForm'), docs = document.getElementById('docs');
  if (!form) return;
  var citySel = document.getElementById('citySel');
  if (citySel) citySel.addEventListener('change', function () {
    var q = new URLSearchParams(location.search), who = form.querySelector('select[name=assigned_to]');
    q.set('city', this.value);
    if (who) q.set('user', who.value);
    location.search = q.toString();
  });
  document.getElementById('pf').addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    docs.querySelectorAll('.hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.n.indexOf(q) > -1 ? '' : 'none'; });
  });
  function count() { document.getElementById('cnt').textContent = docs.querySelectorAll('input:checked').length; }
  form.addEventListener('change', count);
  count();
  var note = document.getElementById('nearNote');
  if (!navigator.geolocation) { if (note) note.textContent = 'Location is off, so the list is not sorted by distance.'; return; }
  function dist(a, b, c, d) {
    var r = 6371000, p = Math.PI / 180, x = (c - a) * p, y = (d - b) * p;
    var h = Math.sin(x / 2) * Math.sin(x / 2) + Math.cos(a * p) * Math.cos(c * p) * Math.sin(y / 2) * Math.sin(y / 2);
    return 2 * r * Math.asin(Math.min(1, Math.sqrt(h)));
  }
  navigator.geolocation.getCurrentPosition(function (pos) {
    var rows = Array.prototype.slice.call(docs.querySelectorAll('.hb-chip-opt'));
    rows.forEach(function (row) {
      var lat = parseFloat(row.getAttribute('data-lat')), lng = parseFloat(row.getAttribute('data-lng'));
      var el = row.querySelector('.near-dist');
      if (!isFinite(lat) || !isFinite(lng)) { row.dataset.m = '1e12'; if (el) el.textContent = ' · location not set'; return; }
      var m = dist(pos.coords.latitude, pos.coords.longitude, lat, lng);
      row.dataset.m = String(m);
      if (el) el.textContent = ' · ' + (m >= 1000 ? (m / 1000).toFixed(1) + ' km' : Math.round(m) + ' m');
    });
    rows.sort(function (a, b) { return parseFloat(a.dataset.m) - parseFloat(b.dataset.m); });
    rows.forEach(function (row) { docs.appendChild(row); });
    if (note) note.textContent = 'Nearest first, from your current location.';
  }, function () {
    if (note) note.textContent = 'Location was not allowed, so the list is not sorted by distance.';
  }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 });
})();
</script>
<?= $this->endSection() ?>
