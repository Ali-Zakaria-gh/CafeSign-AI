# CafeSign — Complete System Services Documentation

CafeSign is a web-based smart cafe ordering and operations platform designed for accessibility (touch ordering + in-browser American Sign Language recognition). It runs on plain PHP 8.x, MySQL/MariaDB, and vanilla HTML/CSS/JavaScript with zero server-side AI or Node.js dependencies.

---

## 1. Customer & Guest Services (Public & Registered)

### 1.1 Home & Role Navigation (`/`)
- Displays available demo balance (`100.00 SAR` for guests, account balance for registered customers).
- Quick entry points for **Touch Ordering** (`/menu`), **Sign Language Ordering** (`/sign`), and **Order Tracking** (`/orders/track`).
- **Choose Your Role** section linking directly to Customer, Cashier, Kitchen, and Admin portals.

### 1.2 Touch Menu & Item Customization (`/menu`, `/api/menu`)
- **Catalog Browsing:** 5 categories (`Hot Drinks`, `Cold Drinks`, `Tea, Juice & Water`, `Bakery & Sandwiches`, `Desserts & Chocolate`) and 25 menu items.
- **Live Search & Category Filtering:** Instant client-side search and category filter pills.
- **Customization Modal:** Select item options (`Size`, `Milk Type`, `Sugar Level`, `Temperature`, `Extras`), quantity, and special notes.
- **JSON Catalog API (`GET /api/menu`):** Exposes active items and options for frontend/AI menu mapping.

### 1.3 In-Browser Sign Language Ordering (`/sign`, `POST /api/sign/order`)
- **100% Client-Side AI Processing:** Uses MediaPipe Hands + TensorFlow.js (`public/model/model.json`, `v1.2` Conv1D + Bidirectional LSTM, input shape `[1, 40, 288]`) via browser webcam (`requestAnimationFrame`). Video is never uploaded or stored on the server.
- **34-Class ASL Vocabulary (`public/model/classes.json`):** Supports items (`coffee`, `tea`, `water`, `cake`, `cookie`, `pie`, `bread`, `dessert`), sizes (`small`, `big`), temperatures/modifiers (`hot`, `cold`, `ice`, `warm`, `milk1`, `milk2`, `vanilla`, `chocolate`, `sweet`, `less`), quantity (`more`), and controls (`yes`, `no`, `check`, `pay`).
- **Preprocessing & Stability:** Per-hand wrist-relative normalization (`72` features/hand = `63` normalized coords + `5` tip distances + `4` joint angles) + temporal velocities (`144` static + `144` delta = `288` features/frame), dual-handedness mirror auto-check, uniform 40-frame resampling, and 2-of-3 majority voting.
- **Rule-Based Sentence Builder & DB Mapping:** Builds structured order phrases (e.g. `Small hot coffee`), maps them to real `menu_items` and `item_options` via `/api/menu`, and submits to `POST /api/sign/order` with `source = 'sign'` and `sign_sessions` metadata.
- **Touch Fallback:** Always provides a direct fallback button back to `/menu` if camera permission is denied or unavailable.

### 1.4 Shopping Cart & Checkout (`/cart`, `/cart/add`, `/cart/update`, `/cart/remove`, `/checkout`, `/checkout/submit`)
- Session-backed cart with item quantity updates, item removal, and option-level line totals.
- **Order Types:** `Dine-In` or `Takeaway`.
- **Payment Methods:**
  - **Simulated Demo Balance (`demo_balance`):** Atomic server-side balance check and deduction inside a database transaction (`Order::createOrder()`). Rejects orders exceeding available balance.
  - **Cash / Card at Counter (`cash`):** Creates order immediately with `paid_at = NULL` (`pending` payment) for cashier collection.
- **Server-Side Price Integrity:** All item and option prices are strictly recalculated on the server from the database.

### 1.5 Digital Receipt & Live Order Tracking (`/order/{order_number}`, `/api/order/status/{order_number}`, `/orders/track`)
- **Live Preparation Stepper:** Polls `GET /api/order/status/{order_number}` every few seconds to update status (`Received` → `Preparing` → `Ready` → `Completed` / `Cancelled`).
- **Ready Pickup Alert:** Visual alert banner, optional browser audio alert, and print receipt action.
- **Guest Security Token:** Guest orders generate a unique `guest_token`; viewing or polling another guest's order without a valid token or matching session returns `403 Forbidden`.
- **Order Lookup (`/orders/track`):** Search by order number and optional security token, plus quick links to recent session orders.

### 1.6 Customer Account & Re-Order (`/register`, `/customer/orders`, `/customer/reorder/{order_number}`)
- **Registration (`/register`):** Creates a customer account with a `100.00 SAR` welcome demo balance.
- **Order History (`/customer/orders`):** Lists past orders with itemized breakdowns and statuses.
- **One-Click Re-Order (`POST /customer/reorder/{order_number}`):** Copies items and options from a previous order back into the active cart and redirects to `/checkout`.

---

## 2. Cashier Services (`/staff/cashier`)
*Accessible to roles: `cashier`, `admin`*
- **Live Queue Dashboard:** Displays active orders, sign language orders count, pending cash orders count, and completed orders/revenue today.
- **Queue Filters:** Filter by `All`, `Pending Payment`, `Active`, `Received`, `Preparing`, `Ready`, or `Completed`.
- **Cash Collection (`POST /staff/order/collect-cash`):** Marks counter cash/card orders as paid (`paid_at = NOW()`, `payments.status = 'paid'`).
- **Order Lifecycle Controls (`POST /staff/order/status`):** Advance orders (`Start Preparing`, `Mark Ready`, `Complete & Deliver`) or cancel orders prior to preparation.
- **Sign Language Highlight:** Highlights `sign` orders with the recognized sign sentence.
- **Lightweight Polling (`GET /api/staff/orders/poll`):** Uses queue version hashing (`?v=`) to return a minimal `{"changed": false}` payload when nothing changed, and pauses automatically when the browser tab is hidden (`document.hidden`).

---

## 3. Barista / Kitchen Display Services (`/staff/kitchen`)
*Accessible to roles: `kitchen`, `admin`*
- **Kitchen Display System (KDS):** Card-based view of active orders (`received`, `preparing`, `ready`) with elapsed minute timers (color-coded green / amber / red).
- **Large Touch Action Buttons:** `Start Preparing`, `Mark Ready`, `Complete & Deliver`.
- **Order & Item Notes + Sign Badges:** Highlights special item notes, order notes, and Sign Language (ASL) order sentences.
- **Lightweight Polling & Sound Alerts:** Polls `/api/staff/orders/poll` every 3 seconds with `?v=` version check, pauses when hidden, and supports sound alert toggle.

---

## 4. Administrator Services (`/admin`)
*Accessible to role: `admin`*
- **Overview Dashboard (`/admin`):** Total completed sales, total orders, sign language orders, registered customers, top-selling items, and recent orders.
- **Menu & Category Management (`/admin/menu`):**
  - **Item CRUD (`/admin/menu/save`, `/admin/menu/delete`):** Add, edit, and delete menu items with server-side validation.
  - **Image Upload:** Validates `JPG` / `PNG` / `WEBP` via `finfo` MIME inspection (max `2 MB`), stores in `public/uploads/menu/`, and blocks script execution via `public/uploads/.htaccess`.
  - **Instant Availability Toggle (`/admin/menu/toggle-availability`):** Toggle items between `Available` and `Sold Out`.
  - **Category CRUD (`/admin/categories/save`, `/admin/categories/delete`):** Create categories and delete empty categories.
- **Staff & User Management (`/admin/staff`, `/admin/staff/save`):** Create and edit `cashier`, `kitchen`, `admin`, and `customer` accounts with `bcrypt` password hashing.
- **Sales Reports & CSV Export (`/admin/reports`, `/admin/reports/export.csv`):** Filter orders (`All Time`, `Today`, `Last 7 Days`, `Last 30 Days`), inspect order metrics, and export UTF-8 BOM CSV files compatible with Microsoft Excel.
- **Sign Vocabulary Overview (`/admin/vocabulary`):** Displays active ASL vocabulary entries, semantic types, and in-browser model status.

---

## 5. Authentication & Security Services
- **Role-Based Access Control (`Auth::requireRole`):** Enforces `guest`, `customer`, `cashier`, `kitchen`, and `admin` permissions across all routes (`403 Forbidden` or `/login` redirect).
- **CSRF Protection (`Csrf::validate`):** Validates CSRF tokens on all state-changing POST requests and APIs.
- **Login Rate Limiting (`AuthController::login`):** Sliding-window protection (max 5 failed attempts per 5 minutes per IP + email in `storage/rate_limits/`).
- **Server-Enforced Order State Machine (`Order::updateStatus`):** Permits only valid transitions (`received` → `preparing`/`cancelled`, `preparing` → `ready`, `ready` → `completed`).
- **SQL Injection & XSS Protection:** Uses PDO prepared statements everywhere and `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` via `e()`.
- **Directory Protection (`.htaccess` & `index.php`):** Blocks direct HTTP access to `app/`, `config/`, `database/`, `storage/`, `tests/`, `docs/`, and dotfiles.
