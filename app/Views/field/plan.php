<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if ($city === '' && $me['role'] !== 'field_user'): ?>
  <div class="hbf-card" style="text-align:center">
    <a class="hbf-btn danger sm" style="display:inline-flex;border-radius:99px;height:32px;font-size:13px" href="<?= site_url('field/doctors/new') ?>"><?= icon('plus', 15) ?> Add doctor</a>
  </div>
<?php else: ?>
<form class="hbf-card" method="post" action="<?= site_url('field/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="_back" value="/field/visits">
  <input type="hidden" name="assigned_to" value="<?= (int) $me['id'] ?>">
  <div class="hbf-field"><label for="visit_date">Visit date</label><input id="visit_date" type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <input type="hidden" name="target_type" value="doctor">
  <div class="hbf-field" style="display:flex;gap:8px">
    <input type="search" id="pf" placeholder="Search by doctor, speciality, chemist or area" autocomplete="off" style="flex:1;min-width:0">
    <button type="button" class="hbf-btn alt" id="filterBtn" style="width:48px;height:48px;flex:none" aria-label="Filter" aria-expanded="false" aria-controls="filterBox"><?= icon('filter', 20) ?></button>
  </div>
  <div id="filterBox" hidden>
    <?php if ($cities): ?>
    <div class="hbf-field"><label for="citySel">City</label>
      <select id="citySel"><?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === $city ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <button type="button" class="hbf-btn" id="applyBtn" style="margin-bottom:12px">Apply</button>
  </div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected<?= $city !== '' ? ' &middot; ' . esc($city) : '' ?></div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide hb-docpick" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . ($d['city'] ?? '') . ' ' . $d['specialty'] . ' ' . $d['chemist_name'] . ' ' . $d['area']), 'attr') ?>" data-lat="<?= esc($d['lat'] ?? '', 'attr') ?>" data-lng="<?= esc($d['lng'] ?? '', 'attr') ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>" <?= (int) ($pick ?? 0) === (int) $d['id'] ? 'checked' : '' ?>><span><b><?= esc(doctor_label($d['name'], $d['city'] ?? '')) ?></b><?php if ($d['specialty']): ?><small><?= esc($d['specialty']) ?></small><?php endif; ?><?php if ($d['chemist_name']): ?><small>Chemist: <?= esc($d['chemist_name']) ?></small><?php endif; ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?><em class="near-dist"></em></small></span></label>
    <?php endforeach; ?>
  </div>
  <div id="noDoc" style="text-align:center;margin-top:8px" <?= $doctors ? 'hidden' : '' ?>>
    <a class="hbf-btn danger sm" style="display:inline-flex;border-radius:99px;height:32px;font-size:13px" href="<?= site_url('field/doctors/new') ?>"><?= icon('plus', 15) ?> Add doctor</a>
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
  var filterBtn = document.getElementById('filterBtn'), filterBox = document.getElementById('filterBox'), dateIn = document.getElementById('visit_date');
  filterBtn.addEventListener('click', function () {
    filterBox.hidden = !filterBox.hidden;
    filterBtn.setAttribute('aria-expanded', String(!filterBox.hidden));
  });
  // Nothing changes until Apply is pressed; the chosen visit date is carried over.
  var kept = new URLSearchParams(location.search).get('date');
  if (kept && kept >= dateIn.min) dateIn.value = kept;
  document.getElementById('applyBtn').addEventListener('click', function () {
    var q = new URLSearchParams(location.search);
    var citySel = document.getElementById('citySel');
    if (citySel) q.set('city', citySel.value);
    q.set('date', dateIn.value);
    q.delete('doctor');
    location.search = q.toString();
  });
  document.getElementById('pf').addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    var found = 0;
    docs.querySelectorAll('.hb-chip-opt').forEach(function (l) { var show = !q || l.dataset.n.indexOf(q) > -1; l.style.display = show ? '' : 'none'; if (show) found++; });
    document.getElementById('noDoc').hidden = found > 0;
  });
  function count() { document.getElementById('cnt').textContent = docs.querySelectorAll('input:checked').length; }
  form.addEventListener('change', count);
  count();
  if (!navigator.geolocation) return;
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
  }, function () {}, { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 });
})();
</script>
<?= $this->endSection() ?>
