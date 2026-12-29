<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php
$name = $v['doctor_name'] ? doctor_label($v['doctor_name'], $v['doctor_city'] ?? '') : $v['chemist_name'];
$addr = $v['d_address'] ?? $v['c_address'];
$lat  = $v['d_lat'] ?? $v['c_lat']; $lng = $v['d_lng'] ?? $v['c_lng'];
$showExc = session()->getFlashdata('show_exception') || $v['exception_status'] === 'rejected';
?>
<div class="hbf-card">
  <div class="hbf-row"><h3><?= esc($name) ?></h3><?= status_badge($v['status']) ?></div>
  <div class="hbf-muted"><?= esc($v['clinic_name'] ?? ucfirst($v['target_type'])) ?></div>
  <div class="hbf-kv" style="margin-top:8px"><span>Date</span><b><?= esc(date('D, d M Y', strtotime($v['visit_date']))) ?></b></div>
  <?php if ($v['window_start']): ?><div class="hbf-kv"><span>Window</span><b><?= substr($v['window_start'], 0, 5) ?> - <?= substr((string) $v['window_end'], 0, 5) ?></b></div><?php endif; ?>
  <?php if ($addr): ?><div class="hbf-kv"><span>Address</span><b style="text-align:right;max-width:60%"><?= esc($addr) ?></b></div><?php endif; ?>
  <?php if ($lat): ?><a class="hbf-btn alt sm" style="margin-top:8px;display:inline-flex" target="_blank" rel="noopener" href="https://maps.google.com/?q=<?= $lat ?>,<?= $lng ?>"><?= icon('map-pin', 16) ?> Open map</a><?php endif; ?>
  <?php if ($v['checkin_at']): ?>
    <div class="hbf-kv"><span>Checked in</span><b><?= esc(date('H:i', strtotime($v['checkin_at']))) ?> · <?= round((float) $v['distance_m']) ?> m</b></div>
    <div class="hbf-kv"><span>Call</span><b><?= $v['with_manager'] ? 'With manager' : 'Without manager' ?></b></div>
  <?php endif; ?>
  <?php if ($v['exception_status'] === 'pending'): ?><div class="hbf-flash" style="background:#fdf0d2;color:#8a5a00;margin-top:10px">Exception awaiting review: <?= esc($v['exception_reason']) ?></div><?php endif; ?>
</div>

<?php if ($v['status'] === 'planned' && $v['visit_date'] === date('Y-m-d')): ?>
<a class="hbf-btn" href="<?= site_url('field/visits#v' . $v['id']) ?>"><?= icon('camera', 18) ?> Mark visited (works offline)</a>
<?php endif; ?>
<?php if (false): ?>
<form class="hbf-card" method="post" enctype="multipart/form-data" action="<?= site_url("field/visits/{$v['id']}/checkin") ?>" id="ciForm">
  <?= csrf_field() ?>
  <h3 style="margin-bottom:10px"><?= icon('map-pin', 18) ?> Clinic check-in</h3>
  <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
  <div id="gps" class="hbf-muted" style="margin-bottom:10px">Getting your location...</div>
  <div class="hbf-field"><label>Nameplate photo (camera)</label><input type="file" name="photo_nameplate" accept="image/*" capture="environment" required></div>
  <div class="hbf-field"><label>Clinic photo (camera)</label><input type="file" name="photo_clinic" accept="image/*" capture="environment" required></div>
  <?php if ($showExc): ?>
    <div class="hbf-field"><label>Exception reason (GPS / radius / network problem)</label><textarea name="exception_reason" rows="2" placeholder="Explain why you cannot punch normally"></textarea></div>
  <?php endif; ?>
  <button class="hbf-btn" type="submit"><?= icon('check', 18) ?> Check in (radius <?= $radius ?> m)</button>
</form>
<?php endif; ?>

<?php if ($v['status'] === 'checked_in'): ?>
<form class="hbf-card" method="post" data-confirm="Complete this visit? You cannot edit it afterwards." action="<?= site_url("field/visits/{$v['id']}/complete") ?>">
  <?= csrf_field() ?>
  <h3 style="margin-bottom:10px">Complete visit</h3>
  <div class="hbf-field"><label>Result</label><select name="result" required>
    <option value="">Select</option><option>Met doctor - interested</option><option>Met doctor - follow-up needed</option><option>Order booked</option><option>Doctor not available</option><option>Other</option></select></div>
  <div class="hbf-field"><label>Visit notes</label><textarea name="notes" rows="3"></textarea></div>
  <button class="hbf-btn" type="submit">Submit result</button>
</form>
<?php endif; ?>

<?php if (in_array($v['status'], ['checked_in', 'completed'], true)): ?>
  <?php foreach ($invoices as $i): ?>
    <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/invoices/' . $i['id']) ?>">
      <div class="hbf-row"><h3><?= esc($i['invoice_no'] ?: 'Draft #' . $i['id']) ?></h3><?= status_badge($i['status']) ?></div><div class="hbf-muted"><?= money($i['total']) ?></div></a>
  <?php endforeach; ?>
  <a class="hbf-btn" href="<?= site_url('field/invoices/new/' . $v['id']) ?>"><?= icon('receipt', 18) ?> Create invoice</a>
<?php endif; ?>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var g = document.getElementById('gps'); if (!g) return;
  if (!navigator.geolocation) { g.textContent = 'Location is not supported on this device.'; return; }
  navigator.geolocation.getCurrentPosition(function (p) {
    document.getElementById('lat').value = p.coords.latitude; document.getElementById('lng').value = p.coords.longitude;
    g.innerHTML = 'Location locked (accuracy ' + Math.round(p.coords.accuracy) + ' m)';
  }, function () { g.textContent = 'Location unavailable. Enable GPS permission, or submit an exception with a reason.'; }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
})();
</script>
<?= $this->endSection() ?>
