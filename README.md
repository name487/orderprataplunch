# Pratap Lunch Home – QR Table Ordering

Table ordering system for **Pratap Lunch Home**, Fort, Mumbai. Guests scan the QR code on their table, browse the food and bar menu and place orders from their phone. The waiter confirms each order, the kitchen and bar see their items on a live display, and the waiter settles the bill.

Built with **Laravel 13** (PHP 8.3) and **MySQL / MariaDB**.

---

## Contents

1. [How an order flows](#how-an-order-flows)
2. [Staff roles](#staff-roles)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Running the app](#running-the-app)
6. [Pages and routes](#pages-and-routes)
7. [Project structure](#project-structure)
8. [Database](#database)
9. [Testing](#testing)
10. [Going live](#going-live)

---

## How an order flows

```
Guest scans table QR  ─▶  Menu  ─▶  Cart  ─▶  Place order
                                                  │
                                                  ▼
                              Waiter: accept (or reject) the order
                                                  │
                                       Waiter: confirm and send
                                ┌─────────────────┴─────────────────┐
                                ▼                                   ▼
            Kitchen display (food)                     Bar display (drinks)
            new → accepted → preparing → ready         new → preparing → ready → served
                                │
                                ▼
                     Waiter: mark food served
                                │
                                ▼
       Guest: Request Bill  ─▶  Waiter: take payment  ─▶  Waiter: close the table
```

1. **Scan.** Each table has a QR code (Admin → Tables & QR) that opens `/menu?t=<table token>`. The scan opens a *table session*, the table's running bill. Several phones can join the same table. If **Admin → Settings → Table selection** is on, guests can also pick their table by hand on the menu page. This is meant for testing only; turn it off for real use, so only the QR code opens a table.
2. **Browse and order.** Guests filter by Food / Bar, category, search and "Veg only", choose size, spice level and customisations, then place the order. Prices always come from the server, never from the phone. Items switched off in Admin → Menu are not shown to guests.
3. **Waiter approval.** New orders arrive as *Pending* on the waiter dashboard. The waiter accepts or rejects them, and can change quantities, add items or notes before sending them to the kitchen and bar (a *KOT*, kitchen order ticket). Reducing a sent item, removing an item or giving a refund needs the **manager PIN** when done by a waiter.
4. **Kitchen and bar.** Each station sees only its own items and moves them through its steps. The waiter marks ready food as served.
5. **Guest requests.** From the bell button guests can call the waiter, ask for water, cutlery, assistance or the bill (with their preferred payment method).
6. **Bill and close.** The waiter records payments (Cash, UPI, Pay at Counter, …). A table can only be closed once nothing is pending, everything is served and the balance is zero.

Taxes and service charge (Admin → Settings) are added to the bill: food tax and liquor tax are set separately. Alcohol can be shown on the menu without being orderable online (**Settings → alcohol ordering**). When it is orderable, guests must confirm their age.

All screens refresh every 3 seconds, so new orders and status changes appear without reloading.

---

## Staff roles

Each role signs in on its own page (`/login-<role>`) and lands on its own screen.

| Role | Signs in at | Can use |
|---|---|---|
| **Admin** | `/login-admin` | Everything, including Staff accounts and clearing orders |
| **Manager** | `/login-manager` | Everything except Staff accounts |
| **Waiter** | `/login-waiter` | Waiter dashboard: approve orders, requests, bills |
| **Kitchen** | `/login-kitchen` | Kitchen display (food items) |
| **Bar** | `/login-bar` | Bar display (drinks) |

After five wrong passwords, that username is blocked for 5 minutes on that network address.

---

## Requirements

- PHP **8.3+** with the `pdo_mysql` extension
- Composer 2
- **MySQL 8 or MariaDB 10.4+**: the ordering system's SQL does not run on SQLite
- Node.js is **not** needed to run the site: the pages use plain CSS and JavaScript from `public/assets`

On Windows, [XAMPP](https://www.apachefriends.org/) provides PHP and MariaDB.

---

## Installation

**1. Get the code and install PHP packages**

```bash
git clone https://github.com/name487/orderprataplunch.git
```

```bash
cd orderprataplunch
```

```bash
composer install
```

**2. Create the environment file and app key**

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

**3. Create the database**

Create an empty database named `pratapf_qr` (utf8mb4), for example in phpMyAdmin or with:

```bash
mysql -u root -e "CREATE DATABASE pratapf_qr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Check the connection settings in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pratapf_qr
DB_USERNAME=root
DB_PASSWORD=
```

**4. Create the tables and load the restaurant data**

```bash
php artisan migrate --seed
```

This loads the settings, 26 categories, 379 menu items, 10 tables (01–10) and 5 staff accounts.

To also load the past orders and payments from the original database:

```bash
php artisan db:seed --class=OrderSeeder
```

> **Already have the `pratapf_qr` database from the old PHP version?** Point `.env` at it and run `php artisan migrate`. Tables that already exist are left as they are, with their data; only Laravel's own tables (sessions, cache, jobs) are added. Running the seeders again never duplicates rows.

---

## Running the app

```bash
php artisan serve
```

Open <http://127.0.0.1:8000>.

| | Address |
|---|---|
| Home page | <http://127.0.0.1:8000/> |
| Guest menu | <http://127.0.0.1:8000/menu> |
| Staff logins | <http://127.0.0.1:8000/login> |

**Default staff accounts** (change these before going live, in Admin → Staff):

| Username | Password |
|---|---|
| `admin` | `admin123` |
| `manager` | `manager123` |
| `waiter` | `waiter123` |
| `kitchen` | `kitchen123` |
| `bar` | `bar123` |

Default manager PIN: `1961` (Admin → Settings).

**Testing on phones:** phones cannot open `127.0.0.1`. Start the server on your network address and use that address in Admin → Tables & QR → *Menu address in QR* before printing the codes:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

---

## Pages and routes

All routes are in `routes/web.php` (`php artisan route:list`).

| URL | Page | View |
|---|---|---|
| `/` | Home | `index.blade.php` |
| `/menu` | Guest menu and ordering | `menu.blade.php` |
| `/login` | Choose a staff login | `login.blade.php` |
| `/login-{role}` | Sign in (admin, manager, waiter, kitchen, bar) | `staff-login.blade.php` |
| `/admin` | Dashboard: today's sales, orders, open tables | `admin.blade.php` |
| `/waiter` | Waiter dashboard | `waiter.blade.php` |
| `/kitchen` | Kitchen display | `kitchen.blade.php` |
| `/bar` | Bar display | `bar.blade.php` |
| `/admin-menu` | Menu items, prices, photos, availability (75 per page) | `admin-menu.blade.php` |
| `/admin-categories` | Menu categories | `admin-categories.blade.php` |
| `/admin-tables` | Tables and printable QR codes | `admin-tables.blade.php` |
| `/admin-orders` | Order history, cancel orders | `admin-orders.blade.php` |
| `/admin-staff` | Staff accounts (admin only) | `admin-staff.blade.php` |
| `/admin-reports` | Sales and payment reports, CSV export | `admin-reports.blade.php` |
| `/admin-settings` | Taxes, payment methods, ordering rules, PIN | `admin-settings.blade.php` |
| `POST /api?a=<action>` | JSON API used by all page scripts | `LegacyApiController` |

Staff pages send signed-out visitors to the right login page. Old addresses from the PHP version (`menu.php?t=…`, `admin.php`, …) redirect permanently to the new ones, so QR codes that are already printed keep working.

---

## Project structure

```
app/
  Http/Controllers/
    StaffPageController.php   Checks the staff sign-in, then shows a staff page
    LegacyApiController.php   Runs the JSON API (POST /api)
  Support/LegacyStaff.php     Staff pages, roles and sidebar; reads the sign-in session

resources/
  views/
    layouts/app.blade.php     Page shell: <head>, header, footer, scripts
    layouts/staff.blade.php   Staff pages: sidebar, page heading, core scripts
    partials/                 header, footer, search engine / sharing tags
    *.blade.php               One view per page (see the routes table)
  legacy/api/
    index.php                 API entry: reads the request, replies with JSON
    actions.php               Every action that changes data, with its rules
    lib.php                   Database helpers, menu, orders, bills, who is signed in

public/assets/
  css/                        core.css (layout), style.css (restaurant theme)
  js/                         store.js (data and polling), ui.js (shared UI),
                              menu.js, waiter.js, station.js, admin.js,
                              admin-menu.js, login.js
  img/                        Logo and dish photos; uploads go to img/uploads/

database/
  migrations/                 One migration per table
  seeders/
    RestaurantSeeder.php      Settings, menu, tables, staff (run by db:seed)
    OrderSeeder.php           Past orders and payments (run on request)
    data/*.json               The data exported from the pratapf_qr database
```

**How a page works:** Laravel renders the Blade view and checks the sign-in. The page script (`public/assets/js`) then loads the data from `POST /api?a=state` and draws the screen, and asks again every 3 seconds. The server only sends data again when something changed. Every change (place an order, accept, pay, …) is a `POST /api?a=<action>`, checked on the server against the user's role.

---

## Database

| Table | Holds |
|---|---|
| `settings` | Taxes, payment methods, ordering rules and manager PIN (one JSON row) |
| `meta` | Counters: data revision, menu revision, last order number |
| `staff` | Staff accounts and roles |
| `login_failures` | Wrong sign-in attempts, for the 5-minute block |
| `categories` | Menu categories (food / bar) and their order |
| `items` | Menu items; sizes, prices, photos and options are JSON in `data` |
| `dining_tables` | Tables and their QR token |
| `table_sessions` | A table's open bill, from first scan to close |
| `orders` | Orders, numbered `PLH-1001`, `PLH-1002`, … |
| `order_items` | Order lines with the name and price at the time of ordering |
| `order_history` | Who did what to each order, and when |
| `requests` | Guest requests (waiter, water, bill, …) |
| `payments` | Payments taken against a bill |

Times are stored as JavaScript milliseconds (`BIGINT`). Laravel's own tables (`users`, `sessions`, `cache`, `jobs`) live in the same database.

Start again with a fresh copy of the data (**this deletes all orders**):

```bash
php artisan migrate:fresh --seed
```

---

## Testing

```bash
php artisan test
```

The tests (`tests/Feature`) check that every page and login route answers, that staff pages send signed-out visitors to their login page, that old `.php` addresses redirect, and that the seeders load the restaurant data. They run on an in-memory SQLite database, so they don't touch your data.

Format PHP code before committing:

```bash
vendor/bin/pint --dirty
```

---

## Going live

- [ ] Change every default staff password and the manager PIN.
- [ ] In Admin → Settings, turn off **Table selection**, so guests can only order by scanning their table's QR code.
- [ ] In `.env` set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain` and the live database settings.
- [ ] Point the web server's document root at the **`public/`** folder. The site must run at the root of its domain, not in a sub-folder.
- [ ] Make `storage/`, `bootstrap/cache/` and `public/assets/img/uploads/` writable by the web server.
- [ ] Run `php artisan migrate --seed` (or `php artisan migrate` on an existing database), then `php artisan optimize`.
- [ ] In Admin → Tables & QR, set *Menu address in QR* to `https://your-domain/menu` and print the QR codes.
- [ ] Check prices marked *"Sample bar listing. Confirm brand and price before publishing."* in Admin → Menu.
