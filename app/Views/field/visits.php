<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php /* Rendered by public/assets/js/hb-field.js from the plan stored on the device, so it works without internet. */ ?>
<div id="hbfRoot"><div class="hbf-card hbf-muted" style="text-align:center">Loading your visits...</div></div>
<a class="hbf-btn alt" style="margin-top:12px" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> Plan my visits</a>
<noscript><div class="hbf-card">Please enable JavaScript to see your visits.</div></noscript>
<?= $this->endSection() ?>
