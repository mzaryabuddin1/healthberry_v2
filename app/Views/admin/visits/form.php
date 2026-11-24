<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="hb-card" method="post" action="<?= site_url('admin/visits') ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Assign to <span class="req">*</span></label><select class="hb-select" name="assigned_to" required>
      <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= old('assigned_to') == $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?><?= (int) $u['id'] === $me['id'] ? ' (me - needs Super Admin approval)' : '' ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Visit type <span class="req">*</span></label><select class="hb-select" name="target_type" id="ttype" onchange="tt()"><option value="doctor">Doctor</option><option value="chemist">Chemist</option></select></div>
    <div class="hb-field" id="f-doc"><label>Doctor (active only) <span class="req">*</span></label><select class="hb-select" name="doctor_id"><option value="">Select</option>
      <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?> - <?= esc($d['area']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field" id="f-chem" style="display:none"><label>Chemist (active only) <span class="req">*</span></label><select class="hb-select" name="chemist_id"><option value="">Select</option>
      <?php foreach ($chemists as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['shop_name']) ?> - <?= esc($d['area']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Date <span class="req">*</span></label><input class="hb-input" type="date" name="visit_date" value="<?= esc(old('visit_date', date('Y-m-d'))) ?>" required></div>
    <div class="hb-field"><label>Window start</label><input class="hb-input" type="time" name="window_start" value="<?= esc(old('window_start')) ?>"></div>
    <div class="hb-field"><label>Window end</label><input class="hb-input" type="time" name="window_end" value="<?= esc(old('window_end')) ?>"></div>
    <div class="hb-field"><label>Repeat until (optional)</label><input class="hb-input" type="date" name="end_date" value="<?= esc(old('end_date')) ?>"></div>
  </div>
  <div class="hb-field"><label>Repeat on days (needs "Repeat until")</label>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $i => $d): ?>
        <label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="checkbox" name="days[]" value="<?= $i ?>"> <?= $d ?></label>
      <?php endforeach; ?>
    </div></div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Create visits</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/visits') ?>">Cancel</a></div>
</form>
<script>function tt(){var c=document.getElementById('ttype').value==='chemist';document.getElementById('f-doc').style.display=c?'none':'';document.getElementById('f-chem').style.display=c?'':'none';}</script>
<?= $this->endSection() ?>
