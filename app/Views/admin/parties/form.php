<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$labels = [
  'name' => 'Doctor name', 'specialty' => 'Specialty', 'contact' => 'Contact', 'clinic_name' => 'Clinic name', 'address' => 'Address', 'area' => 'Area',
  'lat' => 'Latitude', 'lng' => 'Longitude', 'shop_name' => 'Shop name', 'owner_name' => 'Owner name', 'phone' => 'Phone',
  'nameplate_photo' => 'Nameplate photo', 'clinic_photo' => 'Clinic photo', 'shop_photo' => 'Shop photo',
];
?>
<form class="hb-card" style="max-width:820px" method="post" enctype="multipart/form-data" action="<?= site_url('admin/' . $type) ?>">
  <?= csrf_field() ?>
  <div class="hb-form-grid">
    <?php foreach ($c['fields'] as $f): ?>
      <div class="hb-field" <?= $f === 'address' ? 'style="grid-column:1/-1"' : '' ?>>
        <label><?= $labels[$f] ?></label>
        <?php if ($f === 'address'): ?><textarea class="hb-textarea" name="address"><?= esc(old('address')) ?></textarea>
        <?php else: ?><input class="hb-input" name="<?= $f ?>" value="<?= esc(old($f)) ?>" <?= $f === $c['name'] ? 'required' : '' ?> <?= in_array($f, ['lat', 'lng'], true) ? 'inputmode="decimal"' : '' ?>><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php foreach ($c['photos'] as $ph): ?>
      <div class="hb-field"><label><?= $labels[$ph] ?></label><input class="hb-input" type="file" name="<?= $ph ?>" accept="image/*"></div>
    <?php endforeach; ?>
  </div>
  <p class="hb-sub">Managers' entries go to Super Admin for final approval. Only active records can be used in visits and invoices.</p>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Save</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/' . $type) ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
