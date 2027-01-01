<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-seg">
  <a class="<?= $type === 'doctors' ? 'on' : '' ?>" href="<?= site_url('field/doctors') ?>">Doctors</a>
  <a class="<?= $type === 'chemists' ? 'on' : '' ?>" href="<?= site_url('field/chemists') ?>">Chemists</a>
</div>
<p class="hbf-muted" style="margin-top:-6px"><?php if ($me['role'] === 'manager'): ?>Requests from your team are listed here, including other cities. <?php endif; ?><?php if ($me['role'] === 'field_user' && $type === 'doctors'): ?>Nearest first. Plan a visit, or call a doctor today.<?php elseif ($city === ''): ?>Your account has no city, so this list only shows records you requested.<?php elseif ($type === 'doctors'): ?>Your city is <?= esc($city) ?>. Nearest first. Plan a visit, or call a doctor today.<?php else: ?>Your city is <?= esc($city) ?>. Nearest first.<?php endif; ?></p>
<p class="hbf-muted" id="nearNote" style="margin-top:-6px">Allow location to sort by distance.</p>
<?php if ($type === 'doctors'): ?><a class="hbf-btn alt" style="margin-bottom:12px" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> Plan my visits</a><?php endif; ?>
<div id="hbfRoot" data-type="<?= esc($type) ?>"></div>
<div id="nearList"<?= $type === 'doctors' ? ' data-page="10"' : '' ?>>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card" data-lat="<?= esc($r['lat'] ?? '', 'attr') ?>" data-lng="<?= esc($r['lng'] ?? '', 'attr') ?>">
    <div class="hbf-row"><h3><?= esc($type === 'doctors' ? doctor_label($r['name'], $r['city'] ?? '') : $r[$c['name']]) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-muted"><?= esc($r['specialty'] ?? $r['owner_name'] ?? '') ?> · <?= esc($r['area']) ?><?= $type !== 'doctors' && ! empty($r['city']) ? ' · ' . esc($r['city']) : '' ?></div>
    <?php if ($type === 'doctors'): ?><div class="hbf-muted">Activity: <b><?= (int) ($r['activity'] ?? 1) ? 'Yes' : 'No' ?></b></div><?php endif; ?>
    <div class="hbf-muted near-dist"><?= ($r['lat'] !== null && $r['lat'] !== '' && $r['lng'] !== null && $r['lng'] !== '') ? 'Distance: waiting for location' : 'Location not set' ?></div>
    <?php $t = []; foreach ([['morning_from', 'morning_to'], ['evening_from', 'evening_to'], ['open_from', 'open_to']] as [$a, $b]) { if (! empty($r[$a])) { $t[] = substr($r[$a], 0, 5) . '-' . substr((string) $r[$b], 0, 5); } } ?>
    <?php if ($t): ?><div class="hbf-muted"><?= esc(($r['clinic_days'] ?? $r['open_days'] ?? '') . ' · ' . implode(' / ', $t)) ?></div><?php endif; ?>
    <?php if (isset($r['patients_per_day'])): ?><div class="hbf-muted"><?= (int) $r['patients_per_day'] ?> patients/day</div><?php endif; ?>
    <?php if ($r['return_reason'] && in_array($r['status'], ['returned', 'rejected'], true)): ?>
      <div class="hbf-flash error" style="margin:8px 0 0">Reason: <?= esc($r['return_reason']) ?></div><?php endif; ?>
    <?php if ($type === 'doctors' && $r['status'] === 'active' && ($me['role'] === 'field_user' || ($city !== '' && strcasecmp((string) $r['city'], $city) === 0))): ?>
      <div class="hbf-actions" style="margin-top:10px">
        <a class="hbf-btn alt sm" href="<?= site_url('field/plan?doctor=' . $r['id']) ?>"><?= icon('calendar', 16) ?> Plan visit</a>
        <form method="post" action="<?= site_url('field/doctors/' . $r['id'] . '/call') ?>"><?= csrf_field() ?>
          <button class="hbf-btn sm" type="submit"><?= icon('phone', 16) ?> Call today</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php if ($type === 'doctors' && count($rows) > 10): ?>
<div class="hb-more" id="docMore">
  <div class="hbf-muted" id="docMoreNote"></div>
  <button type="button" class="hbf-btn alt" id="docMoreBtn">Load more</button>
</div>
<?php endif; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">Nothing here yet.</div><?php endif; ?>
<a class="hbf-fab" href="<?= site_url("field/$type/new") ?>" aria-label="Request new"><?= icon('plus', 26) ?></a>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var list = document.getElementById('nearList'), note = document.getElementById('nearNote');
  var page = list ? parseInt(list.getAttribute('data-page') || '0', 10) : 0;
  var shown = page, more = document.getElementById('docMore'), moreBtn = document.getElementById('docMoreBtn'), moreNote = document.getElementById('docMoreNote');
  function paint() {
    if (!list || !page) return;
    var cards = list.querySelectorAll('.hbf-card');
    cards.forEach(function (card, i) { card.classList.toggle('hb-page-hide', i >= shown); });
    if (!more) return;
    var left = Math.max(0, cards.length - shown);
    more.hidden = left === 0;
    if (moreNote) moreNote.textContent = 'Showing ' + Math.min(shown, cards.length) + ' of ' + cards.length;
  }
  if (moreBtn) moreBtn.addEventListener('click', function () { shown += page; paint(); });
  paint();
  if (!list || !navigator.geolocation) { if (note) note.textContent = 'Location is off, so the list is not sorted by distance.'; return; }
  function dist(a, b, c, d) {
    var r = 6371000, p = Math.PI / 180, x = (c - a) * p, y = (d - b) * p;
    var h = Math.sin(x / 2) * Math.sin(x / 2) + Math.cos(a * p) * Math.cos(c * p) * Math.sin(y / 2) * Math.sin(y / 2);
    return 2 * r * Math.asin(Math.min(1, Math.sqrt(h)));
  }
  function label(m) { return m >= 1000 ? (m / 1000).toFixed(1) + ' km away' : Math.round(m) + ' m away'; }
  navigator.geolocation.getCurrentPosition(function (pos) {
    var cards = Array.prototype.slice.call(list.querySelectorAll('.hbf-card'));
    cards.forEach(function (card) {
      var lat = parseFloat(card.getAttribute('data-lat')), lng = parseFloat(card.getAttribute('data-lng'));
      var el = card.querySelector('.near-dist');
      if (!isFinite(lat) || !isFinite(lng)) { card.dataset.m = '1e12'; if (el) el.textContent = 'Location not set'; return; }
      var m = dist(pos.coords.latitude, pos.coords.longitude, lat, lng);
      card.dataset.m = String(m);
      if (el) el.textContent = label(m);
    });
    cards.sort(function (a, b) { return parseFloat(a.dataset.m) - parseFloat(b.dataset.m); });
    cards.forEach(function (card) { list.appendChild(card); });
    paint();
    if (note) note.textContent = 'Nearest first, from your current location.';
  }, function () {
    if (note) note.textContent = 'Location was not allowed, so the list is not sorted by distance.';
  }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 });
})();
</script>
<?= $this->endSection() ?>
