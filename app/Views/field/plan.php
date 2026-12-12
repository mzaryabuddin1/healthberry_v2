<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if ($city === ''): ?>
  <div class="hbf-card hbf-muted">Your account has no city, so you cannot plan visits. Ask Super Admin to set your city.</div>
<?php else: ?>
<form class="hbf-card" method="post" action="<?= site_url('field/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="_back" value="/field/visits">
  <input type="hidden" name="assigned_to" value="<?= (int) $me['id'] ?>">
  <p class="hbf-muted" style="margin-top:0">This plan is yours. Doctors and chemists in <?= esc($city) ?> only. No Super Admin approval is needed, and you can call on the date you pick.</p>
  <div class="hbf-field"><label for="visit_date">Visit date</label><input id="visit_date" type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <div class="hbf-field"><label>Visit</label>
    <div class="hbf-seg" style="margin:0"><a data-t="doctor" class="on">Doctors</a><a data-t="chemist">Chemists</a></div>
    <input type="hidden" name="target_type" value="doctor"></div>
  <div class="hbf-field"><input type="search" id="pf" placeholder="Search by name or area" autocomplete="off"></div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected</div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>"><span><?= esc($d['name']) ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?></small></span></label>
    <?php endforeach; ?>
    <?php if (! $doctors): ?><div class="hbf-muted">No active doctors in <?= esc($city) ?>.</div><?php endif; ?>
  </div>
  <div class="hb-chips-pick" id="chems" style="max-height:340px;overflow:auto;display:none">
    <?php foreach ($chemists as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>"><input type="checkbox" name="chemist_ids[]" value="<?= $d['id'] ?>" disabled><span><?= esc($d['name']) ?><small><?= esc($d['area']) ?></small></span></label>
    <?php endforeach; ?>
    <?php if (! $chemists): ?><div class="hbf-muted">No active chemists in <?= esc($city) ?>.</div><?php endif; ?>
  </div>
  <button class="hbf-btn" type="submit" style="margin-top:14px">Plan visits</button>
</form>
<?php endif; ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var type = 'doctor', docs = document.getElementById('docs'), chems = document.getElementById('chems');
  if (!docs) return;
  function list() { return type === 'doctor' ? docs : chems; }
  function count() { document.getElementById('cnt').textContent = list().querySelectorAll('input:checked').length; }
  document.querySelectorAll('[data-t]').forEach(function (a) {
    a.onclick = function () {
      type = a.getAttribute('data-t');
      document.querySelectorAll('[data-t]').forEach(function (x) { x.classList.toggle('on', x === a); });
      document.querySelector('[name=target_type]').value = type;
      docs.style.display = type === 'doctor' ? '' : 'none'; chems.style.display = type === 'doctor' ? 'none' : '';
      docs.querySelectorAll('input').forEach(function (i) { i.disabled = type !== 'doctor'; });
      chems.querySelectorAll('input').forEach(function (i) { i.disabled = type === 'doctor'; });
      count();
    };
  });
  document.getElementById('pf').addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    list().querySelectorAll('.hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.n.indexOf(q) > -1 ? '' : 'none'; });
  });
  document.getElementById('planForm').addEventListener('change', count);
})();
</script>
<?= $this->endSection() ?>
