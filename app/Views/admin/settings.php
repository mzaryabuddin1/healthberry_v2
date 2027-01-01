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
    <div class="hb-field"><label>Visit cool-down (minutes) <span class="req">*</span></label><input class="hb-input" type="number" name="visit_cooldown_min" min="0" max="360" required value="<?= esc(old('visit_cooldown_min', $v['visit_cooldown_min'])) ?>">
      <div class="hb-sub">After a visit is marked, the next visit (any doctor or chemist) can only be marked once this many minutes have passed. 0 switches it off.</div></div>
    <div class="hb-field"><label>Default daily call target <span class="req">*</span></label><input class="hb-input" type="number" name="daily_doctor_target" min="1" max="100" required value="<?= esc(old('daily_doctor_target', $v['daily_doctor_target'])) ?>">
      <div class="hb-sub">Given to new users. Each person's own target is set on their profile.</div></div>
    <div class="hb-field" style="grid-column:1/-1"><label>Weekly off</label>
      <div class="hb-days"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><label class="hb-day"><input type="checkbox" name="weekly_off[]" value="<?= $d ?>" <?= in_array($d, $off, true) ? 'checked' : '' ?>><span><?= $d ?></span></label><?php endforeach; ?></div>
      <div class="hb-sub">Weekly off days are not counted as absent. Public holidays are set on the <a href="<?= site_url('admin/holidays') ?>" style="color:var(--hb-primary)">Holidays</a> calendar.</div></div>
    <div class="hb-field" style="grid-column:1/-1"><label>Doctor and chemist approval</label>
      <label class="hb-switch"><input type="checkbox" name="party_approval" value="1" <?= (string) $v['party_approval'] !== '0' ? 'checked' : '' ?>><span></span> Require approval for new doctors and chemists</label>
      <div class="hb-sub">On: new entries are reviewed before they can be used. Off: a new doctor or chemist is active at once and can be used straight away. Entries already waiting still need approval.</div></div>
  </div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Save settings</button></div>
</form>
<?= $this->endSection() ?>
