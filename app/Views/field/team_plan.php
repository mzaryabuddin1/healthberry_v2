<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<form class="hbf-card" method="post" action="<?= site_url('field/team/plan') ?>" id="planForm" novalidate>
  <?= csrf_field() ?><input type="hidden" name="_back" value="/field/team">
  <div class="hbf-field"><label>Assign to</label>
    <select name="assigned_to" required><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int) $sel === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="hbf-field"><label>Visit date</label><input type="date" name="visit_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
  <div class="hbf-field"><label>Visit</label>
    <div class="hbf-seg" style="margin:0"><a data-t="doctor" class="on">Doctors</a><a data-t="chemist">Street chemists</a></div>
    <p class="hbf-muted" style="margin:8px 0 0">A visit is a doctor or a street chemist, not both. Street sales are not linked to a doctor.</p>
    <input type="hidden" name="target_type" value="doctor"></div>
  <div class="hbf-field"><input type="search" id="pf" placeholder="Search by name or area" autocomplete="off"></div>
  <div class="hb-sub" style="margin-bottom:6px"><span id="cnt">0</span> selected</div>

  <div class="hb-chips-pick" id="docs" style="max-height:340px;overflow:auto">
    <?php foreach ($doctors as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>"><input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>"><span><?= esc($d['name']) ?><small><?= esc($d['area'] ?: $d['clinic_name']) ?></small></span></label>
    <?php endforeach; ?>
  </div>
  <div class="hb-chips-pick" id="chems" style="max-height:340px;overflow:auto;display:none">
    <?php foreach ($chemists as $d): ?>
      <label class="hb-chip-opt wide" data-n="<?= esc(mb_strtolower($d['name'] . ' ' . $d['area'])) ?>"><input type="checkbox" name="chemist_ids[]" value="<?= $d['id'] ?>" disabled><span><?= esc($d['name']) ?><small><?= esc($d['area']) ?></small></span></label>
    <?php endforeach; ?>
  </div>
  <button class="hbf-btn" type="submit" style="margin-top:14px">Plan visits</button>
  <?php if ($me['role'] === 'manager'): ?><p class="hbf-muted" style="margin-bottom:0">Your own visits need Super Admin approval. Your team's visits are active immediately.</p><?php endif; ?>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var type = 'doctor', docs = document.getElementById('docs'), chems = document.getElementById('chems');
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
