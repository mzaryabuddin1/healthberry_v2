<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php
$labels = ['name' => 'Doctor name', 'specialty' => 'Specialty', 'contact' => 'Contact', 'clinic_name' => 'Clinic name', 'address' => 'Address', 'area' => 'Area',
  'lat' => 'Latitude', 'lng' => 'Longitude', 'shop_name' => 'Shop name', 'owner_name' => 'Owner name', 'phone' => 'Phone',
  'nameplate_photo' => 'Nameplate photo', 'clinic_photo' => 'Clinic photo', 'shop_photo' => 'Shop photo'];
?>
<form class="hbf-card" method="post" enctype="multipart/form-data" action="<?= site_url('field/' . $type) ?>">
  <?= csrf_field() ?>
  <?php foreach ($c['fields'] as $f): if (in_array($f, ['lat', 'lng'], true)) continue; ?>
    <div class="hbf-field"><label><?= $labels[$f] ?></label>
      <?php if ($f === 'address'): ?><textarea name="address" rows="2"><?= esc(old('address')) ?></textarea>
      <?php else: ?><input name="<?= $f ?>" value="<?= esc(old($f)) ?>" <?= in_array($f, [$c['name'], 'area'], true) ? 'required' : '' ?> <?= in_array($f, ['contact', 'phone'], true) ? 'type="tel"' : '' ?>><?php endif; ?></div>
  <?php endforeach; ?>
  <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
  <button type="button" class="hbf-btn alt" id="pin" style="margin-bottom:12px"><?= icon('map-pin', 18) ?> Drop map pin here</button>
  <div class="hbf-muted" id="pinmsg" style="margin:-4px 0 12px"></div>
  <?php foreach ($c['photos'] as $ph): ?>
    <div class="hbf-field"><label><?= $labels[$ph] ?></label><input type="file" name="<?= $ph ?>" accept="image/*" capture="environment"></div>
  <?php endforeach; ?>
  <button class="hbf-btn" type="submit">Submit for review</button>
  <p class="hbf-muted" style="margin-bottom:0">Flow: Manager review &rarr; Super Admin approval &rarr; Active.</p>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('pin').addEventListener('click', function () {
  var m = document.getElementById('pinmsg'); m.textContent = 'Locating...';
  navigator.geolocation.getCurrentPosition(function (p) {
    document.getElementById('lat').value = p.coords.latitude.toFixed(7); document.getElementById('lng').value = p.coords.longitude.toFixed(7);
    m.textContent = 'Pin saved: ' + p.coords.latitude.toFixed(5) + ', ' + p.coords.longitude.toFixed(5);
  }, function () { m.textContent = 'Could not get location. Enable GPS and try again.'; }, { enableHighAccuracy: true, timeout: 15000 });
});
</script>
<?= $this->endSection() ?>
