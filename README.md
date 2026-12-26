# Healthberry Track (CodeIgniter 4)

Field visits, doctor/chemist records, invoices, targets and gifts for Health Berry. Built from the FRS (Draft 7).

## Setup
1. `composer install`
2. `copy env .env`, set `app.baseURL` and the `database.default.*` values
3. Create DB `healthberry_v2`, then `php spark migrate` and `php spark db:seed DemoSeeder`
4. `php spark serve` and open http://localhost:8080

Demo logins (password `password123`): `admin`, `manager`, `field`, `sales`. Change these before going live.

**Live site:** don't run `DemoSeeder`. Run `php spark migrate` then `php spark db:seed ProductionSeeder`. It adds the settings, the cities of Pakistan and one `admin` account, and prints a random password once.

## Structure
- `/admin` back office (Super Admin, Manager, Sales User), themed from `theme/` (Unimart) recoloured to the Health Berry palette in `public/assets/css/brand.css`
- `/field` mobile-first PWA for Field Users (and Manager's own visits): manifest, service worker, offline page, install prompt
- Business rules live in `app/Libraries/Hb.php`; approval flows in `app/Controllers/Admin/*`
- Settings (geofence radius, repeat-call gap, daily doctor target) are rows in the `settings` table

## PWA note
Service workers need HTTPS (or localhost). Serve the production site over HTTPS for installability, and set `app.baseURL` accordingly (the manifest uses root-relative paths).
