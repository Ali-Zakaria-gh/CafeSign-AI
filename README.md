# CafeSign: Smart Cafe Ordering Web System

> **Track:** Hearing Impairment and Speech Difficulties  
> **Course:** Selected Topics in Computer Science, King Faisal University (CCSIT)  
> **Specification:** CafeSign SRS v1.1

CafeSign is a lightweight, mobile-first cafe ordering web system tailored for accessibility. It provides customer ordering (touch kiosk / mobile browser) with bilingual Arabic (RTL) and English support, specialized staff displays for cashiers and baristas/kitchen, and an administrative control panel. The database schema also prepares the foundation for a future client-side Sign Language (ASL) recognition service.

---

## 1. Technology Stack

- **Backend:** Plain PHP 8.2+ with PDO (clean, zero-dependency custom MVC architecture).
- **Database:** MySQL / MariaDB (UTF-8 `utf8mb4_unicode_ci`).
- **Frontend:** HTML5, modern vanilla CSS (design tokens, 360px mobile-first grid), and vanilla JavaScript.
- **Local Dev:** XAMPP (Apache, PHP, MySQL).
- **Target Deployment:** InfinityFree (FTP upload into `htdocs`, no terminal/SSH required).

---

## 2. Production Admin Setup & Demo Accounts

> ⚠️ **SECURITY WARNING:** Never import `database/seeds/002_demo_seed.sql` in production.

- **Production:** Import `001_catalog_seed.sql` only, then create an admin user with a strong password hash:
  ```powershell
  php -r "echo password_hash('YOUR_STRONG_PASSWORD', PASSWORD_BCRYPT) . PHP_EOL;"
  ```
  Run the SQL in phpMyAdmin:
  ```sql
  INSERT INTO `users` (`name`, `email`, `password_hash`, `role`, `demo_balance`, `is_active`, `created_at`)
  VALUES ('Cafe Admin', 'admin@yourdomain.com', '<PASTE_BCRYPT_HASH_HERE>', 'admin', 0.00, 1, NOW());
  ```
- **Local Development / Demo:** Import `database/seeds/002_demo_seed.sql` and see your local `database/seeds/DEMO_ACCOUNTS.md` (gitignored) for test accounts.

---

## 3. Local Setup with XAMPP

### Step 1: Clone or Copy to XAMPP
Place the project directory into your XAMPP web root or keep it in your workspace:
- E.g., `C:\xampp\htdocs\Cafe` (accessible via `http://localhost/Cafe`)
- Or run PHP's built-in server during development:
  ```powershell
  "C:\xampp\php\php.exe" -S localhost:8000
  ```

### Step 2: Create the Database
1. Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open `http://localhost/phpmyadmin` in your browser.
3. Click **New** and create a database named:
   ```sql
   cafesign_db
   ```
   (Collation: `utf8mb4_unicode_ci`)

### Step 3: Import Schema and Seed Data
In phpMyAdmin, select `cafesign_db` -> click **Import** in this exact order:
1. `database/migrations/001_initial_schema.sql`
2. `database/migrations/002_platform_enhancements.sql`
3. `database/migrations/003_order_number_counter.sql`
4. `database/seeds/001_catalog_seed.sql` *(25 menu items in 5 categories; safe for production)*
5. *(Optional — local dev/demo ONLY)* `database/seeds/002_demo_seed.sql` *(demo accounts & 15 sample orders)*

*Alternatively, via MySQL CLI:*
```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS cafesign_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& "C:\xampp\mysql\bin\mysql.exe" -u root cafesign_db < database/migrations/001_initial_schema.sql
& "C:\xampp\mysql\bin\mysql.exe" -u root cafesign_db < database/seeds/001_seed_data.sql
```

### Step 4: Configure Local Credentials
Ensure `config/config.local.php` contains your local database credentials:
```php
<?php
return [
    'app' => [
        'debug' => true,
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'dbname'   => 'cafesign_db',
        'user'     => 'root',
        'password' => '',
    ],
];
```

### Step 5: Test the Application
Open `http://localhost:8000` (or `http://localhost/Cafe` if inside `C:\xampp\htdocs\Cafe`).
- Browse the customer menu in Arabic or English (`MENU-01`, `MENU-02`).
- Switch language using the top-right language toggle button (`ACC-01`).
- Log in at `/login` as admin, cashier, or kitchen to verify role guards (`AUTH-01`, `AUTH-02`).

---

## 4. Deployment to InfinityFree

InfinityFree provides free PHP & MySQL hosting with constraints (no SSH, no Composer, document root fixed to `htdocs`). CafeSign is purpose-built to comply with these constraints:

1. **Upload Files:** Connect via FTP or File Manager and upload all files and folders directly inside `htdocs/`.
2. **Setup MySQL:** In InfinityFree VistaPanel, go to **MySQL Databases** and create a database (e.g., `epiz_xxxx_cafesign`). Note down the host (e.g., `sqlXXX.infinityfree.com`), username, and password.
3. **Import Database:** In VistaPanel, open **phpMyAdmin**, select your database, and import:
   - `database/migrations/001_initial_schema.sql`
   - `database/seeds/001_seed_data.sql`
4. **Configure Production DB:** In InfinityFree File Manager, edit `config/config.local.php` and put your InfinityFree DB credentials:
   ```php
   <?php
   return [
       'app' => [
           'debug' => false,
       ],
       'db' => [
           'host'     => 'sqlXXX.infinityfree.com',
           'port'     => 3306,
           'dbname'   => 'epiz_xxxx_cafesign',
           'user'     => 'epiz_xxxx',
           'password' => 'your_password_here',
       ],
   ];
   ```
5. **Verify Security:** Ensure that attempting to navigate directly to `http://yourdomain.com/config/config.php` or `http://yourdomain.com/app/` returns `403 Forbidden` as enforced by the root `.htaccess`.

---

## 5. Running Automated Tests

A standalone test suite is provided in `tests/run_tests.php`. It validates the database connection, password hashing, role guard, translation helper, and CSRF protection without external dependencies:

```powershell
& "C:\xampp\php\php.exe" tests/run_tests.php
```

---

## 6. SRS Traceability Matrix (Foundation Step)

| Requirement ID | Description | Implementation Status in Foundation |
| :--- | :--- | :--- |
| **AUTH-01** | Staff and admin login with email/password | ✅ Supported via `/login`, verified with `password_verify` |
| **AUTH-02** | Role-based access control (customer, cashier, kitchen, admin) | ✅ Enforced via `app/Core/Auth.php` role guard middleware |
| **AUTH-03** | Guest customer ordering without required account | ✅ Default customer guest session with demo balance |
| **MENU-01** | Categorized menu (Hot Drinks, Cold Drinks, Food, Desserts) | ✅ Stored in DB and rendered dynamically with category filtering |
| **MENU-02** | Item details (bilingual AR/EN, price, image, description) | ✅ Bilingual columns in DB schema and dynamic display |
| **MENU-03** | Item options schema (size, milk, sugar, temperature, extra) | ✅ Implemented in `item_options` table |
| **MENU-04** | Item availability (available vs sold out) | ✅ Boolean `is_available` flag handled in models and views |
| **ACC-01** | Arabic (RTL) and English (LTR) language support | ✅ Dynamic `dir="rtl"` / `dir="ltr"` and dictionary loader |
| **ACC-02** | High contrast, large touch targets (>=44px), readable typography | ✅ Mobile-first design tokens in `public/css/app.css` |
