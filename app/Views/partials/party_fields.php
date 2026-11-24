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
?>
<div class="<?= $mob ? '' : 'hb-form-grid' ?>">
  <?php foreach ($fields as $fd): [$name, $label, $type, $required] = $fd; $opts = $fd[4] ?? []; ?>
    <?php $wide = in_array($type, ['textarea', 'days'], true); ?>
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

<div class="hb-mapbox">
  <label class="hb-maplabel">Location on map <?= $req ?></label>
  <div class="hb-map-tools">
    <input type="search" class="<?= $ui ?>-input" id="map_search" placeholder="Search place or address..." autocomplete="off">
    <button type="button" class="<?= $mob ? 'hbf-btn sm' : 'hb-btn hb-btn-outline' ?>" id="map_search_btn">Search</button>
    <button type="button" class="<?= $mob ? 'hbf-btn sm alt' : 'hb-btn hb-btn-outline' ?>" id="map_locate_btn">Use my location</button>
  </div>
  <div id="map" class="hb-map" data-map data-lat="#lat" data-lng="#lng" data-icons="<?= base_url('assets/vendor/leaflet/images/') ?>" style="height:<?= $mob ? 280 : 380 ?>px"></div>
  <div class="hb-latlng">
    <div class="<?= $ui ?>-field"><label for="lat">Latitude <?= $req ?></label><input class="<?= $ui ?>-input" id="lat" name="lat" inputmode="decimal" value="<?= esc($val('lat')) ?>" required></div>
    <div class="<?= $ui ?>-field"><label for="lng">Longitude <?= $req ?></label><input class="<?= $ui ?>-input" id="lng" name="lng" inputmode="decimal" value="<?= esc($val('lng')) ?>" required></div>
  </div>
  <div class="hb-sub">Click anywhere on the map to place the pin, or drag the pin to adjust it. The check-in radius is measured from this point.</div>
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
