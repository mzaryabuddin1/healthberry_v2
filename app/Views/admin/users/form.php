<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $v = fn ($k, $d = '') => old($k, $u[$k] ?? $d); ?>
<form class="hb-card" method="post" enctype="multipart/form-data" action="<?= site_url($u ? 'admin/users/' . $u['id'] : 'admin/users') ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Full name <span class="req">*</span></label><input class="hb-input" name="name" value="<?= esc($v('name')) ?>" required></div>
    <div class="hb-field"><label>Login ID <span class="req">*</span></label><input class="hb-input" name="login_id" value="<?= esc($v('login_id')) ?>" required autocapitalize="none"></div>
    <div class="hb-field"><label>Mobile</label><input class="hb-input" name="mobile" value="<?= esc($v('mobile')) ?>"></div>
    <div class="hb-field"><label>Email</label><input class="hb-input" type="email" name="email" value="<?= esc($v('email')) ?>"></div>
    <div class="hb-field"><label>City</label>
      <select class="hb-select" name="city">
        <option value="">Select city</option>
        <?php $curCity = (string) $v('city'); $cityFound = false; ?>
        <?php foreach (city_options() as $prov => $cs): ?><optgroup label="<?= esc($prov) ?>"><?php foreach ($cs as $cn): if ($cn === $curCity) $cityFound = true; ?><option value="<?= esc($cn) ?>" <?= $cn === $curCity ? 'selected' : '' ?>><?= esc($cn) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
        <?php if ($curCity !== '' && ! $cityFound): ?><option value="<?= esc($curCity) ?>" selected><?= esc($curCity) ?></option><?php endif; ?>
      </select>
      <div class="hb-sub">Used to filter reports for this city.</div>
    </div>
    <?php if ($me['role'] === 'super_admin'): ?>
    <div class="hb-field"><label>Role</label>
      <select class="hb-select" name="role">
        <?php foreach (HB_ROLES as $k => $l): ?><option value="<?= $k ?>" <?= $v('role', 'field_user') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
      </select></div>
    <div class="hb-field"><label>Manager (for Field Users)</label>
      <select class="hb-select" name="manager_id"><option value="">-</option>
        <?php foreach ($managers as $m): ?><option value="<?= $m['id'] ?>" <?= (string) $v('manager_id') === (string) $m['id'] ? 'selected' : '' ?>><?= esc($m['name']) ?></option><?php endforeach; ?>
      </select></div>
    <?php endif; ?>
    <div class="hb-field"><label><?= $u ? 'New password (leave blank to keep)' : 'Password <span class="req">*</span>' ?></label><input class="hb-input" type="password" name="password" <?= $u ? '' : 'required' ?> autocomplete="new-password"></div>
    <?php if ($me['role'] === 'super_admin'): ?>
    <div class="hb-field"><label>Status</label>
      <label style="display:flex;gap:8px;align-items:center;font-weight:500;min-height:42px"><input type="checkbox" name="is_active" value="1" <?= ($u['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
      <?php if ($u && ($u['approval_status'] ?? 'live') !== 'live'): ?><div class="hb-sub">Checking Active and saving approves this request.</div><?php endif; ?>
    </div>
    <?php elseif (! $u): ?>
    <div class="hb-field" style="grid-column:1/-1"><div class="hb-flash hb-flash-success" style="margin:0">This person cannot sign in until Super Admin approves the request. You will get a notification when they decide.</div></div>
    <?php endif; ?>
    <div class="hb-field" style="grid-column:1/-1"><label>Photo</label>
      <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <?php if ($u): ?><?= user_avatar($u, 'width:64px;height:64px;margin:0;flex:none;font-size:22px') ?><?php endif; ?>
        <input class="hb-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo style="flex:1;min-width:220px">
        <?php if (! empty($u['photo'])): ?><label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="remove_photo" value="1"> Remove photo</label><?php endif; ?>
      </div>
      <div class="hb-sub">Shown on the team dashboard and progress pages. JPG, PNG or WebP.</div>
    </div>
  </div>
  <div class="hb-actions"><button class="hb-btn hb-btn-primary"><?= ($me['role'] === 'manager' && ! $u) ? 'Send for approval' : 'Save user' ?></button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/users') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
