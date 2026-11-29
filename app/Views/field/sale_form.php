<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php /* Offline-capable sales entry: see hb-field.js (pageSale). Saved sales are queued on the device and uploaded when online. */ ?>
<div id="hbfRoot"><div class="hbf-card hbf-muted" style="text-align:center">Loading...</div></div>
<?= $this->endSection() ?>
