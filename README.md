
# 🍽️ Golden Fork — Restaurant & Food Ordering System

A complete, production-style restaurant ordering platform: a customer-facing
website (browse, search, order, track) and a full admin management
dashboard, built entirely with **PHP, MySQL, and vanilla JavaScript** — no
frameworks, no fake data, no placeholder logic. Designed to run on XAMPP /
localhost and to be genuinely portfolio- and internship-demo-ready.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![PDO](https://img.shields.io/badge/DB%20Access-PDO%20%2B%20Prepared%20Statements-informational)
![License](https://img.shields.io/badge/License-MIT-green)



## Table of Contents

1. [Overview](#overview)
2. [Features](#features)
3. [Screenshots](#screenshots)
4. [Technologies](#technologies)
5. [Project Structure](#project-structure)
6. [Database Setup](#database-setup)
7. [XAMPP Setup & Installation](#xampp-setup--installation)
8. [Configuration](#configuration)
9. [Admin Login Instructions](#admin-login-instructions)
10. [Customer Login Instructions](#customer-login-instructions)
11. [Security](#security)
12. [Database Migrations](#database-migrations)
13. [Payment Gateway Note](#payment-gateway-note)
14. [Future Improvements](#future-improvements)
15. [Preparing This for a GitHub Portfolio](#preparing-this-for-a-github-portfolio)
16. [License](#license)



## Overview

Golden Fork is a two-sided system:

- **Customer website** — browse a 50+ item menu across 12 categories,
  filter by price/availability/rating, search, view detailed food pages
  with reviews, manage a live shopping cart, apply coupon codes, check
  out, and track an order through a visual status timeline.
- **Admin dashboard** — full CRUD for foods and categories (with image
  upload), order management with status updates and payment info,
  customer management with order-history drill-down, review moderation,
  contact message inbox, and a reporting suite (daily/weekly/monthly
  sales, top products, order-status breakdown, revenue by category).

Every part of it talks to a real MySQL database through PDO prepared
statements — there is no mock data layer to swap out later.

## Features

**Customer-facing**
- Responsive, modern UI (desktop, tablet, mobile) with a consistent
  header/footer across every page
- Homepage with hero, circular category showcase, featured dishes,
  a real (config-driven) free-delivery offer, and live customer reviews
- Menu with category filters, price ranges, in-stock/featured toggles,
  sorting, search, and pagination
- Food detail pages with reviews, ratings, related dishes, and a
  quantity selector
- Cart with real-time subtotal/discount/delivery/total, stock-aware
  quantity controls, and coupon code support
- Secure checkout with server-side stock re-validation and duplicate
  order prevention
- Order confirmation + full order history with a visual status tracker
  (Pending → Confirmed → Preparing → Ready → Out for Delivery →
  Delivered / Cancelled)
- Favorites, profile management, and a contact form

**Admin dashboard**
- Stat cards (revenue, orders, customers, low stock, etc.) and charts
  (7-day sales, orders by status, top-selling items, revenue summary)
- Food management: add/edit/delete, image upload or URL, category,
  price, stock, availability, featured flag
- Category management with image support
- Order management: search, filter by status, view full details and
  payment info, update status
- Customer management with per-customer order history
- Review moderation (show/hide/delete) with automatic rating
  recalculation
- Contact message inbox (read/unread)
- Reports: daily, weekly, monthly sales, top products, order status,
  revenue by category and payment method

## Screenshots

> Screenshots aren't included in this repository yet — add your own
> once you have the project running locally. A few tips for a
> portfolio-ready set:
>
> - Homepage (hero + featured dishes)
> - Menu page with filters open
> - A food detail page with reviews
> - Cart with a coupon applied
> - Order tracking timeline
> - Admin dashboard (stat cards + charts)
> - Admin food management table
>
> Save them under `assets/screenshots/` and reference them here, e.g.:
> `![Homepage](assets/screenshots/homepage.png)`

## Technologies

| Layer | Stack |
|---|---|
| Backend | PHP 8.1+ (procedural, no framework) |
| Database | MySQL / MariaDB (InnoDB, foreign keys, transactions) |
| Data access | PDO with prepared statements (`ATTR_EMULATE_PREPARES` off) |
| Frontend | HTML5, CSS3 (custom design system, no Bootstrap), Vanilla JavaScript |
| AJAX | Fetch API for cart/favorites, JSON endpoints |
| Charts | Chart.js (admin dashboard + reports) |
| Icons / Fonts | Font Awesome 6, Google Fonts (Playfair Display + Poppins) |
| Server | Apache (via XAMPP) |

## Project Structure

```
restaurant-food-ordering/
├── index.php                  Home page
├── menu.php                   Full menu: search, filters, sort, pagination
├── food-details.php           Single food page with reviews
├── cart.php                   Shopping cart + coupon
├── checkout.php               Checkout + secure order placement
├── order-confirmation.php     Post-order confirmation
├── login.php / register.php / logout.php
├── about.php / contact.php / privacy.php / terms.php / 404.php
├── config/
│   ├── config.php             Bootstrap: session, constants, env
│   └── database.php           PDO connection
├── includes/
│   ├── functions.php          Helpers (money, cart, CSRF, coupons, ratings...)
│   ├── auth.php                Customer + admin auth helpers
│   ├── header.php / navbar.php / footer.php
│   ├── food-card.php          Reusable food card partial
│   └── customer-sidebar.php
├── customer/
│   ├── profile.php            Edit profile + change password
│   ├── orders.php             Order history + live tracking + cancel
│   └── favorites.php
├── ajax/
│   ├── cart-action.php        Add/update/remove/clear cart (JSON)
│   └── favorite-action.php    Toggle favorites (JSON)
├── setup-check.php            Localhost-only DB check + admin/chef password reset (delete when done)
├── INSTALL_AM.md              Amharic install & testing guide
├── admin/
│   ├── login.php / logout.php
│   ├── chef.php               Kitchen page (chef: Confirmed → Preparing → Ready)
│   ├── index.php              Dashboard: stats + Chart.js graphs
│   ├── foods.php / food-add.php / food-edit.php
│   ├── categories.php
│   ├── orders.php             List + detail + status updates
│   ├── customers.php / customer-details.php
│   ├── reviews.php            Hide/delete reviews
│   ├── contacts.php           Contact form submissions
│   ├── settings.php           Admin profile/password
│   ├── reports.php            Daily/weekly/monthly reports
│   └── includes/              Admin layout partials
├── assets/
│   ├── css/style.css          Full responsive design system
│   ├── js/main.js             Nav, dropdowns, AJAX cart, ratings
│   └── images/                Uploaded food/category images
└── database/
    ├── restaurant_db.sql      Full schema + seed data
    └── migrations/            Incremental migrations for existing installs
```

## Database Setup

**Easiest:** open `http://localhost/restaurant-food-ordering/install.php` (localhost only) and press *Install database*. It builds the database with PHP, shows any SQL error, and verifies the admin/chef logins. Delete `install.php` afterwards.

1. Open **phpMyAdmin**: http://localhost/phpmyadmin
2. Click the **Import** tab, choose `database/restaurant_db.sql`, and
   click **Go**. This creates the `restaurant_db` database with all
   tables (users, admins, categories, foods, addresses, orders,
   order_status_history, order_items, payments, coupons, reviews,
   favorites, contacts) plus seed data: categories, menu items with
   photos, 3 demo coupons, one admin account and one chef account.
   The file is safe to import more than once (nothing is dropped; admin and
   chef passwords are reset to `Admin@123` / `Chef@123`).

   Or from a terminal:
   ```
   mysql -u root -p < database/restaurant_db.sql
   ```
3. If you already imported an earlier version of this database, see
   [Database Migrations](#database-migrations) instead of
   re-importing — that preserves your existing data.

## XAMPP Setup & Installation

1. Install XAMPP (PHP 8.1+, MySQL/MariaDB) from
   https://www.apachefriends.org/
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Copy the entire `restaurant-food-ordering` folder into your XAMPP
   `htdocs` directory:
   - **Windows:** `C:\xampp\htdocs\restaurant-food-ordering`
   - **macOS:** `/Applications/XAMPP/htdocs/restaurant-food-ordering`
   - **Linux:** `/opt/lampp/htdocs/restaurant-food-ordering`
4. Import the database — see [Database Setup](#database-setup) above.
5. Visit **http://localhost/restaurant-food-ordering/index.php**

## Configuration

All configuration lives in `config/config.php` and `config/database.php`
— no `.env` file or build step required.

- **Database credentials** (`config/database.php`): defaults to
  XAMPP's standard `root` user with no password. Update `DB_HOST`,
  `DB_NAME`, `DB_USER`, `DB_PASS` if yours differs.
- **Environment** (`config/config.php`): `APP_ENV` is `'development'`
  by default (on-screen PHP errors). Set it to `'production'` before
  deploying anywhere public — see [Security](#security) for what that
  changes.
- **Site settings**: `SITE_NAME`, `DELIVERY_FEE`, and
  `FREE_DELIVERY_THRESHOLD` are also defined in `config/config.php`.

## Admin & Chef Login Instructions

## Admin & Chef Login Instructions

1. Go to `/admin/login.php` (staff of every role use this page).
2. Sign in using your authorized staff credentials.

| **Role** | **Username** | **Email** | **Password** |
| -------- | ------------ | ------- | -------- |
| Admin | `Hidden` | `Hidden` | `********` |
| Chef | `Hidden` | `Hidden` | `********` |

> For security reasons, staff login credentials are not displayed publicly.

   A chef is taken to the kitchen page and cannot open any other admin
   page (enforced server-side).

3. **Change this password immediately** after first login via
   **Admin → Settings → Change Password** — especially before
   deploying this anywhere reachable outside your own machine.
4. **Can't log in?** Open `http://localhost/restaurant-food-ordering/setup-check.php`
   (only works on the same computer), check that all tables are found,
   and press *Reset admin + chef passwords*. Delete that file afterwards.
5. From the dashboard you can manage foods, categories, orders,
   customers, reviews, messages, and view reports from the sidebar.

## Customer Login Instructions

There's no seeded demo customer — registration takes a few seconds:

1. Go to `/register.php` and create an account (any email/password —
   passwords need 6+ characters and are hashed with `password_hash()`).
2. You're logged in immediately after registering.
3. Browse the menu, add items to your cart, and check out with **Cash
   on Delivery** — try coupon code `WELCOME10` (10% off orders $15+)
   at checkout.
4. Track your order live from **My Orders**, including the visual
   status timeline.

## Security

- All database queries use **PDO with prepared statements** — no raw
  string interpolation anywhere in the codebase.
- Passwords hashed with `password_hash()`, verified with
  `password_verify()`, and auto-upgraded on login if the algorithm's
  cost factor changes.
- Every form includes a **CSRF token**, verified server-side; AJAX
  endpoints verify it too.
- All output is escaped via `htmlspecialchars()` (the `e()` helper) —
  audited across every template with no gaps found.
- Login is rate-limited (5 attempts → temporary lockout) for both
  customers and admins.
- Uploaded images are validated by extension **and** real MIME type,
  size-capped, and renamed to prevent path traversal.
- Session cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` over
  HTTPS; `.htaccess` sends CSP/X-Frame-Options/X-Content-Type-Options
  headers and blocks direct access to `/database`, `/logs`, `.sql` files.
- Checkout uses a one-time server-side token (separate from CSRF) to
  prevent duplicate orders from a double-click or resubmission.
- Stock, coupon usage, and order cancellation use row-level locking
  (`SELECT ... FOR UPDATE`) inside transactions, so concurrent
  requests can't oversell the same limited stock or coupon use.
- Favorites and reviews have database-level `UNIQUE` constraints
  backing their app-level duplicate checks.
- Deleting a food item preserves historical order records
  (`order_items.food_id` is `ON DELETE SET NULL`, not `CASCADE`).
- The full admin panel sends `noindex, nofollow` and is blocked in
  `robots.txt`; private customer pages (cart, checkout, orders,
  profile) are `noindex` too.

### Going to production

Open `config/config.php` and set:
```php
define('APP_ENV', 'production');
```
This disables on-screen PHP errors (logged to `logs/php-error.log`
instead) and hides raw exception details from the database-connection
error page.

## Database Migrations

If you already imported the database in an earlier session and don't
want to lose your test data, run these in order instead of
re-importing — each is safe to run more than once:

```
mysql -u root -p restaurant_db < database/migrations/001_add_coupons.sql
mysql -u root -p restaurant_db < database/migrations/002_add_category_image.sql
mysql -u root -p restaurant_db < database/migrations/003_unique_reviews.sql
mysql -u root -p restaurant_db < database/migrations/004_preserve_order_items.sql
mysql -u root -p restaurant_db < database/migrations/005_roles_addresses_status_history.sql
```

| Migration | Adds |
|---|---|
| `001_add_coupons.sql` | `coupons` table (3 demo codes) + `coupon_code`/`discount` columns on `orders` |
| `002_add_category_image.sql` | Optional `image` column on `categories` |
| `003_unique_reviews.sql` | DB-level constraint limiting one review per user per food item |
| `004_preserve_order_items.sql` | Stops food deletion from wiping historical order line items |
| `005_roles_addresses_status_history.sql` | `chef` role + demo chef, `addresses`, `order_status_history`, `orders.address_id` |

A fresh import of `restaurant_db.sql` already includes all of the above.

## Payment Gateway Note

This system implements **Cash on Delivery** only, by design. The
"Credit / Debit Card" option is visible at checkout and clearly
labeled **"Not yet implemented"** — selecting it is blocked
server-side, not just hidden in the UI. Integrating a real gateway
(Stripe, Chapa, Telebirr, etc.) would replace that block with an API
call inside the existing checkout transaction.

## Future Improvements

Realistic next steps for this project, roughly in order of impact:

- **Real payment gateway integration** (Stripe/PayPal/local providers)
  to replace Cash-on-Delivery-only
- **Real-time order updates** for customers (WebSockets or polling)
  instead of manual refresh on the tracking page
- **Email/SMS notifications** on order status changes
- **Admin coupon management UI** — coupons are currently seeded via
  SQL only, with no create/edit screen
- **Delivery driver assignment + live map tracking**
- **Multi-language support** (i18n) for the customer-facing site
- **Image optimization pipeline** (WebP conversion, responsive
  `srcset`) for uploaded food photos
- **Automated tests** (PHPUnit for business logic, Cypress/Playwright
  for critical customer flows like checkout)
- **Loyalty points / repeat-customer discounts**
- **CI/CD + Docker Compose** setup for easier local onboarding and
  deployment
- **Multi-restaurant / multi-branch support** if scaling beyond a
  single location

## Preparing This for a GitHub Portfolio

1. **Don't commit real data.** Replace any personal phone
   numbers/emails in `database/restaurant_db.sql` seed data with
   placeholders, and change the default admin password.
2. **Add screenshots or a short GIF** of the ordering flow and admin
   dashboard near the top of this README — see
   [Screenshots](#screenshots).
3. **Live demo link.** If deployed (InfinityFree, a small VPS, or
   Railway with a MySQL add-on), link it at the top — this matters
   more to freelance clients than the code itself.
4. **Repo description & topics.** Use GitHub's description field plus
   topics like `php`, `mysql`, `pdo`, `restaurant`, `food-ordering`,
   `ajax` for discoverability.
5. **Pin it** on your profile and mention the admin dashboard
   explicitly — reviewers often skim only the customer-facing site.

## License

MIT — free to use, modify, and learn from. Add a `LICENSE` file with
the standard MIT text if you plan to share this publicly.

## Roles & Order Workflow

| Role | Can do |
|---|---|
| Customer | Order, view own orders only, cancel while Pending/Confirmed |
| Chef | See Confirmed/Preparing orders; Confirmed → Preparing → Ready |
| Admin / Super admin | Everything above plus full dashboard; Pending → Confirmed, Ready → (Out for Delivery) → Delivered, cancel, payment status |

Status flow: **Pending → Confirmed → Preparing → Ready → Delivered**
("Out for Delivery" is an optional step between Ready and Delivered).
Every change goes through `transition_order_status()` in
`includes/functions.php`, which checks the role, logs the change to
`order_status_history`, marks Cash-on-Delivery payments `paid` on
delivery and restores stock on cancel.

Install/testing steps in Amharic: `INSTALL_AM.md`.

# restaurant-food-ordering
Restaurant and food ordering management system
 65e72c3949af7683dc303e90bf4d91c126edebc2
