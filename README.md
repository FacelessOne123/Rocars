# Rocars Inventory & Sales System

Rocars is a web-based inventory and point-of-sale system for an automotive shop that sells tires, mags, car parts, batteries, oils, accessories, and related products. It helps the business track stock across branches, process sales, monitor technician incentives, record expenses, and review financial performance.

## Features

- **Dashboard** — branch-level overview of today's sales, total revenue, product count, low-stock items, sales trends, top products, payment trends, recent sales, and critical stock alerts.
- **Point of Sale** — search and filter products, select a technician, record payments (cash, GCash, card), print receipts, and log quick service entries.
- **Inventory Management** — manage products across categories with stock quantities and critical stock levels. Dedicated handling for tires, motorcycle tires, mags, batteries, engine oils, filters, accessories, lug nuts, tire valves, wheel weights, nitrogen, mechanical products, and generic items.
- **Sales History** — review past transactions, filter by date or technician, view sale details, and export sales data.
- **Technician Incentives** — manage technicians and track incentives based on sales, with summary and export options.
- **Expenses** — record, edit, and delete business expenses, and export expense reports.
- **Financial Reports** — monthly gross sales, gross profit, expenses, and net profit with category and date filters, plus visual charts.
- **Activity Log** — audit trail of system activity with export support.
- **Employees & Branches** — manage user accounts, archive and restore employees, and add branches. Admins can switch the active branch from the sidebar.
- **Settings** — add user accounts, change language, adjust time and date settings, and change passwords.
- **Role-Based Access** — menu and page access are restricted by role (`master_admin`, `admin`, `cashier`, `inventory_staff`).

## Tech Stack

- **Backend:** PHP (procedural, `mysqli` with prepared statements in most workflows)
- **Database:** MySQL / MariaDB (database name: `rocars_database`)
- **Frontend:** HTML, CSS, vanilla JavaScript
- **Spreadsheet exports:** [PhpSpreadsheet](https://phpoffice.github.io/PhpSpreadsheet/) (bundled in `vendor/`)
- **External assets (CDN):** Font Awesome, Chart.js, Google Fonts

## Requirements

- PHP 7.4 or newer (PHP 8.x recommended) with the `mysqli`, `mbstring`, `xml`, `zip`, and `gd` extensions
- MySQL 5.7+ or MariaDB 10.3+
- Apache, Nginx, or PHP's built-in server
- A web browser with internet access for CDN-hosted icons, fonts, and charts

## Project Structure

```text
rocars/
├── index.php                  # Dashboard
├── login.php / logout.php     # Authentication
├── getProducts.php            # Point of Sale
├── getProductsData.php        # Inventory listing/data view
├── inventorysearchmodal.php   # Inventory management UI
├── saleslistIndex.php         # Sales history
├── mechanicsIndex.php         # Technician incentives
├── expensesIndex.php          # Expenses
├── reportsIndex.php           # Financial reports
├── activitylogIndex.php       # Audit/activity log
├── userIndex.php              # Employee directory
├── Settings.php               # Settings hub
├── actions/                   # CRUD and export handlers for sales, users, expenses, technicians, branches
├── inventory-actions/         # Product/category fetch, insert, update, and delete handlers
├── settings-actions/          # Account, language, date/time, and password settings
├── includes/                  # Database config, auth, sidebar, receipts, audit log, shared helpers
├── assets/                    # CSS and JavaScript
├── images/                    # Logos and empty-state illustrations
└── vendor/                    # Composer dependencies (PhpSpreadsheet)
```

## Getting Started

### 1. Place the project in your web root

Copy or clone the project into your server's document root, for example:

```bash
# XAMPP (Linux)
cp -r rocars /opt/lampp/htdocs/rocars

# XAMPP (Windows)
# Copy the folder to C:\xampp\htdocs\rocars
```

### 2. Create and import the database

Create a MySQL database named `rocars_database` and import the Rocars schema/data dump:

```sql
CREATE DATABASE rocars_database
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

```bash
mysql -u root -p rocars_database < rocars_database.sql
```

> **Note:** The SQL dump is not included in this repository. Use your existing Rocars database backup, or create the schema from your own source before running the app.

### 3. Configure the database connection

Database credentials are defined at the top of `includes/config.php`:

```php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'rocars_database');
```

Update these values to match your environment.

### 4. Start the server

Start Apache and MySQL (for example, via the XAMPP control panel), or run PHP's built-in server from the project root:

```bash
php -S localhost:8000
```

Then open:

```text
http://localhost/rocars/      # if served from htdocs
http://localhost:8000/        # if using php -S
```

### 5. Log in

You will be redirected to `login.php`. Sign in with a valid account from the `users` table. Passwords are stored as PHP `password_hash()` values. If you are setting up a fresh database, create an initial administrator account with a hashed password.

## How It Works

- **Point of Sale → Sales History:** Completing a sale deducts inventory for the active branch and records the transaction, which then appears in Sales History and the dashboard.
- **Inventory → Stock Alerts:** Each product has a critical stock level. Items at or below that level are highlighted on the dashboard as critical stock.
- **Branches:** Each user belongs to a branch. Admins and master admins can switch the active branch from the sidebar, and dashboard/inventory/sales data follows the selected branch.
- **Roles:** Admins and master admins see the full menu. Cashiers have access to the Point of Sale and Sales History. Inventory staff have access to Inventory Management.

## Security Notes

- Database credentials are hardcoded in `includes/config.php`. Use dedicated, least-privilege database credentials and avoid committing real production secrets.
- Session cookies are configured as HTTP-only. If the site is served over HTTPS, enable `session.cookie_secure` in `includes/auth.php` (and `includes/config.php` as appropriate).
- The app uses CSRF tokens for login and several actions; keep them enabled.
- Restrict direct web access to configuration, vendor, and SQL files in production.

## License

No license has been specified for this project. All rights belong to Rocars.
