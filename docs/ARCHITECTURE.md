# CafeSign - Architecture and Design Documentation

## 1. Overview and Design Philosophy

CafeSign is structured as a **Zero-Dependency Lightweight MVC Framework** in modern PHP 8.2+.
Because the target production environment is a free shared host (InfinityFree) with strict constraints (no command-line access, no Node.js/Composer on server, fixed `htdocs` document root, request/CPU rate limits), the architecture adheres to the following principles:

1. **Lightweight Execution:** No hefty framework overhead (no Laravel or Symfony bloat). Execution cycles are minimized for low memory footprint and rapid response times.
2. **Unified Document Root with Strict Directory Cloaking:** Since InfinityFree does not allow setting a `/public` subfolder as the document root, all code lives within the web root, but internal folders (`app/`, `config/`, `database/`, `storage/`, `tests/`, `docs/`) are hard-blocked via `.htaccess` rewrite and authorization rules.
3. **Prepared Statements Exclusively:** All SQL queries strictly utilize parameterized PDO statements, completely eliminating SQL injection vectors.
4. **Context-Aware I18n and Accessibility:** The interface dynamically adapts between Arabic (`dir="rtl"`, Cairo font family) and English (`dir="ltr"`, Inter font family).

---

## 2. Directory Layout and Roles

```text
Cafe/
├── .htaccess             # Front controller rewrite & directory protection
├── index.php             # Unified front controller and application bootstrapper
├── config/
│   ├── config.php        # Base committed config (app, i18n, cafe defaults)
│   └── config.local.php  # Environment-specific overrides (DB credentials, debug mode)
├── app/
│   ├── Core/             # Core infrastructure (Database, Router, Controller, View,
│   │                     # Session, Auth, Csrf, Request, I18n)
│   ├── Controllers/      # Request handlers (Home, Menu, Auth, Staff, Admin)
│   ├── Models/           # Database abstraction and business logic (User, Category, MenuItem)
│   └── Views/            # HTML templates with layout inheritance
├── database/
│   ├── migrations/       # Versioned SQL DDL files (all 11 core tables)
│   └── seeds/            # Initial demo seed data (users, categories, items, options)
├── lang/
│   ├── ar.php            # Arabic language dictionary
│   └── en.php            # English language dictionary
├── public/
│   ├── css/app.css       # Unified design tokens, mobile-first layouts, RTL overrides
│   ├── js/app.js         # Vanilla interactive logic (language switcher, drawer menus)
│   └── images/           # Visual assets
├── storage/              # Runtime logs and cache (blocked from web access)
├── tests/                # Standalone automated tests (CLI-runnable)
└── docs/                 # Architectural specifications and prompt logs
```

---

## 3. Request Lifecycle

```text
[ Browser / Phone Client ]
           │
           ▼
[ Apache Web Server / .htaccess ]
     │ Check: Is file in public/? (Serve static file directly)
     │ Check: Is target in app/config/database/storage/docs? (Return 403 Forbidden)
     │ Fallback: Rewrite to index.php
           │
           ▼
[ index.php (Front Controller) ]
     ├─ 1. Register Error/Exception Handlers
     ├─ 2. Start Secure Session (Session::start())
     ├─ 3. Initialize I18n (detect locale from ?lang= or session)
     ├─ 4. Dispatch URL via Router
           │
           ▼
[ Router Middleware / Auth Guard ]
     ├─ Check: Does route require authentication?
     ├─ Check: Does user's role match route permission (customer|cashier|kitchen|admin)?
     │   └─ If unauthorized: Redirect to /login or return 403
           │
           ▼
[ Controller Action ]
     ├─ Validate CSRF tokens on POST requests
     ├─ Query Models using PDO prepared statements
     ├─ Select Layout (customer, staff, or admin)
     └─ Render View or return JSON response
           │
           ▼
[ Browser Response (HTML5 or JSON) ]
```

---

## 4. Security Architecture

1. **SQL Injection Defense:** All database interactions flow through `app/Core/Database.php` using PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
2. **Cross-Site Request Forgery (CSRF):** `app/Core/Csrf.php` generates cryptographically secure 256-bit tokens per session. Every non-GET form submission is verified before processing.
3. **Session Hardening:** Cookies are configured with `HttpOnly`, `SameSite=Lax`, standard path scoping, and automatic session regeneration (`session_regenerate_id(true)`) upon role or privilege changes.
4. **Cross-Site Scripting (XSS):** All dynamic strings in views are rendered through an escaping helper `e()` which utilizes `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')`.
5. **Information Disclosure Prevention:** The global exception handler captures uncaught errors. When `app.debug` is `false`, a friendly error page is presented and details are logged internally to `storage/logs/error.log`.

---

## 5. Localization (I18n) & Accessibility (A11y)

- **Language Resolution:** The user's active locale is stored in session and can be updated anytime via `/lang/{code}` or `?lang={code}`.
- **RTL / LTR Directionality:** The `I18n::dir()` helper sets the HTML root `<html dir="rtl" lang="ar">` for Arabic, causing the CSS stylesheet to invert margins, paddings, and flex/grid orientations automatically.
- **Touch Target Sizing:** In accordance with `ACC-01` and `ACC-02`, primary interactive targets (buttons, card toggles, quantity steppers) adhere to a minimum physical bounding box of `44px x 44px`.

---

## 6. Database Entity Overview

The schema is defined across 11 distinct entities:

1. **`users`**: Account identity, hashed passwords, roles (`customer`, `cashier`, `kitchen`, `admin`), and simulated demo balance.
2. **`categories`**: Menu classification with bilingual labels and numeric sort ordering.
3. **`menu_items`**: Menu catalog items with bilingual names, descriptions, prices, image references, and availability flags.
4. **`item_options`**: Modifiers associated with items (size, milk type, sugar level, temperature, extras) with incremental price modifiers.
5. **`orders`**: Order tickets capturing source (`touch` vs `sign`), type (`dine_in` vs `takeaway`), status lifecycle (`received` -> `preparing` -> `ready` -> `completed` / `cancelled`), and totals.
6. **`order_items`**: Line items within an order with quantity and snapshot unit prices.
7. **`order_item_options`**: Chosen modifiers for an order item.
8. **`payments`**: Simulated payment transaction logs maintaining audit balances.
9. **`sign_vocabulary`**: Closed cafe vocabulary catalog of 21 American Sign Language (ASL) signs (`coffee`, `tea`, `milk`, `water`, `juice`, `espresso`, `cappuccino`, `latte`, `hot`, `cold`, `ice`, `small`, `large`, `more`, `cake`, `biscuit`, `chocolate`, `yes`, `no`, `bill`, `thank you`), trained on the public **ASL Citizen** dataset.
10. **`sign_sessions`**: Recognition event telemetry and sentence builder output (camera processing and recognition run strictly in-browser; video is never uploaded or stored, and touch ordering is always available as a fallback).
11. **`gesture_samples`**: Reserved schema table (unused — we record no user data ourselves; training data comes solely from ASL Citizen).
12. **`model_versions`**: Evaluation logs and active status for in-browser ASL gesture models.
