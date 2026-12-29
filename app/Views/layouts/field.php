<?php
$path = trim(service('uri')->getPath(), '/');
$isMgr = has_role('manager');
$tabs = [
    ['field',          'Home',     'home'],
    ['field/visits',   'Visits',   'calendar'],
    $isMgr ? ['field/team', 'Team', 'users'] : ['field/doctors', 'Doctors', 'users'],
    ['field/invoices', 'Sales',    'receipt'],
    ['field/more',     'More',     'user'],
];
$on = static fn (string $h) => $h === 'field' ? $path === 'field' : str_starts_with($path, $h);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#21aa5b">
  <meta name="hb-base" content="<?= base_url() ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="HB Track">
  <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
  <link rel="icon" type="image/png" href="<?= base_url('assets/icons/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('assets/icons/apple-touch-icon.png') ?>">
  <title><?= esc($title ?? 'Healthberry Track') ?></title>
  <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/brand.css') ?>">
  <link rel="stylesheet" href="<?= asset_v('assets/css/app.css') ?>">
  <?= $this->renderSection('head') ?>
</head>
<body class="hbf-app" data-uid="<?= (int) current_user()['id'] ?>" data-hbf="<?= esc($hbf ?? '') ?>">
<?= view('partials/login_as_banner') ?>
<div class="hbf-shell">
  <div class="hbf-offline">You are offline. Some actions need internet.</div>
  <header class="hbf-top">
    <?php if (! empty($back)): ?>
      <a href="<?= site_url($back) ?>" class="back" aria-label="Back"><?= icon('chevron-left', 20) ?></a>
    <?php else: ?>
      <img src="<?= base_url('assets/icons/icon-192.png') ?>" alt="" width="34" height="34" style="border-radius:10px;background:#fff">
    <?php endif; ?>
    <h1><?= esc($title ?? 'Healthberry Track') ?></h1>
    <span id="hbfSync" class="hbf-syncbadge" style="display:none"></span>
    <?= bell_link(site_url('field/notifications'), 'hb-bell light') ?>
  </header>

  <div class="hbf-body">
    <?php if (session()->getFlashdata('success')): ?><div class="hbf-flash success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?><div class="hbf-flash error"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
    <?php if ($errs = session()->getFlashdata('errors')): ?><div class="hbf-flash error"><?php foreach ((array) $errs as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?= $this->renderSection('content') ?>
  </div>

  <nav class="hbf-nav" aria-label="Main">
    <?php foreach ($tabs as [$h, $l, $i]): ?>
      <a href="<?= site_url($h) ?>" class="<?= $on($h) ? 'on' : '' ?>"><?= icon($i) ?><?= $l ?></a>
    <?php endforeach; ?>
  </nav>
</div>

<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('<?= base_url('sw.js') ?>').catch(() => {}));
  }
  const setOffline = () => document.body.classList.toggle('is-offline', !navigator.onLine);
  window.addEventListener('online', setOffline); window.addEventListener('offline', setOffline); setOffline();

  // Install prompt (Android/Chrome)
  let deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e;
    document.querySelectorAll('[data-install]').forEach((el) => el.classList.add('show'));
  });
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-install-btn]');
    if (b && deferredPrompt) { deferredPrompt.prompt(); deferredPrompt = null; document.querySelectorAll('[data-install]').forEach((el) => el.classList.remove('show')); }
  });
</script>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-ajax.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-field.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-photo.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-select.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
