<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub"><?php if (($me['role'] ?? '') === 'manager'): ?>New field users stay inactive until Super Admin approves them.<?php else: ?>Deactivated users cannot sign in; their visits, invoices and approvals stay in history.<?php endif; ?></div>
  <div class="hb-actions">
    <?php if (! empty($waiting)): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/users?approval=pending') ?>">Waiting for approval (<?= (int) $waiting ?>)</a><?php endif; ?>
    <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/users/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New user</a>
  </div>
</div>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Name</th><th>Login ID</th><th>Role</th><th>Team</th><th>Manager</th><th>City</th><th>Mobile</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><div style="display:flex;align-items:center;gap:10px"><?= user_avatar($u, 'width:36px;height:36px;margin:0;flex:none;font-size:13px') ?><div><a href="<?= site_url('admin/users/' . $u['id'] . '/dashboard') ?>" style="color:inherit"><b><?= esc($u['name']) ?></b></a><div class="hb-sub"><?= esc($u['email']) ?></div></div></div></td>
      <td><?= esc($u['login_id']) ?></td>
      <td><?= esc(role_label($u['role'])) ?></td>
      <td><?= esc($u['team_name'] ?? '-') ?></td>
      <td><?= esc($u['manager_name'] ?? '-') ?></td>
      <td><?= esc($u['city'] ?: '-') ?></td>
      <td><?= esc($u['mobile']) ?></td>
      <td><?php $ap = $u['approval_status'] ?? 'live'; ?>
        <?php if ($ap === 'pending'): ?><span class="hb-badge hb-badge-warning">Waiting for admin</span>
        <?php elseif ($ap === 'rejected'): ?><span class="hb-badge hb-badge-danger">Rejected</span><?php if ($u['reject_reason']): ?><div class="hb-error"><?= esc($u['reject_reason']) ?></div><?php endif; ?>
        <?php else: ?><?= status_badge($u['is_active'] ? 'active' : 'inactive') ?><?php endif; ?></td>
      <td><div class="hb-actions">
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
        <?php if ($ap !== 'live' && has_role('super_admin')): ?>
          <form method="post" data-confirm="Approve this user? They will be able to sign in." action="<?= site_url('admin/users/' . $u['id'] . '/approve') ?>"><?= csrf_field() ?>
            <button class="hb-btn hb-btn-primary hb-btn-sm">Approve</button>
          </form>
          <?php if ($ap === 'pending'): ?>
          <form method="post" data-confirm="Reject this user request?" action="<?= site_url('admin/users/' . $u['id'] . '/reject') ?>"><?= csrf_field() ?>
            <input class="hb-input" name="reason" placeholder="Reason" required style="min-height:32px;width:120px"><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button>
          </form>
          <?php endif; ?>
        <?php elseif ($ap === 'live' && (int) $u['id'] !== current_user()['id'] && ($u['is_active'] || has_role('super_admin'))): ?>
        <form method="post" data-confirm="<?= $u['is_active'] ? 'Deactivate this user? They will not be able to sign in.' : 'Activate this user?' ?>" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?>
          <button class="hb-btn hb-btn-sm <?= $u['is_active'] ? 'hb-btn-outline' : 'hb-btn-primary' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
        </form>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $users): ?><tr><td colspan="9" class="hb-empty">No users yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
