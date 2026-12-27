<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#21aa5b">
  <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
  <link rel="icon" type="image/png" href="<?= base_url('assets/icons/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('assets/icons/apple-touch-icon.png') ?>">
  <title>Sign in | Healthberry Track</title>
  <!-- Link preview (WhatsApp, Facebook, etc.). Every signed-out link lands here. -->
  <meta name="description" content="Field visits, doctors, invoices, targets and gifts for Health Berry field teams.">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Healthberry Track">
  <meta property="og:title" content="Healthberry Track">
  <meta property="og:description" content="Field visits, doctors, invoices, targets and gifts for Health Berry field teams.">
  <meta property="og:url" content="<?= site_url('login') ?>">
  <meta property="og:image" content="<?= base_url('assets/images/og-image.jpg') ?>">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/brand.css') ?>">
  <link rel="stylesheet" href="<?= asset_v('assets/css/app.css') ?>">
</head>
<body>
<div class="hb-auth">
  <form class="hb-auth-card" method="post" action="<?= site_url('login') ?>" autocomplete="on">
    <?= csrf_field() ?>
    <img class="hb-auth-logo" src="<?= asset_v('assets/images/healthberry-logo.svg') ?>" alt="Health Berry Pharmaceutical">
    <p class="hb-sub" style="text-align:center;margin:0 0 20px">Sign in to continue</p>

    <?php if (session()->getFlashdata('error')): ?><div class="hb-flash hb-flash-error"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('success')): ?><div class="hb-flash hb-flash-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>

    <div class="hb-field">
      <label for="login_id">Login ID</label>
      <input class="hb-input" id="login_id" name="login_id" value="<?= esc(old('login_id')) ?>" required autofocus autocomplete="username" autocapitalize="none">
    </div>
    <div class="hb-field">
      <label for="password">Password <span class="req">*</span></label>
      <input class="hb-input" id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="hb-btn hb-btn-primary hb-btn-block" type="submit">Sign in</button>
  </form>
</div>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-ajax.js') ?>"></script>
<script>
  if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('<?= base_url('sw.js') ?>').catch(() => {}));
</script>
</body>
</html>
