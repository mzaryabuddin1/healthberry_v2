<?php
$n    = \App\Libraries\Notify::unread((int) current_user()['id']);
$href = site_url('notifications' . (($variant ?? '') === 'field' ? '?app=field' : ''));
$label = $n ? $n . ' unread notifications' : 'Notifications';
?>
<?php if (($variant ?? '') === 'field'): ?>
  <a class="hbf-bell" href="<?= $href ?>" aria-label="<?= esc($label, 'attr') ?>"><?= icon('bell', 18) ?><?php if ($n): ?><span class="dot"><?= $n > 9 ? '9+' : $n ?></span><?php endif; ?></a>
<?php else: ?>
  <a class="hb-bell" href="<?= $href ?>" aria-label="<?= esc($label, 'attr') ?>" title="Notifications">
    <i data-lucide="bell" class="h-5 w-5"></i>
    <?php if ($n): ?><span class="dot"><?= $n > 9 ? '9+' : $n ?></span><?php endif; ?>
  </a>
<?php endif; ?>
