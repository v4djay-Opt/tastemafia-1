# Taste Mafiaa — website, QR ordering & counter POS

Single-outlet Laravel 13 / PHP 8.3+ / MySQL 8 monolith. Blade + modular JS + GSAP, Vite assets, PWA.

## Requirements
PHP 8.3+ (pdo_mysql, gd, intl, mbstring, zip), Composer 2, Node 20+ (asset builds only), MySQL 8.x InnoDB.

## Install
```sh
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env   # fill DB_*, APP_URL, RAZORPAY_*, PRINT_CONNECTOR_TOKEN
php artisan key:generate
php artisan migrate --force
php artisan tm:install-owner        # interactive, secure first-owner setup
php artisan storage:link
php artisan db:seed --class=DemoSeeder   # OPTIONAL demo data — never on production
```
Scheduler: `* * * * * php /path/artisan schedule:run` (backup + queue worker).
Queue: `php artisan queue:work` under supervisor (database driver).

## Apps
- `/` public site · `/menu` `/about` `/offers` `/gallery` `/contact` `/order` `/privacy` `/terms` `/refund-policy`
- `/t/{token}` guest table ordering (per-table QR, visit code/counter approval)
- `/track/{token}`, `/receipt/{token}` private links
- `/admin` staff app (owner + cashier roles), `/admin/pos` counter workspace
- `printer-connector/` — paired local ESC/POS connector (see its README)

## Money & time
All amounts integer paise. Display timezone Asia/Kolkata (`APP_BUSINESS_TIMEZONE`), business-day cut-off configurable.

## Tests
`php artisan test` — runs against the DB configured in phpunit.xml (uses `tastemafia_test`).
