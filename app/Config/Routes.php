<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// ---- Auth
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');
$routes->get('sign-in-photo', 'Auth::photoForm');
$routes->post('sign-in-photo', 'Auth::photoSave');
$routes->post('login-as/stop', 'Auth::stopLoginAs', ['filter' => 'auth']);

// ---- Own profile photo (any signed-in user)
$routes->get('profile', 'Profile::index', ['filter' => 'auth']);
$routes->post('profile/photo', 'Profile::photo', ['filter' => 'auth']);
$routes->post('profile/photo/remove', 'Profile::removePhoto', ['filter' => 'auth']);

// ---- Back office (Super Admin / Manager / Sales User)
$routes->group('admin', ['filter' => 'auth', 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $r) {
    $r->get('notifications', '\App\Controllers\Notifications::index');
    $r->get('notifications/(:num)/open', '\App\Controllers\Notifications::open/$1');
    $r->post('notifications/read-all', '\App\Controllers\Notifications::readAll');
    $r->get('/', 'Dashboard::index', ['filter' => 'role:super_admin,manager,sales_user']);
    $r->get('team', 'Dashboard::team', ['filter' => 'role:super_admin,manager']);
    $r->get('charts', 'Charts::data', ['filter' => 'role:super_admin,manager']);
    $r->get('live-calls', 'Maps::calls', ['filter' => 'role:super_admin,manager']);
    $r->get('users/(:num)/route', 'Maps::userRoute/$1', ['filter' => 'role:super_admin,manager']);

    // Super Admin only: teams, holidays, rules, merge doctors
    $r->group('', ['filter' => 'role:super_admin'], static function (RouteCollection $r) {
        $r->post('users/(:num)/approve', 'Users::approve/$1');
        $r->post('users/(:num)/reject', 'Users::reject/$1');
        $r->post('users/(:num)/login-as', 'Users::loginAs/$1');
        $r->get('teams', 'Teams::index');
        $r->get('teams/new', 'Teams::form');
        $r->get('teams/(:num)/edit', 'Teams::form/$1');
        $r->post('teams', 'Teams::save');
        $r->post('teams/(:num)', 'Teams::save/$1');
        $r->post('teams/(:num)/delete', 'Teams::delete/$1');

        $r->get('holidays', 'Holidays::index');
        $r->get('holidays/events', 'Holidays::events');
        $r->post('holidays', 'Holidays::save');
        $r->post('holidays/(:num)/delete', 'Holidays::delete/$1');

        $r->get('settings', 'Settings::index');
        $r->post('settings', 'Settings::save');

        $r->get('doctors/merge', 'DoctorMerge::index');
        $r->post('doctors/merge', 'DoctorMerge::save');
    });

    // Invoices: all three roles (actions are guarded in the controller)
    $r->group('invoices', ['filter' => 'role:super_admin,manager,sales_user'], static function (RouteCollection $r) {
        $r->get('/', 'Invoices::index');
        $r->get('(:num)', 'Invoices::show/$1');
        $r->post('(:num)/items', 'Invoices::updateItems/$1');
        $r->post('(:num)/(return|approve|reject)', 'Invoices::decide/$1/$2');
    });

    $r->group('', ['filter' => 'role:super_admin,manager'], static function (RouteCollection $r) {
        // Users
        $r->get('users', 'Users::index');
        $r->get('users/new', 'Users::form');
        $r->get('users/(:num)/edit', 'Users::form/$1');
        $r->post('users', 'Users::save');
        $r->post('users/(:num)', 'Users::save/$1');
        $r->post('users/(:num)/toggle', 'Users::toggle/$1');

        // Doctors & Chemists share one controller
        $r->get('(doctors|chemists)', 'Parties::index/$1');
        $r->get('(doctors|chemists)/new', 'Parties::form/$1');
        $r->get('(doctors|chemists)/(:num)/edit', 'Parties::form/$1/$2');
        $r->post('(doctors|chemists)', 'Parties::save/$1');
        $r->post('(doctors|chemists)/(:num)', 'Parties::save/$1/$2');
        $r->post('(doctors|chemists)/(:num)/(approve|return|reject|deactivate|reactivate)', 'Parties::decide/$1/$2/$3');

        // Products
        $r->get('products', 'Products::index');
        $r->get('products/catalogue', 'Products::catalogue');
        $r->get('products/new', 'Products::form');
        $r->get('products/(:num)/edit', 'Products::form/$1');
        $r->post('products', 'Products::save');
        $r->post('products/(:num)', 'Products::save/$1');
        $r->post('products/(:num)/toggle', 'Products::toggle/$1');

        // Visits
        $r->get('visits', 'Visits::index');
        $r->get('visits/new', 'Visits::form');
        $r->post('visits', 'Visits::save');
        $r->get('visits/copy', 'Visits::copyForm');
        $r->get('visits/copy-preview', 'Visits::copyPreview');
        $r->post('visits/copy', 'Visits::copySave');
        $r->post('visits/(:num)/(approve|reject|cancel|exc-approve|exc-reject)', 'Visits::decide/$1/$2');

        // Users: progress dashboard (Super Admin, and a manager for their own team)
        $r->get('users/(:num)/dashboard', 'Users::dashboard/$1');
        $r->get('attendance', 'Attendance::index');
        $r->post('attendance/mark', 'Attendance::mark', ['filter' => 'role:super_admin']);

        // Leave requests (who may decide is checked in App\Libraries\Leaves)
        $r->get('leaves', 'Leaves::index');
        $r->post('leaves/(:num)/(approve|reject|cancel)', 'Leaves::decide/$1/$2');

        // Targets
        $r->get('targets', 'Targets::index');
        $r->post('targets', 'Targets::save');

        // Gifts
        $r->get('gifts', 'Gifts::index');
        $r->post('gifts', 'Gifts::save');
        $r->get('gifts/stock', 'Gifts::stock');
        $r->post('gifts/stock', 'Gifts::addStock');
        $r->post('gifts/stock/write-off', 'Gifts::writeOff');
        $r->post('gifts/items/(:num)/toggle', 'Gifts::toggleItem/$1');
        $r->get('gifts/log', 'Gifts::log');
        $r->get('gifts/history', 'Gifts::history');
        $r->post('gifts/returns/(:num)/receive', 'Gifts::receiveReturn/$1');
        $r->post('gifts/returns/(:num)/decline', 'Gifts::declineReturn/$1');
        $r->post('gifts/take-back', 'Gifts::takeBack');
        $r->post('gifts/(:num)/approve', 'Gifts::approve/$1');
        $r->post('gifts/(:num)/reject', 'Gifts::reject/$1');

        // Reports
        $r->get('reports', 'Reports::index');
    });
});

// ---- Field app (mobile PWA) - Field Users and Managers (own visits)
$routes->group('field', ['filter' => ['auth', 'role:field_user,manager'], 'namespace' => 'App\Controllers\Field'], static function (RouteCollection $r) {
    $r->get('notifications', '\App\Controllers\Notifications::index');
    $r->get('notifications/(:num)/open', '\App\Controllers\Notifications::open/$1');
    $r->post('notifications/read-all', '\App\Controllers\Notifications::readAll');
    $r->get('/', 'Home::index');
    $r->get('visits', 'Visits::index');
    $r->get('plan', 'Visits::planForm');
    $r->post('plan', '\App\Controllers\Admin\Visits::save');
    $r->get('visits/(:num)', 'Visits::show/$1');
    $r->post('visits/(:num)/checkin', 'Visits::checkin/$1');
    $r->post('visits/(:num)/complete', 'Visits::complete/$1');

    $r->post('doctors/(:num)/call', 'Parties::call/$1');
    $r->get('(doctors|chemists)', 'Parties::index/$1');
    $r->get('(doctors|chemists)/new', 'Parties::form/$1');

    $r->get('invoices', 'Invoices::index');
    $r->get('invoices/new/(:num)', 'Invoices::form/$1');
    $r->get('invoices/(:num)', 'Invoices::show/$1');
    $r->get('invoices/(:num)/edit', 'Invoices::edit/$1');
    $r->post('invoices', 'Invoices::save');
    $r->post('invoices/(:num)', 'Invoices::save/$1');

    $r->get('gifts', 'Gifts::index');
    $r->get('gifts/new', 'Gifts::form');
    $r->post('gifts', 'Gifts::request');
    $r->post('gifts/give', 'Gifts::give');
    $r->post('gifts/return', 'Gifts::sendBack');
    $r->post('gifts/returns/(:num)/withdraw', 'Gifts::withdrawReturn/$1');
    $r->post('gifts/(:num)/cancel', 'Gifts::cancel/$1');

    $r->get('sync/plan', 'Sync::plan');
    $r->post('sync/push', 'Sync::push');
    $r->get('attendance', 'Attendance::index');
    $r->get('leaves', 'Leaves::index');
    $r->post('leaves', 'Leaves::save');
    $r->post('leaves/(:num)/cancel', 'Leaves::cancel/$1');
    $r->get('sales/new', 'Sales::form');

    // Field Manager: own team's progress + planning
    $r->group('team', ['filter' => 'role:manager'], static function (RouteCollection $r) {
        $r->get('/', 'Team::index');
        $r->get('plan', 'Team::planForm');
        $r->post('plan', '\App\Controllers\Admin\Visits::save');
        $r->get('(:num)', 'Team::member/$1');
    });

    $r->get('progress', 'Home::progress');
    $r->get('more', 'Home::more');
    $r->get('catalogue', 'Home::catalogue');
});
