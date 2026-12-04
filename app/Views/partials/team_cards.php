<?php foreach ($members as $m): ?>
  <a class="hb-team-card<?= $m['is_active'] ? '' : ' is-inactive' ?>" href="<?= site_url('admin/users/' . $m['id'] . '/dashboard') ?>" title="View progress">
    <?= user_avatar($m) ?>
    <h3><?= esc($m['name']) ?></h3>
    <p><?= esc(role_label($m['role'])) ?><?= $m['is_active'] ? '' : ' · Inactive' ?></p>
    <?php if (! empty($m['mobile'])): ?><small><?= esc($m['mobile']) ?></small><?php endif; ?>
  </a>
<?php endforeach; ?>
