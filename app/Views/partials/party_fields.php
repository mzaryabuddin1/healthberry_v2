<?php
/**
 * Shared Doctor/Chemist fields + Leaflet map.
 * Expects: $fields, $c (config), $ui ('hb' admin | 'hbf' field app), optional $row (existing record).
 */
$ui   = $ui ?? 'hb';
$row  = $row ?? null;
$mob  = $ui === 'hbf';
$val  = static fn (string $k) => old($k, $row[$k] ?? '');
$req  = '<span class="req" title="Required">*</span>';
$photoLabels = ['nameplate_photo' => 'Nameplate photo', 'clinic_photo' => 'Clinic photo', 'shop_photo' => 'Shop photo'];
$photoRequired = $mob;   // on site: camera photos are mandatory for Field Users
$isChemist = ($c['table'] ?? '') === 'chemists';
?>
<p class="<?= $mob ? 'hbf-note ok' : 'hb-form-note' ?>" style="<?= $mob ? 'margin-bottom:12px' : 'background:#e6f6ec;color:#17703b;padding:10px 12px;border-radius:10px' ?>">
  <?= $isChemist
    ? 'Street chemist. This shop stands on its own. Street sales use this chemist and do not need a doctor.'
    : 'Doctor record. Pick a chemist below if this doctor works with a shop. Doctor sales stay on this doctor.' ?>
</p>
<?php if (! $isChemist):
    $chemists = db_connect()->table('chemists')->select('id, shop_name, area, city')->whereNotIn('status', ['rejected', 'inactive'])->orderBy('shop_name')->get()->getResultArray();
    $chemistId = (string) old('chemist_id', $row['chemist_id'] ?? '');
?>
<div class="<?= $ui ?>-field" style="margin-bottom:14px">
  <label for="f_chemist_id">Chemist</label>
  <select class="<?= $ui ?>-select" id="f_chemist_id" name="chemist_id">
    <option value="">No chemist</option>
    <?php foreach ($chemists as $ch): ?>
      <option value="<?= $ch['id'] ?>" <?= $chemistId === (string) $ch['id'] ? 'selected' : '' ?>><?= esc($ch['shop_name']) ?><?= $ch['area'] ? ' · ' . esc($ch['area']) : '' ?><?= $ch['city'] ? ' · ' . esc($ch['city']) : '' ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (! $chemists): ?><div class="<?= $mob ? 'hbf-muted' : 'hb-sub' ?>">No chemist yet. Add a street chemist first, then link it here.</div><?php endif; ?>
</div>
<?php endif; ?>
<div class="<?= $mob ? '' : 'hb-form-grid' ?>">
  <?php foreach ($fields as $fd): [$name, $label, $type, $required] = $fd; $opts = $fd[4] ?? []; ?>
    <?php $wide = in_array($type, ['textarea', 'days', 'pills'], true); ?>
    <div class="<?= $ui ?>-field" <?= (! $mob && $wide) ? 'style="grid-column:1/-1"' : '' ?>>
      <label for="f_<?= $name ?>"><?= esc($label) ?> <?= $required ? $req : '' ?></label>
      <?php if ($type === 'textarea'): ?>
        <textarea class="<?= $ui ?>-textarea" id="f_<?= $name ?>" name="<?= $name ?>" rows="2" <?= $required ? 'required' : '' ?>><?= esc($val($name)) ?></textarea>
      <?php elseif ($type === 'days'): $sel = array_filter(explode(',', (string) $val($name))); ?>
        <div class="hb-days">
          <?php foreach (\App\Libraries\PartySpec::DAYS as $d): ?>
            <label class="hb-day"><input type="checkbox" name="<?= $name ?>[]" value="<?= $d ?>" <?= in_array($d, $sel, true) ? 'checked' : '' ?>><span><?= $d ?></span></label>
          <?php endforeach; ?>
        </div>
      <?php elseif ($type === 'pills'): $tags = array_filter(array_map('trim', explode(',', (string) $val($name)))); ?>
        <div class="hb-pills" data-pills>
          <div class="hb-pills-box"><?php foreach ($tags as $t): ?><span class="hb-pill"><?= esc($t) ?><button type="button" aria-label="Remove">&times;</button></span><?php endforeach; ?><input id="f_<?= $name ?>" type="text" class="hb-pills-input" list="dl_<?= $name ?>" placeholder="Type and press comma or Enter" autocomplete="off"></div>
          <input type="hidden" name="<?= $name ?>" value="<?= esc(implode(',', $tags)) ?>">
          <datalist id="dl_<?= $name ?>"><?php foreach ($opts as $o): ?><option value="<?= esc($o) ?>"><?php endforeach; ?></datalist>
        </div>
      <?php elseif ($type === 'city'): $cur = (string) $val($name); $found = false; ?>
        <select class="<?= $ui ?>-select" id="f_<?= $name ?>" name="<?= $name ?>" <?= $required ? 'required' : '' ?>>
          <option value="">Select city</option>
          <?php foreach (city_options() as $prov => $cs): ?><optgroup label="<?= esc($prov) ?>"><?php foreach ($cs as $cn): if ($cn === $cur) $found = true; ?><option value="<?= esc($cn) ?>" <?= $cn === $cur ? 'selected' : '' ?>><?= esc($cn) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
          <?php if ($cur !== '' && ! $found): ?><option value="<?= esc($cur) ?>" selected><?= esc($cur) ?></option><?php endif; ?>
        </select>
      <?php elseif ($type === 'datalist'): ?>
        <input class="<?= $ui ?>-input" id="f_<?= $name ?>" name="<?= $name ?>" list="dl_<?= $name ?>" value="<?= esc($val($name)) ?>" <?= $required ? 'required' : '' ?> autocomplete="off" placeholder="Select or type">
        <datalist id="dl_<?= $name ?>"><?php foreach ($opts as $o): ?><option value="<?= esc($o) ?>"><?php endforeach; ?></datalist>
      <?php else: ?>
        <input class="<?= $ui ?>-input" id="f_<?= $name ?>" name="<?= $name ?>" type="<?= $type === 'tel' ? 'tel' : $type ?>"
          value="<?= esc($type === 'time' ? substr((string) $val($name), 0, 5) : $val($name)) ?>" <?= $required ? 'required' : '' ?>
          <?= $type === 'number' ? 'min="0" max="79"' : '' ?>>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php if (($c['table'] ?? '') === 'doctors'):
    $allProducts = db_connect()->table('products')->select('id, name, strength, pack')->where('is_active', 1)->orderBy('name')->get()->getResultArray();
    $chosen = old('product_ids');
    if ($chosen === null) {
        $chosen = ! empty($row['id']) ? array_column(db_connect()->table('doctor_products')->select('product_id')->where('doctor_id', $row['id'])->get()->getResultArray(), 'product_id') : [];
    }
    $chosen = array_map('strval', (array) $chosen);
?>
<div class="<?= $ui ?>-field" style="margin-top:14px">
  <label>Products to promote to this doctor <span class="hb-sub" style="font-weight:400">(optional)</span></label>
  <?php if ($allProducts): ?>
  <input type="search" class="<?= $ui ?>-input" id="prod_filter" placeholder="Filter products..." autocomplete="off" style="margin-bottom:8px">
  <div class="hb-chips-pick" id="prodPick">
    <?php foreach ($allProducts as $pr): ?>
      <label class="hb-chip-opt" data-name="<?= esc(mb_strtolower($pr['name'])) ?>"><input type="checkbox" name="product_ids[]" value="<?= $pr['id'] ?>" <?= in_array((string) $pr['id'], $chosen, true) ? 'checked' : '' ?>><span><?= esc($pr['name']) ?><?= $pr['strength'] && $pr['strength'] !== '-' ? ' <small>' . esc($pr['strength']) . '</small>' : '' ?></span></label>
    <?php endforeach; ?>
  </div>
  <?php else: ?><div class="hb-sub">No active products yet.</div><?php endif; ?>
</div>
<?php endif; ?>

<?php $ringM = ($c['table'] ?? '') === 'doctors' ? (int) setting_val('geofence_radius_m', 150) : 0; // check-in radius ring: doctors only ?>
<div class="hb-mapbox">
  <label class="hb-maplabel">Location on map <?= $req ?></label>
  <div class="hb-map-tools">
    <input type="search" class="<?= $ui ?>-input" id="map_search" placeholder="Search place or address..." autocomplete="off">
    <button type="button" class="<?= $mob ? 'hbf-btn sm' : 'hb-btn hb-btn-outline' ?>" id="map_search_btn">Search</button>
    <button type="button" class="<?= $mob ? 'hbf-btn sm alt' : 'hb-btn hb-btn-outline' ?>" id="map_locate_btn">Use my location</button>
  </div>
  <div id="map" class="hb-map" data-map data-lat="#lat" data-lng="#lng"<?= $ringM ? ' data-radius-m="' . $ringM . '"' : '' ?> data-icons="<?= base_url('assets/vendor/leaflet/images/') ?>" style="height:<?= $mob ? 280 : 380 ?>px"></div>
  <div class="hb-latlng">
    <div class="<?= $ui ?>-field"><label for="lat">Latitude <?= $req ?></label><input class="<?= $ui ?>-input" id="lat" name="lat" inputmode="decimal" value="<?= esc($val('lat')) ?>" required></div>
    <div class="<?= $ui ?>-field"><label for="lng">Longitude <?= $req ?></label><input class="<?= $ui ?>-input" id="lng" name="lng" inputmode="decimal" value="<?= esc($val('lng')) ?>" required></div>
  </div>
  <div class="hb-sub">Click anywhere on the map to place the pin, or drag the pin to adjust it. The check-in radius is measured from this point<?= $ringM ? ' (green circle, ' . $ringM . ' m)' : '' ?>.</div>
</div>

<div class="<?= $mob ? '' : 'hb-form-grid' ?>" style="margin-top:14px">
  <?php foreach ($c['photos'] as $ph): ?>
    <div class="<?= $ui ?>-field">
      <label for="f_<?= $ph ?>"><?= $photoLabels[$ph] ?> <?= $photoRequired ? $req : '' ?></label>
      <input class="<?= $ui ?>-input" id="f_<?= $ph ?>" type="file" name="<?= $ph ?>" accept="image/*" <?= $mob ? 'capture="environment"' : '' ?> <?= $photoRequired ? 'required' : '' ?>>
      <?php if (! empty($row[$ph])): ?><a href="<?= base_url($row[$ph]) ?>" target="_blank" class="hb-sub" style="color:var(--hb-primary)">Current photo</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<script>
(function () {
  document.querySelectorAll('[data-pills]').forEach(function (w) {
    var box = w.querySelector('.hb-pills-box'), input = w.querySelector('.hb-pills-input'), hid = w.querySelector('input[type=hidden]');
    function sync() { hid.value = Array.prototype.map.call(box.querySelectorAll('.hb-pill'), function (p) { return p.firstChild.textContent; }).join(','); }
    function add(t) {
      t = t.replace(/\s+/g, ' ').trim(); if (!t) return;
      var dup = Array.prototype.some.call(box.querySelectorAll('.hb-pill'), function (p) { return p.firstChild.textContent.toLowerCase() === t.toLowerCase(); });
      if (!dup) {
        var s = document.createElement('span'); s.className = 'hb-pill'; s.appendChild(document.createTextNode(t));
        var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Remove'); b.innerHTML = '&times;'; s.appendChild(b);
        box.insertBefore(s, input);
      }
      input.value = ''; sync();
    }
    box.addEventListener('click', function (e) {
      if (e.target.tagName === 'BUTTON') { e.target.parentNode.remove(); sync(); } else input.focus();
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(input.value); }
      else if (e.key === 'Backspace' && !input.value) { var l = box.querySelectorAll('.hb-pill'); if (l.length) { l[l.length - 1].remove(); sync(); } }
    });
    input.addEventListener('input', function () {
      if (input.value.indexOf(',') > -1) { var parts = input.value.split(','); parts.slice(0, -1).forEach(add); input.value = parts[parts.length - 1]; }
    });
    input.addEventListener('change', function () { add(input.value); });
    input.addEventListener('blur', function () { add(input.value); });
    sync();
  });
  var pf = document.getElementById('prod_filter');
  if (pf) pf.addEventListener('input', function () {
    var q = pf.value.toLowerCase().trim();
    document.querySelectorAll('#prodPick .hb-chip-opt').forEach(function (l) { l.style.display = !q || l.dataset.name.indexOf(q) > -1 ? '' : 'none'; });
  });
})();
</script>