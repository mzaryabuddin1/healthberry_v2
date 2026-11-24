<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $v = fn ($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<form class="hb-card" method="post" action="<?= site_url($p ? 'admin/products/' . $p['id'] : 'admin/products') ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Medicine name <span class="req">*</span></label><input class="hb-input" name="name" value="<?= esc($v('name')) ?>" required></div>
    <div class="hb-field"><label>SKU / code <span class="req">*</span></label><input class="hb-input" name="sku" value="<?= esc($v('sku')) ?>" required></div>
    <div class="hb-field"><label>Pack</label><input class="hb-input" name="pack" value="<?= esc($v('pack')) ?>"></div>
    <div class="hb-field"><label>Strength</label><input class="hb-input" name="strength" value="<?= esc($v('strength')) ?>"></div>
    <div class="hb-field"><label>Unit</label><input class="hb-input" name="unit" value="<?= esc($v('unit')) ?>"></div>
    <div class="hb-field"><label>Sale price (PKR) <span class="req">*</span></label><input class="hb-input" name="sale_price" inputmode="decimal" value="<?= esc($v('sale_price')) ?>" required></div>
    <div class="hb-field"><label>Status</label><label style="display:flex;gap:8px;align-items:center;font-weight:500;min-height:42px"><input type="checkbox" name="is_active" value="1" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label></div>
  </div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Save product</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/products') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
