<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub">Deactivated users cannot sign in; their visits, invoices and approvals stay in history.</div>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/users/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New user</a>
</div>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Name</th><th>Login ID</th><th>Role</th><th>Team</th><th>Manager</th><th>Mobile</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><div style="display:flex;align-items:center;gap:10px"><?= user_avatar($u, 'width:36px;height:36px;margin:0;flex:none;font-size:13px') ?><div><a href="<?= site_url('admin/users/' . $u['id'] . '/dashboard') ?>" style="color:inherit"><b><?= esc($u['name']) ?></b></a><div class="hb-sub"><?= esc($u['email']) ?></div></div></div></td>
      <td><?= esc($u['login_id']) ?></td>
      <td><?= esc(role_label($u['role'])) ?></td>
      <td><?= esc($u['team_name'] ?? '-') ?></td>
      <td><?= esc($u['manager_name'] ?? '-') ?></td>
      <td><?= esc($u['mobile']) ?></td>
      <td><?= status_badge($u['is_active'] ? 'active' : 'inactive') ?></td>
      <td><div class="hb-actions">
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
        <?php if ((int) $u['id'] !== current_user()['id']): ?>
        <form method="post" data-confirm="<?= $u['is_active'] ? 'Deactivate this user? They will not be able to sign in.' : 'Activate this user?' ?>" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?>
          <button class="hb-btn hb-btn-sm <?= $u['is_active'] ? 'hb-btn-outline' : 'hb-btn-primary' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
        </form>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $users): ?><tr><td colspan="8" class="hb-empty">No users yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
