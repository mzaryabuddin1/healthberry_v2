<?php foreach ($members as $m):
    $parts    = preg_split('/\s+/', trim($m['name']));
    $initials = strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    ?>
  <div class="hb-team-card<?= $m['is_active'] ? '' : ' is-inactive' ?>">
    <div class="hb-team-avatar role-<?= esc($m['role'], 'attr') ?>"><span><?= esc($initials) ?></span></div>
    <h3><?= esc($m['name']) ?></h3>
    <p><?= esc(role_label($m['role'])) ?><?= $m['is_active'] ? '' : ' · Inactive' ?></p>
    <?php if (! empty($m['mobile'])): ?><small><?= esc($m['mobile']) ?></small><?php endif; ?>
  </div>
<?php endforeach; ?>
