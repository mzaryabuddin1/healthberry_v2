<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $off = array_filter(explode(',', (string) $v['weekly_off'])); ?>
<form class="hb-card" method="post" action="<?= site_url('admin/settings') ?>" style="max-width:760px" novalidate>
  <?= csrf_field() ?>
  <h2 style="font-size:16px;font-weight:700;margin:0 0 4px">Field rules</h2>
  <p class="hb-sub" style="margin:0 0 14px">These apply to visits, attendance and progress reports. Field devices pick up changes when they next sync.</p>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Visit radius (metres) <span class="req">*</span></label><input class="hb-input" type="number" name="geofence_radius_m" min="20" max="5000" required value="<?= esc(old('geofence_radius_m', $v['geofence_radius_m'])) ?>">
      <div class="hb-sub">How close a user must be to a doctor / chemist pin to mark the visit.</div></div>
    <div class="hb-field"><label>Duplicate call window (minutes) <span class="req">*</span></label><input class="hb-input" type="number" name="repeat_gap_min" min="0" max="1440" required value="<?= esc(old('repeat_gap_min', $v['repeat_gap_min'])) ?>">
      <div class="hb-sub">A second call on the same doctor inside this window is marked as a duplicate and does not count.</div></div>
    <div class="hb-field"><label>Daily goal (doctors) <span class="req">*</span></label><input class="hb-input" type="number" name="daily_doctor_target" min="1" max="100" required value="<?= esc(old('daily_doctor_target', $v['daily_doctor_target'])) ?>">
      <div class="hb-sub">Valid doctor calls expected per working day.</div></div>
    <div class="hb-field"><label>Attendance</label>
      <label class="hb-switch"><input type="checkbox" name="require_attendance" value="1" <?= (int) $v['require_attendance'] ? 'checked' : '' ?>><span></span> Attendance required before visits</label>
      <div class="hb-sub">When on, visits can only be marked after attendance for that day.</div></div>
    <div class="hb-field" style="grid-column:1/-1"><label>Weekly off</label>
      <div class="hb-days"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><label class="hb-day"><input type="checkbox" name="weekly_off[]" value="<?= $d ?>" <?= in_array($d, $off, true) ? 'checked' : '' ?>><span><?= $d ?></span></label><?php endforeach; ?></div>
      <div class="hb-sub">Weekly off days are not counted as absent. Public holidays are set on the <a href="<?= site_url('admin/holidays') ?>" style="color:var(--hb-primary)">Holidays</a> calendar.</div></div>
  </div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Save settings</button></div>
</form>
<?= $this->endSection() ?>
