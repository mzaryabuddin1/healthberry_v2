<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $me = current_user(); $stages = ['pending' => 'Waiting for approval', 'manager_review' => 'Manager review', 'super_admin_review' => 'Super Admin review', 'active' => 'Active', 'returned' => 'Returned', 'rejected' => 'Rejected', 'inactive' => 'Inactive']; ?>
<form class="hb-filters" method="get" style="margin-bottom:12px">
  <?= $list->hidden() ?>
  <?= $list->search($type === 'doctors' ? 'Name, clinic, area or contact' : 'Shop, owner, area or contact') ?>
  <?= $list->select('status', 'All statuses', $stages) ?>
  <?php if ($type === 'doctors'): ?><?= $list->select('activity', 'All activity', ['1' => 'Activity: Yes', '0' => 'Activity: No']) ?><?php endif; ?>
  <?= $list->select('city', 'All cities', $cities) ?>
  <?php if ($type === 'doctors'): ?><?= $list->select('specialty', 'All specialities', $specialties) ?><?php endif; ?>
  <?= $list->select('by', 'Requested by anyone', $requesters) ?>
  <?= $list->buttons() ?>
</form>
<div class="hb-toolbar">
  <?php if (! has_role('super_admin')): ?><div class="hb-sub"><?= $city !== '' ? 'Showing ' . esc($city) . ', and requests from your team.' : 'Showing requests from your team. Your account has no city.' ?></div><?php endif; ?>
  <div class="hb-actions">
  <?php if ($type === 'doctors' && has_role('super_admin')): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/doctors/merge') ?>"><i data-lucide="users" class="h-4 w-4"></i> Merge duplicates</a><?php endif; ?>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/' . $type . '/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> Add <?= esc($c['label']) ?></a>
  </div>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?= $list->th('name', $c['label']) . $list->th('area', 'Area') . $list->th('city', 'City') . $list->th('contact', 'Contact') . $list->th('requester', 'Requested by') . $list->th('status', 'Status') . $list->th('created', 'Added on') ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $stage = $r['status']; ?>
    <tr>
      <td><b><?= esc($r[$c['name']]) ?></b>
        <div class="hb-sub"><?= esc($r['specialty'] ?? $r['owner_name'] ?? '') ?><?= ! empty($r['other_specialities']) ? ', ' . esc($r['other_specialities']) : '' ?><?= ! empty($r['clinic_name']) ? ' · ' . esc($r['clinic_name']) : '' ?></div>
        <?php if (! empty($r['qualification'])): ?><div class="hb-sub"><?= esc($r['qualification']) ?><?= $r['experience_years'] ? ' · ' . (int) $r['experience_years'] . ' yrs' : '' ?></div><?php endif; ?>
        <?php
          $days = $r['clinic_days'] ?? $r['open_days'] ?? '';
          $t = [];
          foreach ([['morning_from', 'morning_to'], ['evening_from', 'evening_to'], ['open_from', 'open_to']] as [$a, $b]) {
              if (! empty($r[$a])) { $t[] = substr($r[$a], 0, 5) . '-' . substr((string) $r[$b], 0, 5); }
          }
        ?>
        <?php if ($days || $t): ?><div class="hb-sub"><?= esc($days) ?><?= $t ? ' · ' . esc(implode(' / ', $t)) : '' ?></div><?php endif; ?>
        <?php
          $extra = [];
          if (! empty($r['chemist_name'])) { $extra[] = 'Chemist: ' . $r['chemist_name']; }
          if (isset($r['patients_per_day'])) { $extra[] = $r['patients_per_day'] . ' patients/day'; }
        ?>
        <?php if ($extra): ?><div class="hb-sub"><?= esc(implode(' · ', $extra)) ?></div><?php endif; ?>
        <?php if ($r['return_reason']): ?><div class="hb-error">Reason: <?= esc($r['return_reason']) ?></div><?php endif; ?></td>
      <td><?= esc($r['area']) ?><?php if ($r['lat']): ?><div class="hb-sub"><a target="_blank" rel="noopener" href="https://maps.google.com/?q=<?= $r['lat'] ?>,<?= $r['lng'] ?>" style="color:var(--hb-primary)">Map pin</a></div><?php endif; ?></td>
      <td><?= esc($r['city'] ?: '-') ?></td>
      <td><?= esc($r['contact']) ?></td>
      <td><?= esc($r['requester'] ?? '-') ?></td>
      <td><?= status_badge($stage) ?>
        <?php if ($type === 'doctors'): ?><div class="hb-sub">Activity: <b><?= (int) ($r['activity'] ?? 1) ? 'Yes' : 'No' ?></b></div><?php endif; ?>
        <?php if ($stage === 'active' && ! empty($r['approver'])): ?><div class="hb-sub">Approved by <?= esc($r['approver']) ?><?= ($r['approver_role'] ?? '') === 'super_admin' && ($r['requester_role'] ?? '') === 'field_user' && empty($r['manager_by']) ? ' <span title="Super Admin approved before the manager">(Super Admin)</span>' : '' ?></div><?php endif; ?></td>
      <td style="white-space:nowrap"><?= $r['created_at'] ? esc(date('d M Y', strtotime($r['created_at']))) : '-' ?></td>
      <td>
        <a class="hb-btn hb-btn-outline hb-btn-sm" style="margin-bottom:6px" href="<?= site_url("admin/$type/{$r['id']}/edit") ?>">Edit</a>
        <?php
          $actManager = $me['role'] === 'manager' && $stage === 'manager_review';
          $actAdmin   = $me['role'] === 'super_admin' && in_array($stage, ['manager_review', 'super_admin_review'], true);
        ?>
        <?php if ($actManager || $actAdmin): ?>
          <form method="post" data-confirm="Approve this record?" action="<?= site_url("admin/$type/{$r['id']}/approve") ?>" class="hb-actions" style="margin-bottom:6px"><?= csrf_field() ?>
            <button class="hb-btn hb-btn-primary hb-btn-sm">Approve</button></form>
          <form method="post" class="hb-actions" onsubmit="this.action=this.dataset.base+this.querySelector('select').value" data-base="<?= site_url("admin/$type/{$r['id']}/") ?>"><?= csrf_field() ?>
            <select class="hb-select" style="min-height:32px;width:90px"><option value="return">Return</option><option value="reject">Reject</option></select>
            <input class="hb-input" name="reason" placeholder="Reason" style="min-height:32px;width:130px" required>
            <button class="hb-btn hb-btn-outline hb-btn-sm">Go</button></form>
        <?php elseif ($me['role'] === 'super_admin' && $stage === 'inactive'): ?>
          <form method="post" data-confirm="Reactivate this record?" action="<?= site_url("admin/$type/{$r['id']}/reactivate") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary hb-btn-sm">Reactivate</button></form>
        <?php elseif ($me['role'] === 'super_admin' && $stage === 'active'): ?>
          <form method="post" data-confirm="Deactivate this record? It will no longer be available for visits." action="<?= site_url("admin/$type/{$r['id']}/deactivate") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm">Deactivate</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="8" class="hb-empty">No <?= strtolower($c['title']) ?> found.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $list->pager() ?>
<?= $this->endSection() ?>
