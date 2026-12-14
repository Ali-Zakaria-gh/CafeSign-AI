# CafeSign × buna bet: Smart ASL Cafe Ordering Web System

**Live Demo:** [https://cafesign-ai.10001mb.com/](https://cafesign-ai.10001mb.com/)

> **Track:** Hearing Impairment and Speech Difficulties  
> **Course:** Selected Topics in Computer Science, King Faisal University (CCSIT)  
> **Case Study:** **buna bet (بُنا بيت)** — Specialty Coffee & Cinnabon, Al-Ahsa  
> **Specification:** CafeSign SRS v1.1

**CafeSign** is a complete, mobile-first smart cafe ordering web platform designed for accessibility and real-world cafe operations. It combines **touch ordering** with **real-time American Sign Language (ASL) ordering powered 100% by Client-Side AI** inside the browser—no video is ever uploaded or stored on the server.

The platform includes dedicated, role-protected screens for **Customers**, **Cashiers**, **Baristas / Kitchen Display (KDS)**, and **Administrators**, built on a zero-dependency PHP 8 MVC backend that deploys cleanly on both local XAMPP and free shared hosting (InfinityFree).

---

## Screenshots

### Customer Experience — Home & Touch Menu
![Home Page — buna bet](docs/screenshots/home.jpg)

![Specialty Coffee & Cinnabon Menu](docs/screenshots/menu.jpg)

### Client-Side AI — Order with American Sign Language (ASL)
![Order with Sign Language & Visual ASL Guide](docs/screenshots/sign-order.jpg)

### Live Order Tracking & Digital Receipt
![Live Preparation Stepper & Digital Receipt](docs/screenshots/order-tracking.jpg)

### Staff Operations — Cashier Terminal & Kitchen Display (KDS)
![Cashier Counter Terminal](docs/screenshots/cashier-terminal.jpg)

![Barista & Kitchen Display (Dark KDS)](docs/screenshots/kitchen-kds.jpg)

### Admin Panel — Operations Overview & Menu Manager
![Admin Operations Overview & Analytics](docs/screenshots/admin-overview.jpg)

![Admin Menu & Catalog Management](docs/screenshots/admin-menu.jpg)

---

## 1. Client-Side AI & Hybrid Rule Engine

All computer vision and deep learning inference runs strictly in the user's browser using **MediaPipe Hands** and **TensorFlow.js**:

- **Dual TensorFlow.js Models (`public/models/`):**
  1. **ASL Alphabet Model (`public/models/tfjs_alphabet_model/`):** Static MLP classifier (`[1, 72]` hand landmarks + fingertip distances + 3D joint angles) recognizing **26 static letters (`A–Z`)** defined in `alphabet_classes.json`.
  2. **Dynamic Word Model (`public/models/tfjs_model/`):** Bidirectional LSTM sequence classifier (`[1, 40, 288]` dual-hand features + frame-to-frame velocities) recognizing **34 cafe & modifier signs** (`hot`, `cold`, `ice`, `chocolate`, `coffee`, `tea`, `water`, `cake`, `cookie`, `less`, `more`, `sweet`, `vanilla`, `yes`, `no`, etc.) defined in `classes.json`.
- **Hybrid Rule Engine (`public/js/sign-store.js`, `public/js/recognition.js`):**
  - **Hybrid Auto / Letters Only / Words Only** modes with automatic motion detection separating static letter holds from dynamic word signs.
  - **Strict Menu-Only Mapping:** Modifiers (`hot`, `cold`, `chocolate`, `coffee`, `less`, `more`, etc.) are held as active context chips and never added to the cart alone; 2-letter codes and allowed standalone words (`water`, `cake`, `cookie`) map directly to live database `menu_items` and `item_options`.
  - **Guided Interactive UX:** Circular hold-to-confirm progress ring, `[ F ] [ _ ]` sign progress strip with 6-second timeout, live **"Possible Items"** narrowing panel with manual tap fallback, centered square product confirmation preview with fly-to-cart animation, instant optimistic `CartStore` with cross-tab sync, and an **interactive Visual ASL Sign Guide** (`public/js/asl-guide.js`) with 26 normalized hand thumbnails (`public/images/asl/`).
  - **Developer Simulator:** Append `?debug=1` to `/sign` to test all letter, word, and modifier flows without a webcam.

---

## 2. Case Study & Menu: buna bet (Al-Ahsa)

The system is tailored to the **buna bet (بُنا بيت)** specialty coffee & Cinnabon menu in Al-Ahsa (**25 items** across **Bakery**, **V60**, **Espresso & Milk**, and **Other Drinks**, with product photos in `public/images/menu/`).

### ASL Menu Codes Quick Reference

| Code / Sign | Menu Item | Category | Price (SAR) | Notes / Modifiers |
| :--- | :--- | :--- | :---: | :--- |
| **`V + E`** | V60 Ethiopia | V60 | 14.00 | Supports `hot` / `cold` |
| **`V + S`** | V60 El Salvador | V60 | 14.00 | Supports `hot` / `cold` |
| **`V + Y`** | V60 Yemen | V60 | 15.00 | Supports `hot` / `cold` |
| **`E + S`** | Espresso Brazil | Espresso & Milk | 9.00 | Single origin |
| **`E + H`** | Espresso Hamid Ananadosh | Espresso & Milk | 12.00 | Single origin |
| **`A + M`** | Americano | Espresso & Milk | 12.00 | Supports `hot` / `cold` |
| **`A + L`** | Alfredo | Espresso & Milk | 14.00 | Barista Pick |
| **`C + O`** | Cortado | Espresso & Milk | 12.00 | — |
| **`F + W`** | Flat White | Espresso & Milk | 13.00 | — |
| **`C + A`** | Cappuccino | Espresso & Milk | 15.00 | — |
| **`L + A`** | Latte / Iced Latte | Espresso & Milk | 15.00 | Add `cold` → Iced Latte |
| **`S + L`** | Spanish Latte / Iced | Espresso & Milk | 16.00 / 17.00 | Add `cold` → Iced Spanish Latte |
| **`C + D`** *(or `coffee` + `C`/`D`)* | Coffee of the Day | Other Drinks | 9.00 | Supports `hot` / `cold` |
| **`M + A`** | Matcha | Other Drinks | 17.00 | — |
| **`H + B`** | Hibiscus | Other Drinks | 14.00 | — |
| **`W + A`** *(or word `water`)* | Water | Other Drinks | 1.00 | Standalone word allowed |
| **`C + C`** | Cinnabon Classic | Bakery | 16.00 | Best Seller |
| **`C + E`** | Cinnabon Ensaimada | Bakery | 16.00 | — |
| **`C + P`** | Cinnabon Pecan | Bakery | 17.00 | — |
| **`C + Z`** | Cinnabon Zaatar | Bakery | 14.00 | Morning only |
| **`C + H`** *(or `chocolate` + `C`)* | Cinnabon Chocolate | Bakery | 16.00 | Morning only |
| **`C + K`** *(or word `cake`)* | Coconut Cake | Bakery | 10.00 | Standalone word allowed |
| **`K + O`** *(or word `cookie`)* | Cookies | Bakery | 10.00 | Standalone word allowed |
| *(Touch Menu)* | Granola | Bakery | 35.00 | House-toasted jar |

---

## 3. Technology Stack

- **Backend:** Plain PHP 8.2+ / 8.4 with PDO (zero-dependency custom MVC, CSRF protection, role-based access control, sequential atomic order numbering).
- **Database:** MySQL / MariaDB (`utf8mb4_unicode_ci`).
- **Frontend:** HTML5, warm luxury design system (`public/css/app.css` with Fraunces + Plus Jakarta Sans + Tajawal, inline SVG icon set), and vanilla JavaScript.
- **In-Browser AI:** TensorFlow.js (`@tensorflow/tfjs`) + MediaPipe Hands (`@mediapipe/hands`) loaded via CDN.
- **Offline Model Training:** Python, TensorFlow/Keras, MediaPipe (`ai_training/src/`).
- **Deployment Target:** Local XAMPP & InfinityFree shared hosting (FTP upload to `htdocs`, zero Node.js/Composer/SSH required on server).

---

## 4. Project Structure

```text
Cafe/
├── index.php                               # Front controller & route definitions
├── .htaccess                               # URL rewriting & directory protection
├── app/
│   ├── Controllers/                        # Home, Menu, Cart, Order, Customer, Auth, Staff, Admin
│   ├── Core/                               # Auth, Controller, Csrf, Database, ErrorHandler, I18n, Icon, Request, Router, Session, View, helpers
│   ├── Models/                             # Category, MenuItem, Order, User
│   └── Views/
│       ├── layouts/                        # customer.php, staff.php, admin.php
│       ├── home/                           # index.php, sign_hook.php (ASL ordering)
│       ├── menu/                           # index.php (buna bet photo-tile menu)
│       ├── order/                          # checkout.php, receipt.php, track.php
│       ├── customer/                       # orders.php
│       ├── staff/                          # cashier.php, kitchen.php (dark KDS)
│       ├── admin/                          # index.php, menu.php, staff.php, reports.php, vocabulary.php
│       ├── auth/                           # login.php, register.php
│       └── partials/                       # customizer_modal.php, demo_bar.php
├── config/
│   ├── config.php                          # Base safe defaults (DEMO_MODE=false)
│   └── config.local.php.example            # Template for local/production DB credentials
├── database/
│   ├── migrations/
│   │   ├── 001_initial_schema.sql
│   │   ├── 002_platform_enhancements.sql
│   │   └── 003_order_number_counter.sql
│   └── seeds/
│       ├── 001_catalog_seed.sql            # Baseline catalog
│       ├── 002_demo_seed.sql               # Local demo accounts & sample orders (dev only)
│       ├── 003_hybrid_sign_menu_items.sql  # Specialty ASL menu additions
│       └── 004_bunabet_menu.sql            # Final buna bet 25-item menu + photos & Hot/Cold options
├── public/
│   ├── css/app.css                         # Unified buna bet design tokens & components
│   ├── js/
│   │   ├── app.js                          # Global UI (toasts, confirm modal, account menu)
│   │   ├── cart.js                         # Menu customizer modal & AJAX cart add
│   │   ├── sign-store.js                   # Pure CartStore & SignStateMachine (unit-tested)
│   │   ├── asl-guide.js                    # Tabbed visual ASL Sign Guide & letter detail modal
│   │   └── recognition.js                  # MediaPipe + dual TF.js inference & guided animations
│   ├── images/
│   │   ├── bunabet-logo-terracotta.png     # Transparent header logo (light)
│   │   ├── bunabet-logo-cream.png          # Transparent header/hero logo (dark)
│   │   ├── bunabet-favicon.png             # Browser tab icon
│   │   ├── menu/                           # 21 square product photos (1000×1000)
│   │   └── asl/                            # 26 normalized hand signs (thumb/, large/, manifest.json)
│   ├── models/
│   │   ├── tfjs_model/                     # Dynamic word LSTM (model.json + .bin)
│   │   ├── tfjs_alphabet_model/            # Static A–Z alphabet MLP (model.json + .bin)
│   │   ├── classes.json                    # 34 word classes
│   │   └── alphabet_classes.json           # 26 alphabet classes (A–Z)
│   └── uploads/.htaccess                   # Safe upload directory (no script execution)
├── ai_training/                            # Python training/export scripts & evaluation charts
├── scripts/prepare_asl_assets.ps1          # ASL alphabet thumbnail & manifest generator
├── lang/                                   # Language dictionaries
├── docs/                                   # Project reports & system service docs
├── storage/                                # Runtime logs, sessions, rate limits (.gitkeep)
└── tests/
    ├── run_tests.php                       # PHP backend & security tests
    └── sign_store_test.js                  # Node.js unit tests for CartStore & SignStateMachine
```

---

## 5. Production Admin Setup & Demo Accounts

> ⚠️ **SECURITY WARNING:** Never import `database/seeds/002_demo_seed.sql` or enable `DEMO_MODE => true` on a public production server.

### Creating a Production Admin Account
1. Import the migrations and `004_bunabet_menu.sql` (without `002_demo_seed.sql`).
2. Generate a strong bcrypt password hash locally:
   ```powershell
   php -r "echo password_hash('YOUR_STRONG_PASSWORD', PASSWORD_BCRYPT) . PHP_EOL;"
   ```
3. Run the following SQL in phpMyAdmin:
   ```sql
   INSERT INTO `users` (`name`, `email`, `password_hash`, `role`, `demo_balance`, `is_active`, `created_at`)
   VALUES ('Cafe Admin', 'admin@yourdomain.com', '<PASTE_BCRYPT_HASH_HERE>', 'admin', 0.00, 1, NOW());
   ```

### Local Development / Demo Accounts
When testing locally, import `database/seeds/002_demo_seed.sql` to create demo accounts (`admin@cafesign.local`, `cashier@cafesign.local`, `kitchen@cafesign.local`, `customer@cafesign.local`) and sample orders.
- See your local `database/seeds/DEMO_ACCOUNTS.md` (gitignored) for demo passwords.
- You can optionally set `'DEMO_MODE' => true` in `config/config.local.php` to enable the collapsible **"Viewing as"** role switcher pill for live presentations.

---

## 6. Local Setup with XAMPP

### Step 1: Place Project in XAMPP
Copy or clone the repository into `C:\xampp\htdocs\Cafe` (accessible at `http://localhost/Cafe`), or run PHP's built-in server from the project root:
```powershell
"C:\xampp\php\php.exe" -S localhost:8000 index.php
```

### Step 2: Create the Database
1. Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open `http://localhost/phpmyadmin`.
3. Create a database named `cafesign_db` with collation `utf8mb4_unicode_ci`.

### Step 3: Import Migrations & Seeds (In Exact Order)
In phpMyAdmin, select `cafesign_db` → **Import** in this order:
1. `database/migrations/001_initial_schema.sql`
2. `database/migrations/002_platform_enhancements.sql`
3. `database/migrations/003_order_number_counter.sql`
4. `database/seeds/001_catalog_seed.sql`
5. `database/seeds/004_bunabet_menu.sql` *(installs the 25-item buna bet menu, photos, and Hot/Cold options)*
6. *(Optional — local dev/demo ONLY)* `database/seeds/002_demo_seed.sql`

### Step 4: Configure Local Credentials
Copy `config/config.local.php.example` to `config/config.local.php` and set your local DB settings:
```php
<?php
return [
    'DEMO_MODE' => true, // Set false in production!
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

### Step 5: Open and Test
- Customer Home & Menu: `http://localhost:8000/` and `/menu`
- Sign Language Ordering: `http://localhost:8000/sign` (or `/sign?debug=1` to simulate signs without a camera)
- Staff & Admin Login: `http://localhost:8000/login`

---

## 7. Deployment to InfinityFree (FTP)

CafeSign is engineered to run smoothly on InfinityFree free hosting (PHP 8.4, MySQL, no SSH/Composer/Node.js):

1. **Upload Files:** Upload the repository contents directly into `htdocs/` via FTP or File Manager (do **not** upload `config/config.local.php`, `ai_training/`, or `scripts/`).
2. **Create MySQL Database:** In InfinityFree VistaPanel → **MySQL Databases**, create a database and note your host (`sqlXXX.infinityfree.com`), database name, username, and password.
3. **Import SQL in phpMyAdmin:** Select your InfinityFree database in phpMyAdmin and import the migration and seed files in the same order listed in Section 6 Step 3 (none of the files use `CREATE DATABASE` or `USE` statements).
4. **Configure Production Credentials:** Create `config/config.infinityfree.php` (or `config/config.local.php`) inside `htdocs/config/`:
   ```php
   <?php
   return [
       'DEMO_MODE' => false,
       'app' => [
           'env'   => 'production',
           'debug' => false,
       ],
       'db' => [
           'host'     => 'sqlXXX.infinityfree.com',
           'port'     => 3306,
           'dbname'   => 'if0_XXXXXXXX_cafesign',
           'user'     => 'if0_XXXXXXXX',
           'password' => 'YOUR_DB_PASSWORD',
       ],
   ];
   ```
5. **Verify Protection:** Confirm that visiting `/config/config.php` or `/app/` directly returns `403 Forbidden` via `.htaccess`.

---

## 8. Running Automated Tests

- **PHP Backend & Security Suite:**
  ```powershell
  "C:\xampp\php\php.exe" tests/run_tests.php
  ```
- **ASL CartStore & SignStateMachine Unit Tests (Node.js):**
  ```powershell
  node tests/sign_store_test.js
  ```
