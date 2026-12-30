<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$present  = count(array_filter($rows, static fn ($r) => $r['status'] === 'present'));
$total    = count($rows);
$onLeave  = count(array_filter($rows, static fn ($r) => ! $r['status'] && isset($leave[(int) $r['id']])));
$canMark  = $me['role'] === 'super_admin';
?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>Date</label><input class="hb-input" type="date" name="date" value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="hb-field"><label>Team</label><select class="hb-select" name="team"><option value="">All teams</option><?php foreach ($teams as $t): ?><option value="<?= $t['id'] ?>" <?= (int) $team === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>User</label><select class="hb-select" name="user"><option value="">All users</option><?php foreach ($people as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $userId === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Status</label><select class="hb-select" name="status"><option value="">All statuses</option><option value="present" <?= $status === 'present' ? 'selected' : '' ?>>Present</option><option value="absent" <?= $status === 'absent' ? 'selected' : '' ?>>Absent</option><option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Target not reached</option><option value="leave" <?= $status === 'leave' ? 'selected' : '' ?>>On leave</option></select></div>
    <button class="hb-btn hb-btn-outline">Show</button>
  </form>
  <div class="hb-sub"><b><?= $present ?></b> of <b><?= $total ?></b> present<?= $onLeave ? ' · <b>' . $onLeave . '</b> on leave' : '' ?><?= $holiday ? ' · <b>Holiday:</b> ' . esc($holiday) : ($off ? ' · weekly off' : '') ?></div>
</div>
<div class="hb-sub" style="margin-bottom:10px">A person is marked present when they reach their daily doctor-call target. The target is set on the user's profile.</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Person</th><th>Team</th><th>Doctor calls</th><th>Status</th><th>Marked</th><th>Sign-in photos</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $uid = (int) $r['id']; $done = $calls[$uid] ?? 0; ?>
    <tr>
      <td><b><?= esc($r['name']) ?></b><div class="hb-sub"><?= esc(role_label($r['role'])) ?></div></td>
      <td><?= esc($r['team_name'] ?? '—') ?></td>
      <td><b><?= $done ?></b> / <?= (int) $r['daily_call_target'] ?></td>
      <td><?php if ($r['status'] === 'present'): ?><span class="hb-badge hb-badge-success">Present</span><?php elseif ($r['status'] === 'absent'): ?><span class="hb-badge hb-badge-danger">Absent</span><?php elseif (isset($leave[$uid])): ?><span class="hb-badge hb-badge-warning">On leave · <?= esc(\App\Libraries\Leaves::label($leave[$uid])) ?></span><?php elseif ($holiday): ?><span class="hb-badge hb-badge-ink">Holiday</span><?php elseif ($off): ?><span class="hb-badge hb-badge-ink">Off</span><?php else: ?><span class="hb-badge hb-badge-danger"><?= $date < date('Y-m-d') ? 'Absent' : 'Target not reached' ?></span><?php endif; ?></td>
      <td><?php if ($r['status']): ?><?= $r['source'] === 'admin' ? 'By ' . esc($r['marker'] ?? 'admin') : esc(date('H:i', strtotime($r['marked_at']))) . ($r['source'] === 'location' ? ' <span class="hb-sub">at team point</span>' : '') ?><?php if ($r['note']): ?><div class="hb-sub"><?= esc($r['note']) ?></div><?php endif; ?><?php else: ?>—<?php endif; ?></td>
      <td><?php foreach ($photos[$uid] ?? [] as $ph): $at = date('d M H:i', strtotime($ph['created_at'])); ?><a href="<?= base_url($ph['photo']) ?>" target="_blank" rel="noopener" title="Signed in at <?= esc($at) ?>"><img src="<?= base_url($ph['photo']) ?>" alt="Sign-in <?= esc($at) ?>" class="hb-thumb" loading="lazy"></a> <?php endforeach; ?><?= empty($photos[$uid]) ? '—' : '' ?></td>
      <td><div class="hb-actions">
        <?php if ($canMark): ?>
          <form method="post" action="<?= site_url('admin/attendance/mark') ?>" style="display:flex;gap:6px;flex-wrap:wrap"><?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= $uid ?>"><input type="hidden" name="date" value="<?= esc($date) ?>">
            <input class="hb-input" name="note" placeholder="Note (optional)" maxlength="255" style="width:130px">
            <button class="hb-btn hb-btn-outline hb-btn-sm" name="status" value="present">Present</button>
            <button class="hb-btn hb-btn-outline hb-btn-sm" name="status" value="absent">Absent</button>
            <?php if ($r['source'] === 'admin'): ?><button class="hb-btn hb-btn-outline hb-btn-sm" name="status" value="auto">Auto</button><?php endif; ?>
          </form>
        <?php endif; ?>
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $uid . '/dashboard') ?>">Progress</a>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No field users or managers match this filter.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
