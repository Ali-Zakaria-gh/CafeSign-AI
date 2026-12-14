# CafeSign Runtime Verification Report

**Environment Tested:**
- OS: Windows
- PHP CLI & Built-in Server: PHP 8.2.12 (`C:\xampp\php\php.exe -d error_reporting=E_ALL -d display_errors=1 -S 127.0.0.1:8090 index.php`)
- Database: MariaDB 10.4.32 (`C:\xampp\mysql\bin\mysql.exe`)
- Date: 2026-11-16

---

## 1. Problems Found & Fixed

| Route / File | Role | Symptom | Cause | Severity | Fix | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `/lang/*`, `/admin/reports/export.csv`, CSS links (`app/Core/helpers.php`, `app/Core/Request.php`) | All | Sub-routes 404'd and asset paths broke under PHP `cli-server` | `dirname($_SERVER['SCRIPT_NAME'])` returned `/lang` or `/admin/reports` instead of base path | Critical | Implemented `base_path()` and `url()` in `app/Core/helpers.php` and used `base_path()` in `Request::uri()` | Fixed & Verified |
| Login & CSRF (`app/Core/Session.php`) | All | Sessions failed silently in sandbox, dropping CSRF tokens and logins | `C:\xampp\tmp` was non-writable and `@session_start()` hid errors | Critical | Added fallback session directory `storage/sessions` in `Session::start()` | Fixed & Verified |
| `/customer/orders` (`app/Models/Order.php`) | Customer | `Undefined array key "items"` and `foreach()` warning in `orders.php:85` | `Order::getUserOrderHistory()` did not populate `$ord['items']` | Important | Populated `$ord['items'] = self::getOrderItems((int)$ord['id'])` | Fixed & Verified |
| `/order/{num}`, `/staff/cashier`, `/staff/kitchen` (`receipt.php`, `cashier.php`, `kitchen.php`) | Guest, Cashier, Kitchen | Live 3s polling never updated UI | Views checked `data.success`, while `Controller::json()` returns `data.ok` | Critical | Updated all three views to check `data.ok` | Fixed & Verified |
| `/staff/order/status`, `/staff/order/collect-cash`, `/admin/menu/toggle-availability` | Cashier, Kitchen, Admin | AJAX responses returned `ok: false` on success | Controllers passed success text as 3rd `$error` argument to `$this->json()` | Important | Removed 3rd `$error` argument on 200 responses | Fixed & Verified |
| `/staff/order/status` (`app/Models/Order.php`) | Cashier, Kitchen, Admin | Arbitrary invalid status jumps (e.g. `received` -> `completed`, `preparing` -> `cancelled`) succeeded | `Order::updateStatus()` had no state transition validation | Critical | Enforced server-side state machine (`received` -> `preparing`/`cancelled`, `preparing` -> `ready`, `ready` -> `completed`) | Fixed & Verified |
| `/api/staff/orders/poll` (`StaffController.php`, `Order.php`, `cashier.php`, `kitchen.php`) | Cashier, Kitchen | Full order list serialized every 3s even when unchanged | No queue version check on poll endpoint | Important | Added `Order::getStaffQueueVersion()` and `?v=` check returning `{"changed":false}` (171 bytes); added `visibilitychange` immediate refresh when tab becomes visible | Fixed & Verified |
| `/login` (`app/Controllers/AuthController.php`, `lang/ar.php`, `lang/en.php`) | All | Unlimited brute-force login attempts allowed | No rate limiting in `AuthController::login()` | Important | Added sliding-window rate limiting (5 failed attempts / 5 min per IP+email in `storage/rate_limits/`) | Fixed & Verified |
| `/admin/menu`, `/admin/categories/*` (`AdminController.php`, `Category.php`, `admin/menu.php`, `public/uploads/.htaccess`, `index.php`) | Admin | No category CRUD; no real image upload; unchecking `is_available` kept item available (`1`) | Missing category endpoints/UI, text-only image input, and `Request::input('is_available', 1)` default | Important | Added category CRUD, `finfo` MIME/2MB image upload to `public/uploads/menu/`, `public/uploads/.htaccess` + `index.php` PHP-execution block, and fixed checkbox check | Fixed & Verified |
| `.htaccess`, `Controller.php`, `index.php` | All | Subfolder deployments broke due to `RewriteBase /`; `cli-server` exposed non-public files | Hardcoded `RewriteBase /` in `.htaccess`; `validateCsrf()` fallback `'/'`; `cli-server` bypassed any file on disk | Important | Removed `RewriteBase /`, changed CSRF fallback to `url('/')`, restricted `cli-server` static bypass to non-PHP files in `/public/` | Fixed & Verified |
| `002_platform_enhancements.sql` | Setup | Re-running migration failed with `Duplicate column name 'guest_token'` | Raw `ALTER TABLE ADD COLUMN` statements were not idempotent | Important | Rewrote using `INFORMATION_SCHEMA` + `PREPARE`/`EXECUTE` | Fixed & Verified |
| `config/config.php`, `config/config.infinityfree.php`, `README.md`, `login.php`, `database/seeds/` | Setup / Security | Live DB credentials and plaintext demo passwords committed in config, docs, and login UI | Mixed production config and demo credentials | Critical | Restored safe defaults in `config.php`, added `config.local.php.example`, split `001_catalog_seed.sql` (25 items, 5 categories) and `002_demo_seed.sql` (15 orders, 2 sign orders), moved demo creds to gitignored `DEMO_ACCOUNTS.md`, removed plaintext passwords from `README.md` & `login.php` | Fixed & Verified |

---

## 2. Unverified Items (Honest Gaps)

1. **PHP 8.4 Runtime:** Local environment runs **PHP 8.2.12**; InfinityFree's PHP 8.4 runtime could not be executed locally. (`php -l` and signature audit for implicit nullable parameters passed on PHP 8.2.12.)
2. **Browser Console, Asset Loading & Responsive Layout (360px / 768px / 1280px in AR/EN):** Browser subagent failed to connect because Chrome remote debugging (`DevToolsActivePort`) was not enabled on the host. Manual verification required.
3. **Live Apache `.htaccess` Subfolder Deployment:** Subfolder routing (`base_path()`, `url()`, `Request::uri()`) was verified via PHP CLI simulation (`/cafesign/index.php`), and `.htaccess` was updated to remove `RewriteBase /`, but live Apache `mod_rewrite` was not started in the sandbox.
4. **Browser Hardware & Desktop App Checks:** Web Audio chimes, mobile `navigator.vibrate()`, live `document.hidden` network pausing in DevTools, and opening exported `.csv` in Microsoft Excel require manual verification.
5. **Sign Language (ASL) Dictionary Finalization:** Wording updated from Saudi Sign Language to Sign Language (ASL) in views/comments/docs, while `sign_vocabulary` rows were left unchanged pending user confirmation.

---

## 3. Verification Commands & Results

```powershell
# 1. PHP Syntax Lint (all .php files in app, config, index.php, tests)
# Result: PHP lint failures: 0

# 2. Fresh Database Install & Idempotent Migration Check
C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE IF EXISTS cafesign_fresh_test; CREATE DATABASE cafesign_fresh_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
Get-Content -Raw database/migrations/001_initial_schema.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 cafesign_fresh_test
Get-Content -Raw database/migrations/002_platform_enhancements.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 cafesign_fresh_test
Get-Content -Raw database/migrations/002_platform_enhancements.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 cafesign_fresh_test
Get-Content -Raw database/seeds/001_catalog_seed.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 cafesign_fresh_test
Get-Content -Raw database/seeds/002_demo_seed.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 cafesign_fresh_test
# Result: exit 0; cats=5, items=25, orders=15, sign_orders=2

# 3. Core Unit Tests
C:\xampp\php\php.exe tests/run_tests.php
# Result: 35 Passed, 0 Failed

# 4. Orders & Payments Unit Tests
C:\xampp\php\php.exe tests/test_orders.php
# Result: 23 Passed, 0 Failed

# 5. Automated End-to-End Flows
C:\xampp\php\php.exe tests/e2e.php http://127.0.0.1:8090
# Result: 35 Passed, 0 Failed

# 6. Automated HTTP Smoke Crawler (5 roles x 2 languages x 19 routes)
C:\xampp\php\php.exe tests/smoke.php http://127.0.0.1:8090
# Result: 209 Passed, 0 Failed (0 new bytes in storage/logs/error.log)
```
