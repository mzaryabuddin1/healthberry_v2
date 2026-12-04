<?php
/**
 * Upload / remove the signed-in user's own photo.
 * Expects: $u (user row), $ui ('hb' admin | 'hbf' field app).
 */
$btn = $ui === 'hbf' ? 'hbf-btn sm' : 'hb-btn hb-btn-primary';
$alt = $ui === 'hbf' ? 'hbf-btn sm alt' : 'hb-btn hb-btn-outline';
?>
<?= user_avatar($u, 'width:112px;height:112px;margin:0 auto 12px') ?>
<div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
  <form method="post" action="<?= site_url('profile/photo') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="<?= $btn ?>" style="cursor:pointer"><?= $u['photo'] ? 'Change photo' : 'Add photo' ?>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo data-autosubmit hidden>
    </label>
  </form>
  <?php if ($u['photo']): ?>
  <form method="post" action="<?= site_url('profile/photo/remove') ?>" data-confirm="Remove your photo?">
    <?= csrf_field() ?>
    <button class="<?= $alt ?>">Remove</button>
  </form>
  <?php endif; ?>
</div>
