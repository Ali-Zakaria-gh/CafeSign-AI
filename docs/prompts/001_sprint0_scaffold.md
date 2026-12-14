# Prompt Log #001: Project Foundation & Architecture Scaffold

- **Date:** 2026-10-19
- **Requirement IDs:** AUTH-01, AUTH-02, AUTH-03, MENU-01, MENU-02, MENU-03, MENU-04, ACC-01, ACC-02
- **Tool and Model:** Google Antigravity (Gemini 3.8 Flash)
- **Reviewer:** Mohanad Al Shareet / Ali Zakaria Al-Ghadeer

## Prompt Full Text
> Scaffold CafeSign foundation: a mobile-first cafe ordering web system using plain PHP 8.x + PDO, MySQL (MariaDB), vanilla HTML/CSS/JS with zero build step, complying with InfinityFree and XAMPP hosting constraints. Create project structure, database migrations, seed data, core MVC infrastructure, mobile-first design tokens with RTL support, sample working pages (customer home, bilingual menu, staff/admin login and dashboards), and automated tests.

## Result Summary
- Established clean, modular directory structure.
- Configured root `.htaccess` with folder isolation and rewrite rules.
- Set up committed default configuration and git-ignored local override mechanism.
- Created `README.md` and `docs/ARCHITECTURE.md`.
- Implemented comprehensive SQL schema migrations and seed dataset.
- Developed zero-dependency MVC core (Router, Session, Auth, Csrf, I18n, Base Controller/Model/View).
- Built high-contrast, accessible CSS design system for 360px/768px/1280px viewports.
- Created working bilingual customer menu and role-guarded staff/admin dashboards.

## Problems Found and Fixes
- *Constraint Check:* Standard framework routing requires a separate `public/` document root. In InfinityFree, document root is locked to `htdocs/`. Fixed by using a root front controller with Apache rewrite rules that explicitly return `403 Forbidden` for internal folders (`app/`, `config/`, etc.).
- *Environment Variables:* `.env` files are unsupported without Composer libraries or server configuration. Resolved by using native PHP config array merging (`config.php` and `config.local.php`).
