<?= $this->extend('layouts/admin') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $id = $row['id'] ?? null; ?>
<form class="hb-card" method="post" enctype="multipart/form-data" data-ajax novalidate
      action="<?= site_url('admin/' . $type . ($id ? '/' . $id : '')) ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <?= view('partials/party_fields', ['fields' => $fields, 'c' => $c, 'ui' => 'hb', 'row' => $row ?? null]) ?>
  <p class="hb-sub" style="margin-top:14px"><?= ! party_approval_on() ? 'Approval is switched off, so a new ' . strtolower($c['label']) . ' is active immediately. Only active records can be used in visits and invoices.' : ($type === 'doctors' ? 'A doctor added by a manager is active immediately. A doctor added by a field user is approved by the manager (Super Admin can approve it too). Only active records can be used in visits and invoices.' : 'Manager entries go to Super Admin for final approval. Only active records can be used in visits and invoices.') ?></p>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary" type="submit"><?= $id ? 'Update' : 'Save' ?> <?= esc($c['label']) ?></button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/' . $type) ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-map.js') ?>"></script>
<?= $this->endSection() ?>
