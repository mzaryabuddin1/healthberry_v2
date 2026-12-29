<?php
/** @var string $title */
$user = current_user();
$role = $user['role'];

$nav = [
    ['admin',            'Dashboard',  'layout-dashboard', ['super_admin', 'manager', 'sales_user']],
    ['field',            'Field app',  'log-out',          ['manager']],
    ['admin/users',      'Users',      'users',            ['super_admin', 'manager']],
    ['admin/teams',      'Teams',      'users',            ['super_admin']],
    ['admin/attendance', 'Attendance', 'check',            ['super_admin', 'manager']],
    ['admin/leaves',     'Leave',      'calendar',         ['super_admin', 'manager']],
    ['admin/doctors',    'Doctors',    'user',      ['super_admin', 'manager']],
    ['admin/chemists',   'Chemists',   'store',            ['super_admin', 'manager']],
    ['admin/products',   'Products',   'package',             ['super_admin', 'manager']],
    ['admin/visits',     'Visits',     'history',          ['super_admin', 'manager']],
    ['admin/invoices',   'Invoices',   'receipt',          ['super_admin', 'manager', 'sales_user']],
    ['admin/targets',    'Targets',    'badge-percent',         ['super_admin', 'manager']],
    ['admin/gifts',      'Gifts',      'gift',             ['super_admin', 'manager']],
    ['admin/reports',    'Reports',    'bar-chart-3',      ['super_admin', 'manager']],
    ['admin/holidays',   'Holidays',   'calendar',         ['super_admin']],
    ['admin/settings',   'Settings',   'settings',         ['super_admin']],
];
$path = trim(service('uri')->getPath(), '/');
$isActive = static function (string $href) use ($path): bool {
    return $href === 'admin' ? $path === 'admin' : ($path === $href || str_starts_with($path, $href . '/'));
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#21aa5b">
  <title><?= esc($title ?? 'Dashboard') ?> | Healthberry Track</title>
  <link rel="icon" type="image/png" href="<?= base_url('assets/icons/favicon.png') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/brand.css') ?>">
  <link rel="stylesheet" href="<?= asset_v('assets/css/app.css') ?>">
  <?= $this->renderSection('head') ?>
  <script defer src="<?= base_url('assets/main.bundle.js') ?>"></script>
</head>
<body data-page="<?= esc($path) ?>" data-sidebar-open="false">
<?= view('partials/login_as_banner') ?>

<aside id="admin-sidebar" data-sidebar
  class="dashboard-scrollbar fixed inset-y-0 left-0 z-40 flex w-sidebar -translate-x-full flex-col border-r border-surface-line bg-surface-card text-ink-700 lg:translate-x-0"
  aria-label="Primary navigation">
  <div class="sidebar-header relative flex items-center gap-2 p-3">
    <a href="<?= site_url(home_for_role($role)) ?>" class="ws-switch flex flex-1 items-center justify-center rounded-base px-2 py-1.5" aria-label="Healthberry Track">
      <img src="<?= asset_v('assets/images/healthberry-logo.svg') ?>" alt="Health Berry Pharmaceutical" class="hb-side-logo">
    </a>
    <button type="button" data-sidebar-toggle class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-base text-ink-400 hover:bg-surface-muted lg:hidden" aria-label="Close sidebar">
      <i data-lucide="x" class="h-5 w-5"></i>
    </button>
  </div>

  <nav class="dashboard-scrollbar mt-3 flex-1 space-y-0.5 overflow-y-auto px-3 pb-3">
    <?php foreach ($nav as [$href, $label, $ico, $roles]): if (! in_array($role, $roles, true)) continue; ?>
      <a href="<?= site_url($href) ?>" title="<?= esc($label) ?>"
         class="sidebar-link flex items-center gap-3 rounded-base px-2 py-2 text-[14px] text-ink-700 transition-colors hover:bg-surface-muted <?= $isActive($href) ? 'is-active' : '' ?>">
        <i data-lucide="<?= $ico ?>" class="h-[18px] w-[18px] shrink-0 text-ink-500"></i>
        <span class="nav-text flex-1"><?= esc($label) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="border-t border-surface-line p-3 text-[12px] text-ink-400">
    Signed in as <b class="text-ink-700"><?= esc($user['name']) ?></b><br><?= esc(role_label($role)) ?>
  </div>
</aside>

<button data-sidebar-overlay type="button" class="fixed inset-0 z-30 hidden bg-ink-900/40 lg:hidden" aria-label="Close sidebar overlay"></button>

<div class="min-h-screen lg:pl-sidebar">
  <header class="sticky top-0 z-20 flex h-[60px] items-center border-b border-surface-line bg-surface-card px-4 lg:h-topbar lg:px-6">
    <button type="button" data-sidebar-toggle class="mr-3 inline-flex h-10 w-10 items-center justify-center rounded-base border border-surface-line text-ink-700 hover:bg-surface-muted lg:hidden" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open sidebar">
      <i data-lucide="menu" class="h-5 w-5"></i>
    </button>
    <div class="hb-page-title"><?= esc($title ?? 'Dashboard') ?></div>
    <div class="ml-auto flex items-center gap-3">
      <?= bell_link(site_url('admin/notifications')) ?>
      <span class="hidden sm:block text-right leading-tight">
        <span class="block text-[14px] font-semibold text-ink-900"><?= esc($user['name']) ?></span>
        <span class="block text-[12px] text-ink-400"><?= esc(role_label($role)) ?></span>
      </span>
      <a href="<?= site_url('profile') ?>" title="My photo" aria-label="My photo" style="flex:none;text-decoration:none">
        <?= user_avatar($user + ['photo' => db_connect()->table('users')->select('photo')->where('id', $user['id'])->get()->getRowArray()['photo'] ?? null], 'width:38px;height:38px;margin:0;font-size:14px') ?>
      </a>
      <a href="<?= site_url('logout') ?>" data-logout class="hb-btn hb-btn-outline hb-btn-sm"><i data-lucide="log-out" class="h-4 w-4"></i> Logout</a>
    </div>
  </header>

  <main class="px-4 py-6 lg:px-6 min-h-[calc(100vh-140px)]">
    <?php if (session()->getFlashdata('success')): ?><div class="hb-flash hb-flash-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?><div class="hb-flash hb-flash-error"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
    <?php if ($errs = session()->getFlashdata('errors')): ?><div class="hb-flash hb-flash-error"><?php foreach ((array) $errs as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?= $this->renderSection('content') ?>
  </main>
</div>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-ajax.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-photo.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-select.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
