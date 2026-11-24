<?= $this->extend('layouts/field') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form class="hbf-card" method="post" enctype="multipart/form-data" data-ajax novalidate action="<?= site_url('field/' . $type) ?>">
  <?= csrf_field() ?>
  <div class="hbf-muted" style="margin-bottom:10px"><span class="req">*</span> Required fields</div>
  <?= view('partials/party_fields', ['fields' => $fields, 'c' => $c, 'ui' => 'hbf', 'row' => null]) ?>
  <button class="hbf-btn" type="submit" style="margin-top:12px">Submit for review</button>
  <p class="hbf-muted" style="margin-bottom:0">Flow: Manager review &rarr; Super Admin approval &rarr; Active.</p>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/hb-map.js') ?>"></script>
<?= $this->endSection() ?>
