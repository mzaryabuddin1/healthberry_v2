<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub">Deactivated users cannot sign in; their visits, invoices and approvals stay in history.</div>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/users/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New user</a>
</div>
<?php $filtered = array_filter($f, static fn ($v) => $v !== '') !== []; ?>
<?php
$query     = array_filter($f, static fn ($v) => $v !== '');
$sortQuery = $sort === '' ? [] : ['sort' => $sort, 'dir' => $dir];
// Column heading that sorts by it; a second click reverses. Sorting returns to page 1.
$th = static function (string $key, string $label) use ($query, $sort, $dir) {
    $on   = $sort === $key;
    $next = $on ? ($dir === 'asc' ? 'desc' : 'asc') : ($key === 'created' ? 'desc' : 'asc');
    $url  = site_url('admin/users') . '?' . http_build_query($query + ['sort' => $key, 'dir' => $next]);

    return '<th' . ($on ? ' aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a class="hb-sort' . ($on ? ' on' : '') . '" href="' . esc($url, 'attr') . '">'
        . $label . ' <span aria-hidden="true">' . ($on ? ($dir === 'asc' ? '▲' : '▼') : '↕') . '</span></a></th>';
};
?>
<form class="hb-filters" method="get" style="margin-bottom:16px">
  <?php foreach ($sortQuery as $k => $val): ?><input type="hidden" name="<?= $k ?>" value="<?= esc($val, 'attr') ?>"><?php endforeach; ?>
  <div class="hb-field"><input class="hb-input" type="search" name="q" aria-label="Search users" placeholder="Name, login ID, email or mobile" value="<?= esc($f['q'], 'attr') ?>" style="min-width:260px"></div>
  <?php if (has_role('super_admin')): ?>
  <div class="hb-field"><select class="hb-select" name="role" aria-label="Role" onchange="this.form.submit()">
    <option value="">All roles</option>
    <?php foreach (['super_admin', 'manager', 'field_user', 'sales_user'] as $r): ?><option value="<?= $r ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= esc(role_label($r)) ?></option><?php endforeach; ?>
  </select></div>
  <?php endif; ?>
  <div class="hb-field"><select class="hb-select" name="team" aria-label="Team" onchange="this.form.submit()">
    <option value="">All teams</option>
    <?php foreach ($teams as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $f['team'] === (string) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="hb-field"><select class="hb-select" name="city" aria-label="City" onchange="this.form.submit()">
    <option value="">All cities</option>
    <?php foreach ($cities as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $f['city'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
  </select></div>
  <div class="hb-field"><select class="hb-select" name="status" aria-label="Status" onchange="this.form.submit()">
    <option value="">All statuses</option>
    <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'pending' => 'Pending approval'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
  </select></div>
  <button class="hb-btn hb-btn-outline">Filter</button>
  <?php if ($filtered): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/users') ?>">Clear</a><?php endif; ?>
</form>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?= $th('name', 'Name') . $th('login_id', 'Login ID') . $th('role', 'Role') . $th('team', 'Team') . $th('manager', 'Manager') . $th('city', 'City') ?><th>Mobile</th><?= $th('status', 'Status') . $th('created', 'Created') ?><th>Action</th></tr></thead>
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
      <td style="white-space:nowrap"><?= $u['created_at'] ? esc(date('d M Y', strtotime($u['created_at']))) : '-' ?></td>
      <td>
        <div class="hb-actmenu">
          <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" data-actmenu aria-haspopup="true" aria-expanded="false">Action</button>
          <div class="hb-actmenu-list" hidden>
            <a href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
            <?php if (has_role('super_admin') && (int) $u['id'] !== current_user()['id'] && $u['is_active'] && ! $u['pending_approval']): ?>
            <form method="post" data-confirm="Login as <?= esc($u['name'], 'attr') ?>? You will see the app as this user." action="<?= site_url('admin/users/' . $u['id'] . '/login-as') ?>"><?= csrf_field() ?><button type="submit">Login as</button></form>
            <?php endif; ?>
            <?php if (in_array($u['role'], ['manager', 'field_user'], true)): ?>
            <button type="button" data-route="<?= site_url('admin/users/' . $u['id'] . '/route') ?>" data-name="<?= esc($u['name'], 'attr') ?>">Visit route</button>
            <?php endif; ?>
            <?php if ($u['pending_approval'] && has_role('super_admin')): ?>
            <form method="post" data-confirm="Approve and activate <?= esc($u['name'], 'attr') ?>?" action="<?= site_url('admin/users/' . $u['id'] . '/approve') ?>"><?= csrf_field() ?><button type="submit">Approve</button></form>
            <form method="post" data-confirm="Do not approve this user? The account stays inactive." action="<?= site_url('admin/users/' . $u['id'] . '/reject') ?>"><?= csrf_field() ?><button type="submit" class="is-danger">Reject</button></form>
            <?php elseif ((int) $u['id'] !== current_user()['id'] && ! $u['pending_approval']): ?>
            <form method="post" data-confirm="<?= $u['is_active'] ? 'Deactivate this user? They will not be able to sign in.' : 'Activate this user?' ?>" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?>
              <button type="submit" class="<?= $u['is_active'] ? 'is-danger' : '' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $users): ?><tr><td colspan="10" class="hb-empty"><?= $filtered ? 'No users match these filters.' : 'No users yet.' ?></td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= view('admin/partials/pager', ['base' => site_url('admin/users'), 'query' => $query + $sortQuery, 'page' => $page, 'pages' => $pages, 'total' => $total, 'perPage' => $perPage]) ?>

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
<script src="<?= asset_v('assets/js/hb-actmenu.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-route.js') ?>"></script>
<?= $this->endSection() ?>
