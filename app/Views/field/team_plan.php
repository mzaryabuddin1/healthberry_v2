<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<form class="hbf-card" method="post" action="<?= site_url('field/team/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?><input type="hidden" name="_back" value="/field/team">
  <div class="hbf-field"><label>Assign to</label>
    <select name="assigned_to" required><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int) $sel === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="hbf-field"><label>Visit date</label><input type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <div class="hbf-field"><label for="citySel">City</label>
    <select id="citySel"><?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === $city ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?></select></div>
  <input type="hidden" name="target_type" value="doctor">
  <div class="hbf-field"><input type="search" id="pf" placeholder="Search doctor by name or area" autocomplete="off"></div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected</div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . ($d['city'] ?? '') . ' ' . $d['area'])) ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>"><span><?= esc(doctor_label($d['name'], $d['city'] ?? '')) ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?></small></span></label>
    <?php endforeach; ?>
    <?php if (! $doctors): ?><div class="hbf-muted">No active doctors in <?= esc($city) ?>.</div><?php endif; ?>
  </div>
  <button class="hbf-btn" type="submit" style="margin-top:14px">Plan visits</button>
  <p class="hbf-muted" style="margin-bottom:0">A visit you plan for yourself can be called on that date.</p>
</form>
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
