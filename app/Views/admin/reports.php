<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
  <?php foreach ($tabs as $k => $l): ?>
    <a class="hb-btn hb-btn-sm <?= $k === $tab ? 'hb-btn-primary' : 'hb-btn-outline' ?>" href="<?= site_url('admin/reports') . '?' . http_build_query(['r' => $k, 'from' => $from, 'to' => $to, 'city' => $city, 'user' => $uid, 'party' => $party]) ?>"><?= esc($l) ?></a>
  <?php endforeach; ?>
</div>
<form class="hb-toolbar" method="get"><input type="hidden" name="r" value="<?= esc($tab) ?>">
  <div class="hb-filters">
    <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($from) ?>"></div>
    <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($to) ?>"></div>
    <div class="hb-field"><label>City</label>
      <select class="hb-select" name="city" id="reportCity">
        <option value="">All cities</option>
        <?php foreach (city_options() as $prov => $cs): ?><optgroup label="<?= esc($prov) ?>"><?php foreach ($cs as $cn): ?><option value="<?= esc($cn) ?>" <?= $city === $cn ? 'selected' : '' ?>><?= esc($cn) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
      </select>
    </div>
    <div class="hb-field"><label>User</label>
      <select class="hb-select" name="user" id="reportUser">
        <option value=""><?= $city !== '' ? 'All in this city' : 'All' ?></option>
        <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" data-city="<?= esc($u['city'] ?? '', 'attr') ?>" <?= (string) $uid === (string) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?><?= $u['city'] ? ' · ' . esc($u['city']) : '' ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="hb-field"><label>Party</label>
      <select class="hb-select" name="party">
        <option value="">Doctors and street</option>
        <option value="doctor" <?= $party === 'doctor' ? 'selected' : '' ?>>Doctors only</option>
        <option value="street" <?= $party === 'street' ? 'selected' : '' ?>>Street chemists only</option>
      </select>
    </div>
    <button class="hb-btn hb-btn-outline">Apply</button>
  </div>
  <div class="hb-actions">
    <button class="hb-btn hb-btn-outline" name="export" value="csv">CSV</button>
    <button class="hb-btn hb-btn-outline" name="export" value="xlsx">Excel</button>
    <button class="hb-btn hb-btn-primary" name="export" value="pdf">PDF</button>
  </div>
</form>
<?php if ($party === 'street' && $tab === 'gifts'): ?><p class="hb-sub">Gifts go to doctors. A street chemist sale is not linked to a doctor, so this list stays empty.</p><?php endif; ?>
<?php if ($party !== '' && $tab === 'targets'): ?><p class="hb-sub">Targets are per person. This tab is not split between doctors and street chemists.</p><?php endif; ?>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?php foreach ($cols as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $v): ?><td><?= esc((string) $v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="<?= count($cols) ?>" class="hb-empty">No records for this period.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<script>
(function () {
  var city = document.getElementById('reportCity');
  var user = document.getElementById('reportUser');
  if (!city || !user) return;
  var sync = function () {
    var c = city.value;
    Array.prototype.forEach.call(user.options, function (opt) {
      if (!opt.value) { opt.hidden = false; return; }
      opt.hidden = c !== '' && opt.getAttribute('data-city') !== c;
      if (opt.hidden && opt.selected) user.value = '';
    });
  };
  city.addEventListener('change', sync);
  sync();
})();
</script>
<?= $this->endSection() ?>
