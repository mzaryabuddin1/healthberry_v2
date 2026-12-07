<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub">Deactivated users cannot sign in; their visits, invoices and approvals stay in history.</div>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/users/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New user</a>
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
      <td><?= $u['pending_approval'] ? '<span class="hb-badge hb-badge-warning">Pending approval</span>' : status_badge($u['is_active'] ? 'active' : 'inactive') ?></td>
      <td><div class="hb-actions">
        <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
        <?php if (in_array($u['role'], ['manager', 'field_user'], true)): ?>
        <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" data-route="<?= site_url('admin/users/' . $u['id'] . '/route') ?>" data-name="<?= esc($u['name'], 'attr') ?>">Visit route</button>
        <?php endif; ?>
        <?php if ($u['pending_approval'] && has_role('super_admin')): ?>
        <form method="post" data-confirm="Approve and activate <?= esc($u['name'], 'attr') ?>?" action="<?= site_url('admin/users/' . $u['id'] . '/approve') ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary hb-btn-sm">Approve</button></form>
        <form method="post" data-confirm="Do not approve this user? The account stays inactive." action="<?= site_url('admin/users/' . $u['id'] . '/reject') ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button></form>
        <?php elseif ((int) $u['id'] !== current_user()['id'] && ! $u['pending_approval']): ?>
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

<dialog id="routeDlg" class="hb-routedlg" data-today="<?= date('Y-m-d') ?>">
  <div class="hb-routedlg-head">
    <h2 id="routeTitle">Visit route</h2>
    <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" data-close>Close</button>
  </div>
  <div class="hb-routedlg-bar">
    <label>Date <input type="date" id="routeDate" class="hb-input" max="<?= date('Y-m-d') ?>"></label>
    <span class="hb-sub" id="routeStatus"></span>
  </div>
  <div id="routeMap" class="hb-routemap"></div>
  <ol id="routeList" class="hb-routelist"></ol>
</dialog>
<?= $this->endSection() ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-route.js') ?>"></script>
<?= $this->endSection() ?>
