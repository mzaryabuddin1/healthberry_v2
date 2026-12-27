<?php
/** Page links that keep the current filters. Needs $base, $query, $page, $pages, $total, $perPage. */
if ($total === 0) {
    return;
}
$url  = static fn (int $p) => esc($base . '?' . http_build_query($query + ['page' => $p]), 'attr');
$show = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], static fn ($p) => $p >= 1 && $p <= $pages));
sort($show);
?>
<div class="hb-pager">
  <div class="hb-sub">Showing <?= ($page - 1) * $perPage + 1 ?>–<?= min($total, $page * $perPage) ?> of <?= $total ?></div>
  <?php if ($pages > 1): ?>
  <nav class="hb-pager-links" aria-label="Pages">
    <?php if ($page > 1): ?><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= $url($page - 1) ?>">Previous</a><?php endif; ?>
    <?php $last = 0; foreach ($show as $p): ?>
      <?php if ($p > $last + 1): ?><span class="hb-sub">…</span><?php endif; $last = $p; ?>
      <a class="hb-btn hb-btn-sm <?= $p === $page ? 'hb-btn-primary' : 'hb-btn-outline' ?>" href="<?= $url($p) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
    <?php endforeach; ?>
    <?php if ($page < $pages): ?><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= $url($page + 1) ?>">Next</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</div>
