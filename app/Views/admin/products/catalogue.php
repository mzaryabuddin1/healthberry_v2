<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar"><div class="hb-sub">Active products only. Deactivated products are hidden here and for field users.</div>
  <a class="hb-btn hb-btn-outline" href="<?= site_url('admin/products') ?>">Manage products</a></div>
<?= view('partials/product_cards', ['rows' => $rows]) ?>
<?= $this->endSection() ?>
