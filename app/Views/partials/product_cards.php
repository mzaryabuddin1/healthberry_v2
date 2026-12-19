<?php /** @var array $rows */ ?>
<div class="hb-pc-search"><input type="search" id="pcSearch" class="hb-input" placeholder="Search product, SKU or strength…" autocomplete="off"></div>
<div class="hb-pc-grid" id="pcGrid">
<?php foreach ($rows as $r): ?>
  <article class="hb-pcard" data-q="<?= esc(strtolower($r['name'] . ' ' . $r['sku'] . ' ' . $r['strength'] . ' ' . $r['pack']), 'attr') ?>">
    <?php if (! empty($r['image'])): ?>
      <button type="button" class="hb-pc-img" data-zoom="<?= base_url($r['image']) ?>" data-caption="<?= esc($r['name'], 'attr') ?>" aria-label="View picture of <?= esc($r['name'], 'attr') ?>">
        <img src="<?= base_url($r['image']) ?>" alt="<?= esc($r['name'], 'attr') ?>" loading="lazy">
      </button>
    <?php else: ?>
      <div class="hb-pc-img hb-pc-noimg"><?= icon('package', 40) ?></div>
    <?php endif; ?>
    <div class="hb-pc-body">
      <h3><?= esc($r['name']) ?></h3>
      <p class="hb-pc-meta"><?= esc(trim($r['strength'] . ' ' . $r['pack'] . ' ' . ($r['unit'] ? '· ' . $r['unit'] : ''))) ?></p>
      <p class="hb-pc-sku"><?= esc($r['sku']) ?></p>
      <div class="hb-pc-prices">
        <div><span>MRP</span><b><?= $r['mrp'] !== null && $r['mrp'] !== '' ? money($r['mrp']) : '—' ?></b></div>
        <div><span>TP</span><b><?= $r['tp'] !== null && $r['tp'] !== '' ? money($r['tp']) : '—' ?></b></div>
      </div>
      <?php if (! empty($r['leaflet'])): ?>
        <a class="hb-pc-leaflet" href="<?= base_url($r['leaflet']) ?>" target="_blank" rel="noopener"><?= icon('file-text', 16) ?> View leaflet</a>
      <?php else: ?>
        <span class="hb-pc-leaflet is-off">No leaflet</span>
      <?php endif; ?>
      <?php if (! empty($r['attachment'])):
          $ext = strtolower(pathinfo($r['attachment'], PATHINFO_EXTENSION)); ?>
        <p class="hb-pc-sku" style="margin-top:8px;overflow-wrap:anywhere"><?= icon('file-text', 14) ?> <?= esc($r['attachment_name']) ?></p>
        <?php if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)): ?>
          <a class="hb-pc-leaflet" href="<?= base_url($r['attachment']) ?>" target="_blank" rel="noopener"><?= icon('file-text', 16) ?> View file</a>
        <?php endif; ?>
        <a class="hb-pc-leaflet" href="<?= base_url($r['attachment']) ?>" download="<?= esc($r['attachment_name'], 'attr') ?>"><?= icon('download', 16) ?> Download file</a>
      <?php else: ?>
        <span class="hb-pc-leaflet is-off" style="margin-top:8px">No attachment</span>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<div class="hb-pc-empty" id="pcEmpty" style="<?= $rows ? 'display:none' : '' ?>">No active products to show.</div>
<script>
(function () {
  var q = document.getElementById('pcSearch'), cards = document.querySelectorAll('.hb-pcard'), empty = document.getElementById('pcEmpty');
  q.addEventListener('input', function () {
    var t = q.value.trim().toLowerCase(), n = 0;
    cards.forEach(function (c) { var show = !t || c.dataset.q.indexOf(t) !== -1; c.style.display = show ? '' : 'none'; if (show) n++; });
    empty.style.display = n ? 'none' : '';
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-zoom]');
    if (b && window.Swal) Swal.fire({ imageUrl: b.dataset.zoom, imageAlt: b.dataset.caption, title: b.dataset.caption, showConfirmButton: false, showCloseButton: true, width: 'min(92vw, 640px)' });
  });
})();
</script>
