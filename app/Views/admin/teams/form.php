<?= $this->extend('layouts/admin') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$id  = $team['id'] ?? null;
$v   = fn ($k, $d = '') => old($k, $team[$k] ?? $d);
$sel = array_map('strval', (array) old('members', $members));
$managers   = array_filter($users, fn ($u) => $u['role'] === 'manager' && $u['is_active']);
$fieldUsers = array_filter($users, fn ($u) => $u['role'] === 'field_user');
?>
<form class="hb-card" method="post" data-ajax novalidate action="<?= site_url('admin/teams' . ($id ? '/' . $id : '')) ?>">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Team name <span class="req">*</span></label><input class="hb-input" name="name" value="<?= esc($v('name')) ?>" required placeholder="e.g. Karachi South"></div>
    <div class="hb-field"><label>Team manager</label>
      <select class="hb-select" name="manager_id"><option value="">No manager</option>
        <?php foreach ($managers as $m): $other = $m['team_id'] && (int) $m['team_id'] !== (int) $id; ?>
          <option value="<?= $m['id'] ?>" <?= (string) $v('manager_id') === (string) $m['id'] ? 'selected' : '' ?> <?= $other ? 'disabled' : '' ?>><?= esc($m['name']) ?><?= $other ? ' (leads ' . esc($m['team_name']) . ')' : '' ?></option>
        <?php endforeach; ?></select></div>
    <div class="hb-field"><label>Attendance radius (metres) <span class="req">*</span></label><input class="hb-input" type="number" id="radius_m" name="radius_m" min="20" max="5000" value="<?= esc($v('radius_m', 100)) ?>" required></div>
    <div class="hb-field"><label>Point name</label><input class="hb-input" name="location_label" value="<?= esc($v('location_label')) ?>" placeholder="e.g. Head office gate"></div>
    <div class="hb-field"><label>Status</label>
      <label style="display:flex;gap:8px;align-items:center;font-weight:500;min-height:42px"><input type="checkbox" name="is_active" value="1" <?= ($team['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label></div>
  </div>

  <div class="hb-mapbox">
    <label class="hb-maplabel">Attendance point on map</label>
    <div class="hb-map-tools">
      <input type="search" class="hb-input" id="map_search" placeholder="Search place or address..." autocomplete="off">
      <button type="button" class="hb-btn hb-btn-outline" id="map_search_btn">Search</button>
      <button type="button" class="hb-btn hb-btn-outline" id="map_locate_btn">Use my location</button>
    </div>
    <div id="map" class="hb-map" data-map data-nolocate data-radius="#radius_m" data-lat="#lat" data-lng="#lng" data-icons="<?= base_url('assets/vendor/leaflet/images/') ?>" style="height:380px"></div>
    <div class="hb-latlng">
      <div class="hb-field"><label for="lat">Latitude</label><input class="hb-input" id="lat" name="lat" inputmode="decimal" value="<?= esc($v('lat')) ?>"></div>
      <div class="hb-field"><label for="lng">Longitude</label><input class="hb-input" id="lng" name="lng" inputmode="decimal" value="<?= esc($v('lng')) ?>"></div>
    </div>
    <div class="hb-sub">Click the map to place the point. The green circle is the area in which members can mark attendance. Leave empty to not enforce a location.</div>
  </div>

  <div class="hb-field" style="margin-top:16px">
    <label>Field users in this team <span class="hb-sub" style="font-weight:400">(a user can be in one team only)</span></label>
    <input type="search" class="hb-input" id="mem_filter" placeholder="Filter users..." autocomplete="off" style="margin-bottom:8px">
    <div class="hb-chips-pick" id="memPick">
      <?php foreach ($fieldUsers as $u): $other = $u['team_id'] && (int) $u['team_id'] !== (int) $id; ?>
        <label class="hb-chip-opt <?= $other ? 'is-off' : '' ?>" data-name="<?= esc(mb_strtolower($u['name'])) ?>">
          <input type="checkbox" name="members[]" value="<?= $u['id'] ?>" <?= in_array((string) $u['id'], $sel, true) ? 'checked' : '' ?> <?= $other ? 'disabled' : '' ?>>
          <span><?= esc($u['name']) ?><?= $other ? ' <small>in ' . esc($u['team_name']) . '</small>' : '' ?><?= $u['is_active'] ? '' : ' <small>inactive</small>' ?></span>
        </label>
      <?php endforeach; ?>
      <?php if (! $fieldUsers): ?><div class="hb-sub">No field users yet. Add users first.</div><?php endif; ?>
    </div>
  </div>

  <div class="hb-actions"><button class="hb-btn hb-btn-primary" type="submit">Save team</button><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/teams') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/hb-map.js') ?>"></script>
<script>
document.getElementById('mem_filter').addEventListener('input', function () {
  var q = this.value.toLowerCase().trim();
  document.querySelectorAll('#memPick .hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.name.indexOf(q) > -1 ? '' : 'none'; });
});
</script>
<?= $this->endSection() ?>
