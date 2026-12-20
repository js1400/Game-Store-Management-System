# GameStore – Online Game Store Management System

SEPM project: a dark, Steam/Epic-style online game marketplace with a customer storefront and a separate admin dashboard.

**Stack (only):** HTML5, CSS3 (custom), core PHP 8, MySQL, JavaScript + jQuery, XAMPP (Apache + MySQL).
No Python/Flask, Node, React/Angular or PHP frameworks.

---

## 1. Run it with XAMPP (5 steps)

1. Install **XAMPP** (PHP 8.0 or newer) and open the XAMPP Control Panel.
2. Copy the folder **`GameStore_SEPM`** (this folder) into `C:\xampp\htdocs\` (macOS/Linux: `/opt/lampp/htdocs/`).
3. In the Control Panel, **Start Apache** and **Start MySQL**.
4. Open **http://localhost/phpmyadmin** → **Import** tab → choose `database/gamestore.sql` → **Import**.
   (The file creates the `gamestore` database, all tables and the sample data. It drops and re-creates `gamestore` if it already exists.)
5. Open **http://localhost/GameStore_SEPM/** in your browser.

If MySQL has a password or runs on another port, edit `includes/config.php` (`DB_USER`, `DB_PASS`, `DB_HOST`, `DB_PORT`). The default XAMPP setup (user `root`, empty password) works without changes. The project folder can have any name; links are computed automatically.

## 2. Login credentials (local testing)

| Role | URL | Email | Password |
|---|---|---|---|
| **Administrator** | `/admin/login.php` | `admin@gamestore.com` | `Admin@123` |
| Customer | `/login.php` | `player@gamestore.com` | `Player@123` |
| Customers | `/login.php` | `maya@example.com`, `rohan@example.com`, `alex@example.com` | `Player@123` |

You can also register new customer accounts at `/register.php`. Change the admin password before using this anywhere other than your own machine.

**Simulated payment:** use test card `4242 4242 4242 4242`, any future expiry (e.g. `12/30`) and any 3-digit code. Card `4000 0000 0000 0002` is always declined, to show the error state. Only the last 4 digits are stored; no real payment is made.

## 3. Features

**Customer:** registration & login (`password_hash` / `password_verify`), homepage with auto-rotating hero and featured games, browse all games, live search (nav bar dropdown + Browse page), category filter, sorting, pagination, game detail pages with reviews and ratings, cart (add / remove with confirmation / quantity 1–5, totals update via AJAX), wishlist, checkout with simulated payment and card validation, order confirmation, purchase history, profile (edit details, change password), logout.

**Admin:** separate secure login, dashboard (revenue, orders, games, customers, 7-day revenue chart, top sellers, recent orders), add / edit / delete games (with cover upload), manage categories (add / rename / delete), view registered users, view all orders and order details, update order status (Pending → Processing → Completed / Cancelled), sales statistics (monthly revenue, revenue by category, best-selling games, status breakdown). Customers cannot open any admin page.

**UI/UX:** dark purple/blue theme, responsive (desktop / tablet / mobile), hover animations, loading spinners, empty-cart / empty-wishlist / no-results states, toast notifications, confirmation dialogs, broken-image fallback, keyboard focus styles, reduced-motion support.

## 4. Security notes

* All SQL uses **prepared statements** (`mysqli`).
* Passwords are hashed with `password_hash()`; sessions are regenerated on login.
* **CSRF tokens** on every POST form and AJAX call.
* Output is escaped with `htmlspecialchars` (helper `e()`).
* **Role-based access:** every admin page calls `require_admin()`; cart, checkout, orders, wishlist and profile call `require_login()`. Customers can only open their own orders.
* Image uploads are checked by real MIME type and size (JPG/PNG/WebP, max 2 MB).
* Input is validated in JavaScript **and** again on the server.
* `includes/` and `database/` contain an `.htaccess` that blocks direct browser access under Apache.

## 5. Folder structure

```
GameStore_SEPM/
├── index.php  games.php  game.php  cart.php  checkout.php
├── order-confirmation.php  orders.php  wishlist.php  profile.php
├── login.php  register.php  logout.php
├── admin/            index, games, game-form, categories, users, orders, order-view, sales, login
├── ajax/             search, games (filtering), cart, wishlist  (JSON endpoints)
├── includes/         config, db (prepared-statement helpers), functions, header, footer, admin_header, admin_footer
├── assets/
│   ├── css/          style.css, admin.css
│   ├── js/           app.js (jQuery logic), jquery.min.js (local copy)
│   └── images/       games/ (18 generated SVG covers + banners), placeholder.svg, favicon.svg
├── database/         gamestore.sql  (schema + sample data)
└── README.md
```

## 6. Database

Tables: `users`, `categories`, `games`, `cart`, `orders`, `order_items`, `wishlist`, `reviews`, all with primary keys, foreign keys and indexes.
`order_items` stores the game title and price at purchase time, so deleting a game from the store never breaks past orders. Sample data: 18 games in 8 categories, 5 users, 13 orders, 24 reviews.

## 7. Troubleshooting

* **"Database unavailable" page** – start MySQL in XAMPP and import `database/gamestore.sql`; check credentials in `includes/config.php`.
* **Page shows PHP source / downloads** – open it through `http://localhost/...`, not by double-clicking the file.
* **Fonts look different offline** – Google Fonts load from the internet; the site falls back to system fonts without it. Everything else works offline.
* **Cover upload fails** – check the file is JPG/PNG/WebP under 2 MB and that `assets/images/games/` is writable.
