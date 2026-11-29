<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php if ($selected): ?>
<?php
// Suggest keeping the record with the most history, preferring an active one
$best = null; $bestScore = -1;
foreach ($selected as $d) {
    $u = $usage[$d['id']]; $score = $u['visits'] * 3 + $u['invoices'] * 3 + $u['gifts'] + ($d['status'] === 'active' ? 5 : 0);
    if ($score > $bestScore) { $bestScore = $score; $best = $d['id']; }
}
?>
<form class="hb-card" method="post" action="<?= site_url('admin/doctors/merge') ?>" data-confirm="Merge these doctors? The duplicates are retired and their history moves to the record you keep. This cannot be undone.">
  <?= csrf_field() ?>
  <h2 style="font-size:16px;font-weight:700;margin:0 0 4px">Pick the record to keep</h2>
  <p class="hb-sub" style="margin:0 0 14px">All visits, invoices, gifts and products of the other records move to it, and empty fields on it are filled from them. The others stay in history as inactive &ldquo;merged&rdquo; records.</p>
  <div class="hb-table-wrap"><table class="hb-table hb-merge">
    <thead><tr><th></th><?php foreach ($selected as $d): ?><th style="min-width:190px"><label class="hb-radio" style="padding:0"><input type="radio" name="keep" value="<?= $d['id'] ?>" <?= (int) $d['id'] === (int) $best ? 'checked' : '' ?>> <span>Keep <b>#<?= $d['id'] ?></b></span></label></th><?php endforeach; ?></tr></thead>
    <tbody>
      <?php
      $rows = ['Name' => fn ($d) => '<b>' . esc($d['name']) . '</b>', 'Status' => fn ($d) => status_badge($d['status']), 'Speciality' => fn ($d) => esc($d['specialty'] ?: '—') . ($d['other_specialities'] ? '<div class="hb-sub">' . esc($d['other_specialities']) . '</div>' : ''),
          'Contact' => fn ($d) => esc($d['contact'] ?: '—'), 'Clinic' => fn ($d) => esc($d['clinic_name'] ?: '—'),
          'City / area' => fn ($d) => esc(trim(($d['city'] ?? '') . ' · ' . ($d['area'] ?? ''), ' ·') ?: '—'), 'Address' => fn ($d) => esc($d['address'] ?: '—'),
          'Added' => fn ($d) => esc(date('d M Y', strtotime($d['created_at'])))];
      foreach ($rows as $label => $fn): ?>
        <tr><th style="white-space:nowrap"><?= $label ?></th><?php foreach ($selected as $d): ?><td><?= $fn($d) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
      <tr><th>Visits / invoices / gifts</th><?php foreach ($selected as $d): $u = $usage[$d['id']]; ?><td><?= $u['visits'] ?> / <?= $u['invoices'] ?> / <?= $u['gifts'] ?></td><?php endforeach; ?></tr>
      <tr><th>Products</th><?php foreach ($selected as $d): ?><td><?= esc(implode(', ', $products[$d['id']] ?? []) ?: '—') ?></td><?php endforeach; ?></tr>
      <tr><th>Merge into kept</th><?php foreach ($selected as $d): ?><td><label class="hb-radio" style="padding:0"><input type="checkbox" name="merge[]" value="<?= $d['id'] ?>" class="mg" checked> <span>Merge this one</span></label></td><?php endforeach; ?></tr>
    </tbody>
  </table></div>
  <div class="hb-actions" style="margin-top:14px"><button class="hb-btn hb-btn-primary">Merge doctors</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/doctors/merge') ?>">Back</a></div>
</form>
<script>
(function () {
  var radios = document.querySelectorAll('input[name=keep]'), boxes = document.querySelectorAll('.mg');
  function sync() {
    var k = document.querySelector('input[name=keep]:checked');
    boxes.forEach(function (b) { var same = k && b.value === k.value; b.disabled = same; if (same) b.checked = false; else if (!b.dataset.t) b.checked = true; });
  }
  boxes.forEach(function (b) { b.addEventListener('change', function () { b.dataset.t = '1'; }); });
  radios.forEach(function (r) { r.addEventListener('change', function () { boxes.forEach(function (b) { delete b.dataset.t; }); sync(); }); });
  sync();
})();
</script>

<?php else: ?>
<div class="hb-card" style="margin-bottom:16px">
  <h2 style="font-size:16px;font-weight:700;margin:0 0 4px">Possible duplicates</h2>
  <p class="hb-sub" style="margin:0 0 12px">Found by similar spelling, the same phone number or the same name in a different word order. Review each group before merging.</p>
  <?php foreach ($groups as $g): ?>
    <div class="hb-dupgroup">
      <div class="hb-dupgroup-list">
        <?php foreach ($g as $d): ?>
          <div class="hb-dupitem"><b><?= esc($d['name']) ?></b> <?= status_badge($d['status']) ?>
            <div class="hb-sub"><?= esc(implode(' · ', array_filter([$d['specialty'], $d['clinic_name'], $d['city'], $d['area'], $d['contact']]))) ?></div></div>
        <?php endforeach; ?>
      </div>
      <a class="hb-btn hb-btn-primary hb-btn-sm" href="<?= site_url('admin/doctors/merge?ids=' . implode(',', array_column($g, 'id'))) ?>">Review &amp; merge</a>
    </div>
  <?php endforeach; ?>
  <?php if (! $groups): ?><div class="hb-empty">No likely duplicates found. You can still pick doctors manually below.</div><?php endif; ?>
</div>

<div class="hb-card">
  <h2 style="font-size:16px;font-weight:700;margin:0 0 10px">Pick doctors manually</h2>
  <input type="search" class="hb-input" id="mf" placeholder="Search by name, area or phone..." autocomplete="off" style="margin-bottom:10px">
  <div class="hb-chips-pick" id="mpick" style="max-height:360px;overflow:auto">
    <?php foreach ($all as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'] . ' ' . $d['city'] . ' ' . $d['contact'])) ?>"><input type="checkbox" value="<?= $d['id'] ?>"><span><?= esc($d['name']) ?><small><?= esc(implode(' · ', array_filter([$d['city'], $d['area'], $d['contact']]))) ?> · <?= esc(ucwords(str_replace('_', ' ', $d['status']))) ?></small></span></label>
    <?php endforeach; ?>
  </div>
  <div class="hb-actions" style="margin-top:12px"><button type="button" class="hb-btn hb-btn-primary" id="mgo" disabled>Review selected (<span id="mc">0</span>)</button></div>
</div>
<script>
(function () {
  var pick = document.getElementById('mpick'), go = document.getElementById('mgo');
  function n() { var c = pick.querySelectorAll('input:checked').length; document.getElementById('mc').textContent = c; go.disabled = c < 2; }
  pick.addEventListener('change', n);
  document.getElementById('mf').addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    pick.querySelectorAll('.hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.n.indexOf(q) > -1 ? '' : 'none'; });
  });
  go.addEventListener('click', function () {
    var ids = Array.prototype.map.call(pick.querySelectorAll('input:checked'), function (i) { return i.value; });
    location.href = '<?= site_url('admin/doctors/merge') ?>?ids=' + ids.join(',');
  });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
