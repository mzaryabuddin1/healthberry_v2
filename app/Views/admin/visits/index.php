<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $st = ['pending_approval', 'planned', 'checked_in', 'completed', 'missed', 'cancelled', 'rejected']; ?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($g['from'] ?? '') ?>"></div>
    <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($g['to'] ?? '') ?>"></div>
    <div class="hb-field"><label>User</label><select class="hb-select" name="user"><option value="">All</option>
      <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= ($g['user'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Status</label><select class="hb-select" name="status"><option value="">All</option>
      <?php foreach ($st as $s): ?><option value="<?= $s ?>" <?= ($g['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select></div>
    <label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" name="exception" value="1" <?= ! empty($g['exception']) ? 'checked' : '' ?>> GPS exceptions</label>
    <button class="hb-btn hb-btn-outline">Filter</button>
  </form>
  <div class="hb-actions">
    <?php if ($me['role'] === 'manager'): ?>
      <a class="hb-btn hb-btn-primary" href="<?= site_url('field/plan') ?>"><i data-lucide="calendar" class="h-4 w-4"></i> Plan my own visits</a>
      <a class="hb-btn hb-btn-outline" href="<?= site_url('field/doctors') ?>"><i data-lucide="phone" class="h-4 w-4"></i> Call a doctor</a>
    <?php endif; ?>
    <a class="hb-btn hb-btn-outline" href="<?= site_url('admin/visits/copy') ?>"><i data-lucide="copy" class="h-4 w-4"></i> Copy plan to another user</a>
    <a class="hb-btn <?= $me['role'] === 'manager' ? 'hb-btn-outline' : 'hb-btn-primary' ?>" href="<?= site_url('admin/visits/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> Plan visits</a>
  </div>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Date</th><th>User</th><th>Doctor / Chemist</th><th>Window</th><th>Status</th><th>Check-in</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= esc(date('D, d M', strtotime($r['visit_date']))) ?></td>
      <td><?= esc($r['user_name']) ?><?= $r['is_self_plan'] ? ' <span class="hb-badge hb-badge-ink">self</span>' : '' ?></td>
      <td><?= esc($r['doctor_name'] ?? $r['chemist_name'] ?? '-') ?> <span class="hb-sub">(<?= $r['target_type'] ?>)</span></td>
      <td><?= $r['window_start'] ? esc(substr($r['window_start'], 0, 5) . '-' . substr((string) $r['window_end'], 0, 5)) : '-' ?></td>
      <td><?= status_badge($r['status']) ?><?php if ($r['with_manager']): ?> <span class="hb-badge hb-badge-ink">With manager</span><?php endif; ?><?php if ($r['exception_status'] === 'pending'): ?> <span class="hb-badge hb-badge-warning">GPS exception</span><?php endif; ?>
        <?php if ($r['reject_reason']): ?><div class="hb-error"><?= esc($r['reject_reason']) ?></div><?php endif; ?></td>
      <td><?php if ($r['checkin_at']): ?><?= esc(date('d M H:i', strtotime($r['checkin_at']))) ?><div class="hb-sub"><?= round((float) $r['distance_m']) ?> m away</div>
        <?php foreach (['photo_nameplate', 'photo_clinic'] as $ph): if ($r[$ph]): ?><a target="_blank" href="<?= base_url($r[$ph]) ?>" style="color:var(--hb-primary);font-size:12px"><?= $ph === 'photo_nameplate' ? 'Nameplate' : 'Clinic' ?></a> <?php endif; endforeach; ?>
        <?php else: ?>-<?php endif; ?>
        <?php if ($r['exception_reason']): ?><div class="hb-sub">Reason: <?= esc($r['exception_reason']) ?></div><?php endif; ?></td>
      <td><div class="hb-actions">
        <?php if ($r['status'] === 'pending_approval' && $me['role'] === 'super_admin'): ?>
          <form method="post" data-confirm="Approve this visit?" action="<?= site_url("admin/visits/{$r['id']}/approve") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary hb-btn-sm">Approve</button></form>
          <form method="post" data-confirm="Reject this visit?" action="<?= site_url("admin/visits/{$r['id']}/reject") ?>"><?= csrf_field() ?><input class="hb-input" name="reason" placeholder="Reason" required style="min-height:32px;width:110px"><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button></form>
        <?php endif; ?>
        <?php if ($r['exception_status'] === 'pending'): ?>
          <form method="post" data-confirm="Accept this punch exception?" action="<?= site_url("admin/visits/{$r['id']}/exc-approve") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary hb-btn-sm">Accept punch</button></form>
          <form method="post" data-confirm="Reject this punch exception?" action="<?= site_url("admin/visits/{$r['id']}/exc-reject") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button></form>
        <?php endif; ?>
        <?php if (in_array($r['status'], ['planned', 'pending_approval'], true)): ?>
          <form method="post" data-confirm="Cancel this visit?" action="<?= site_url("admin/visits/{$r['id']}/cancel") ?>"><?= csrf_field() ?><input class="hb-input" name="reason" placeholder="Cancel reason" required style="min-height:32px;width:120px"><button class="hb-btn hb-btn-outline hb-btn-sm">Cancel</button></form>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No visits for these filters.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
