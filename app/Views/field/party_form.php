<?= $this->extend('layouts/field') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div id="hbfRoot">
<form class="hbf-card" id="partyForm" method="post" data-noajax novalidate data-type="<?= esc($type) ?>" data-label="<?= esc($c['label']) ?>" data-name="<?= esc($c['name']) ?>">
  <div class="hbf-muted" style="margin-bottom:10px"><span class="req">*</span> Required fields</div>
  <?= view('partials/party_fields', ['fields' => $fields, 'c' => $c, 'ui' => 'hbf', 'row' => null, 'defaults' => $defaults]) ?>
  <?php $activeNow = ! party_approval_on() || ($type === 'doctors' && current_user()['role'] === 'manager'); ?>
  <button class="hbf-btn" type="submit" style="margin-top:12px"><?= $activeNow ? 'Save ' . strtolower($c['label']) : 'Submit for review' ?></button>
  <p class="hbf-muted" style="margin-bottom:0"><?= $activeNow ? 'This ' . strtolower($c['label']) . ' is active as soon as it is saved.' : 'Flow: Manager review &rarr; Super Admin approval &rarr; Active.' ?> Without internet it is saved on this phone and sent when you are back online.</p>
</form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-map.js') ?>"></script>
<?= $this->endSection() ?>
