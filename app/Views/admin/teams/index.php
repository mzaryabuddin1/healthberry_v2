<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub">A user belongs to one team. Each team has an attendance point on the map and a radius: members mark attendance there once a day with a selfie. Without an attendance point (or a team) a user cannot mark attendance.
    <?php if ($unassigned): ?><b><?= (int) $unassigned ?></b> active field user(s)/manager(s) are not in any team yet.<?php endif; ?></div>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/teams/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New team</a>
</div>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Team</th><th>Manager</th><th>Field users</th><th>Attendance point</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($teams as $t): ?>
    <tr>
      <td><b><?= esc($t['name']) ?></b></td>
      <td><?= esc($t['manager_name'] ?? '-') ?></td>
      <td><?= (int) $t['members'] ?></td>
      <td><?php if ($t['lat'] !== null): ?><span class="hb-badge hb-badge-success">Set</span> <span class="hb-sub"><?= (int) $t['radius_m'] ?> m radius<?= $t['location_label'] ? ' · ' . esc($t['location_label']) : '' ?></span>
          <?php else: ?><span class="hb-badge hb-badge-warning">Not set</span><?php endif; ?></td>
      <td><?= status_badge($t['is_active'] ? 'active' : 'inactive') ?></td>
      <td><div class="hb-actions">
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/teams/' . $t['id'] . '/edit') ?>">Edit</a>
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/attendance?team=' . $t['id']) ?>">Attendance</a>
        <form method="post" data-confirm="Delete this team? Members become unassigned. Past attendance is kept." action="<?= site_url('admin/teams/' . $t['id'] . '/delete') ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm">Delete</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $teams): ?><tr><td colspan="6" class="hb-empty">No teams yet. Create one to start location-based attendance.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
