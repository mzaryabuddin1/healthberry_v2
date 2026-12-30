<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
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
    <div class="hbf-field"><label for="citySel">City</label>
      <select id="citySel">
        <option value="all" <?= $city === 'all' ? 'selected' : '' ?>>All</option>
        <?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === $city ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
      </select></div>
    <button type="button" class="hbf-btn" id="applyBtn" style="margin-bottom:12px">Apply</button>
  </div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected &middot; <span id="cityLab"><?= esc($city === 'all' ? 'All' : $city) ?></span></div>

  <div class="hb-chips-pick" id="docs" data-page="10" data-city="<?= esc($city, 'attr') ?>">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide hb-docpick" data-city="<?= esc($d['city'] ?? '', 'attr') ?>" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . ($d['city'] ?? '') . ' ' . $d['specialty'] . ' ' . $d['chemist_name'] . ' ' . $d['area']), 'attr') ?>" data-lat="<?= esc($d['lat'] ?? '', 'attr') ?>" data-lng="<?= esc($d['lng'] ?? '', 'attr') ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>" <?= (int) ($pick ?? 0) === (int) $d['id'] ? 'checked' : '' ?>><span><b><?= esc(doctor_label($d['name'], $d['city'] ?? '')) ?></b><?php if ($d['specialty']): ?><small><?= esc($d['specialty']) ?></small><?php endif; ?><?php if ($d['chemist_name']): ?><small>Chemist: <?= esc($d['chemist_name']) ?></small><?php endif; ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?><em class="near-dist"></em></small></span></label>
    <?php endforeach; ?>
  </div>
  <div class="hb-more" id="docMore" hidden>
    <div class="hbf-muted" id="docMoreNote"></div>
    <button type="button" class="hbf-btn alt" id="docMoreBtn">Load more</button>
  </div>
  <div id="noDoc" style="text-align:center;margin-top:8px" <?= $doctors ? 'hidden' : '' ?>>
    <a class="hbf-btn danger sm" style="display:inline-flex;border-radius:99px;height:32px;font-size:13px" href="<?= site_url('field/doctors/new') ?>"><?= icon('plus', 15) ?> Add doctor</a>
  </div>
  <button class="hbf-btn" type="submit" style="margin-top:14px">Plan visits</button>
</form>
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
  // The full doctor list is already on the page. City, search and Load more stay in the browser.
  var kept = new URLSearchParams(location.search).get('date');
  if (kept && kept >= dateIn.min) dateIn.value = kept;
  var page = parseInt(docs.getAttribute('data-page') || '10', 10) || 10;
  var shown = page, city = 'all', search = '';
  var citySelStart = document.getElementById('citySel');
  if (citySelStart) citySelStart.value = 'all';
  var more = document.getElementById('docMore'), moreBtn = document.getElementById('docMoreBtn'), moreNote = document.getElementById('docMoreNote');
  var cityLab = document.getElementById('cityLab'), pick = new URLSearchParams(location.search).get('doctor');
  function paint() {
    var rows = Array.prototype.slice.call(docs.querySelectorAll('.hb-chip-opt'));
    var match = rows.filter(function (l) {
      var cityOk = city === 'all' || (l.getAttribute('data-city') || '') === city;
      return cityOk && (!search || l.dataset.n.indexOf(search) > -1);
    });
    if (pick) {
      var at = match.findIndex(function (l) { var box = l.querySelector('input'); return box && box.value === pick; });
      if (at >= shown) shown = Math.ceil((at + 1) / page) * page;
      pick = null;
    }
    rows.forEach(function (l) { l.classList.add('hb-page-hide'); });
    match.forEach(function (l, i) { l.classList.toggle('hb-page-hide', i >= shown); });
    var left = Math.max(0, match.length - shown);
    if (more) more.hidden = left === 0;
    if (moreNote) moreNote.textContent = match.length ? ('Showing ' + Math.min(shown, match.length) + ' of ' + match.length) : '';
    document.getElementById('noDoc').hidden = match.length > 0;
    if (cityLab) cityLab.textContent = city === 'all' ? 'All' : city;
  }
  document.getElementById('applyBtn').addEventListener('click', function () {
    var citySel = document.getElementById('citySel');
    city = citySel ? citySel.value : 'all';
    shown = page;
    docs.querySelectorAll('.hb-chip-opt').forEach(function (l) {
      var box = l.querySelector('input');
      if (box && city !== 'all' && (l.getAttribute('data-city') || '') !== city) box.checked = false;
    });
    paint();
    count();
  });
  if (moreBtn) moreBtn.addEventListener('click', function () { shown += page; paint(); });
  document.getElementById('pf').addEventListener('input', function () {
    search = this.value.toLowerCase().trim();
    shown = page;
    paint();
  });
  paint();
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
    paint();
  }, function () {}, { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 });
})();
</script>
<?= $this->endSection() ?>
