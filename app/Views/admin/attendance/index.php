<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$present = count(array_filter($rows, static fn ($r) => $r['marked_at']));
$total   = count($rows);
$onLeave = count(array_filter($rows, static fn ($r) => ! $r['marked_at'] && isset($leave[(int) $r['id']])));
?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>Date</label><input class="hb-input" type="date" name="date" value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="hb-field"><label>Team</label><select class="hb-select" name="team"><option value="">All teams</option><?php foreach ($teams as $t): ?><option value="<?= $t['id'] ?>" <?= (int) $team === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option><?php endforeach; ?></select></div>
    <button class="hb-btn hb-btn-outline">Show</button>
  </form>
  <div class="hb-sub"><b><?= $present ?></b> of <b><?= $total ?></b> present<?= $onLeave ? ' · <b>' . $onLeave . '</b> on leave' : '' ?><?= $holiday ? ' · <b>Holiday:</b> ' . esc($holiday) : ($off ? ' · weekly off' : '') ?></div>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Person</th><th>Team</th><th>Status</th><th>Marked at</th><th>From team point</th><th>Selfie</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= esc($r['name']) ?></b><div class="hb-sub"><?= esc(role_label($r['role'])) ?></div></td>
      <td><?= esc($r['team_name'] ?? '—') ?></td>
      <td><?php if ($r['marked_at']): ?><span class="hb-badge hb-badge-success">Present</span><?php elseif (isset($leave[(int) $r['id']])): ?><span class="hb-badge hb-badge-warning">On leave · <?= esc(\App\Libraries\Leaves::label($leave[(int) $r['id']])) ?></span><?php elseif ($holiday): ?><span class="hb-badge hb-badge-ink">Holiday</span><?php elseif ($off): ?><span class="hb-badge hb-badge-ink">Off</span><?php else: ?><span class="hb-badge hb-badge-danger"><?= $date < date('Y-m-d') ? 'Absent' : 'Not in yet' ?></span><?php endif; ?></td>
      <td><?= $r['marked_at'] ? esc(date('H:i', strtotime($r['marked_at']))) . ($r['synced_at'] && abs(strtotime($r['synced_at']) - strtotime($r['marked_at'])) > 300 ? ' <span class="hb-sub" title="Captured offline, uploaded ' . esc(date('d M H:i', strtotime($r['synced_at']))) . '">(offline)</span>' : '') : '—' ?></td>
      <td><?= $r['distance_m'] !== null ? round((float) $r['distance_m']) . ' m' : '—' ?></td>
      <td><?php if ($r['photo']): ?><a href="<?= base_url($r['photo']) ?>" target="_blank" rel="noopener"><img src="<?= base_url($r['photo']) ?>" alt="Selfie" class="hb-thumb" loading="lazy"></a><?php else: ?>—<?php endif; ?></td>
      <td><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $r['id'] . '/dashboard') ?>">Progress</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No field users or managers match this filter.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
