<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $v = fn ($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<form class="hb-card" method="post" enctype="multipart/form-data" action="<?= site_url($p ? 'admin/products/' . $p['id'] : 'admin/products') ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Medicine name <span class="req">*</span></label><input class="hb-input" name="name" value="<?= esc($v('name')) ?>" required></div>
    <div class="hb-field"><label>SKU / code <span class="req">*</span></label><input class="hb-input" name="sku" value="<?= esc($v('sku')) ?>" required></div>
    <div class="hb-field"><label>Pack</label><input class="hb-input" name="pack" value="<?= esc($v('pack')) ?>"></div>
    <div class="hb-field"><label>Strength</label><input class="hb-input" name="strength" value="<?= esc($v('strength')) ?>"></div>
    <div class="hb-field"><label>Unit</label><input class="hb-input" name="unit" value="<?= esc($v('unit')) ?>"></div>
    <div class="hb-field"><label>Sale price (PKR) <span class="req">*</span></label><input class="hb-input" name="sale_price" inputmode="decimal" value="<?= esc($v('sale_price')) ?>" required></div>
    <div class="hb-field"><label>MRP (PKR)</label><input class="hb-input" name="mrp" inputmode="decimal" value="<?= esc($v("mrp")) ?>"></div>
    <div class="hb-field"><label>TP – trade price (PKR)</label><input class="hb-input" name="tp" inputmode="decimal" value="<?= esc($v("tp")) ?>"></div>
    <div class="hb-field"><label>Product picture</label><input class="hb-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#imgPrev">
      <?php if (!empty($p["image"])): ?><img id="imgPrev" class="hb-thumb" style="margin:8px 0 0;width:72px;height:72px" src="<?= base_url($p["image"]) ?>" alt=""><?php else: ?><img id="imgPrev" class="hb-thumb" style="display:none;margin:8px 0 0;width:72px;height:72px" alt=""><?php endif; ?>
      <div class="hb-filehint">JPG, PNG or WebP, up to 4 MB.<?= !empty($p["image"]) ? " Choose a new file to replace the current one." : "" ?></div></div>
    <div class="hb-field"><label>Leaflet</label><input class="hb-input" type="file" name="leaflet" accept="application/pdf,image/jpeg,image/png,image/webp">
      <div class="hb-filehint">PDF or image, up to 10 MB.<?php if (!empty($p["leaflet"])): ?> Current: <a href="<?= base_url($p["leaflet"]) ?>" target="_blank" rel="noopener" style="color:var(--hb-primary)">view leaflet</a>. Choose a new file to replace it.<?php endif; ?></div></div>
    <div class="hb-field"><label>Attachment (optional)</label><input class="hb-input" type="file" name="attachment" accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp">
      <div class="hb-filehint">One file: PowerPoint, PDF, Word, Excel or image, up to 20 MB.<?php if (! empty($p['attachment'])): ?> Current: <a href="<?= base_url($p['attachment']) ?>" download="<?= esc($p['attachment_name'], 'attr') ?>" style="color:var(--hb-primary)"><?= esc($p['attachment_name']) ?></a>. Choose a new file to replace it.<?php endif; ?></div>
      <?php if (! empty($p['attachment'])): ?><label style="display:flex;gap:8px;align-items:center;font-weight:500;margin-top:6px"><input type="checkbox" name="remove_attachment" value="1"> Remove attachment</label><?php endif; ?></div>
    <div class="hb-field"><label>Status</label><label style="display:flex;gap:8px;align-items:center;font-weight:500;min-height:42px"><input type="checkbox" name="is_active" value="1" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label></div>
  </div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary">Save product</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/products') ?>">Cancel</a></div>
</form>
<script>
document.querySelector("[data-preview]").addEventListener("change", function () {
  var f = this.files[0], img = document.querySelector(this.dataset.preview);
  if (f && img) { img.src = URL.createObjectURL(f); img.style.display = ""; }
});
</script>
<?= $this->endSection() ?>
