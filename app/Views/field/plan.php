<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if ($city === ''): ?>
  <div class="hbf-card hbf-muted">No active doctors yet, so there is nothing to plan.</div>
<?php else: ?>
<form class="hbf-card" method="post" action="<?= site_url('field/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="_back" value="/field/visits">
  <input type="hidden" name="assigned_to" value="<?= (int) $me['id'] ?>">
  <p class="hbf-muted" style="margin-top:0">This plan is yours. Pick any city to plan an intercity tour. No Super Admin approval is needed, and you can call on the date you pick.</p>
  <div class="hbf-field"><label for="visit_date">Visit date</label><input id="visit_date" type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <div class="hbf-field"><label for="citySel">City</label>
    <select id="citySel"><?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === $city ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?></select></div>
  <input type="hidden" name="target_type" value="doctor">
  <div class="hbf-field"><input type="search" id="pf" placeholder="Search doctor by name or area" autocomplete="off"></div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected</div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>"><span><?= esc($d['name']) ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?></small></span></label>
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
  document.getElementById('citySel').addEventListener('change', function () {
    var q = new URLSearchParams(location.search), who = form.querySelector('select[name=assigned_to]');
    q.set('city', this.value);
    if (who) q.set('user', who.value);
    location.search = q.toString();
  });
  document.getElementById('pf').addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    docs.querySelectorAll('.hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.n.indexOf(q) > -1 ? '' : 'none'; });
  });
  form.addEventListener('change', function () { document.getElementById('cnt').textContent = docs.querySelectorAll('input:checked').length; });
})();
</script>
<?= $this->endSection() ?>
