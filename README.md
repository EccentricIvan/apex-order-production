# Apex Commercial Order & Production Management System

A Laravel 12 application for **Apex Custom Furniture & Commercial Interiors Ltd**. It manages the full journey of a commercial furniture order: sales intake, design revisions, workshop scheduling, production stages, invoicing and client payments. The interface uses Blade templates, a handcrafted CSS design system and a small amount of JavaScript.

## Screenshots

| Sign in | Dashboard |
| --- | --- |
| ![Sign in](docs/screenshots/01-sign-in.png) | ![Dashboard](docs/screenshots/02-dashboard.png) |

| Orders | Order detail |
| --- | --- |
| ![Orders](docs/screenshots/03-orders.png) | ![Order detail](docs/screenshots/04-order-detail.png) |

| Order form | Billing |
| --- | --- |
| ![Order form](docs/screenshots/05-order-form.png) | ![Billing](docs/screenshots/06-billing.png) |

| Reports | Directory |
| --- | --- |
| ![Reports](docs/screenshots/07-reports.png) | ![Directory](docs/screenshots/08-directory-clients.png) |

## Features

| Role | Available workflows |
| --- | --- |
| Administrator | Maintain clients, staff, categories and material stock. Allocate or adjust production bookings before production starts. Monitor daily orders, unpaid invoices, workshop workload and monthly cash receipts. |
| Sales manager | Create, edit and track orders. The order form checks available material stock and craftsmen's daily hours over AJAX. The server rechecks stock and hours when saving. Administrators adjust existing bookings. |
| Designer | View assigned orders, upload blueprint revisions, and approve the latest revision. Revisions remain in the order history. |
| Craftsman | View assigned orders, specifications, and designs. Advance approved orders through production, quality check, delivery readiness, and delivery. |
| Accountant | Issue one invoice per order, record deposits and final payments, download documents, and run reports. |
| Client | View own order status and approved specifications and design files. Review invoice and payment history and download invoice and receipt PDFs. |

- **Authentication**: login, client self-registration, forgot/reset password, logout.
- **Role-based access control**: a `role` middleware guards every route group, on top of the `ActiveAccount` middleware that rejects disabled accounts.
- **Search, filtering and pagination** on orders, billing, reports and the administration directory.
- **Live availability API**: `GET /availability` returns JSON with material stock and craftsman hours; the order form refreshes it while you edit.
- **Public API**: `GET /api/stages` lists the production stages in workflow order (`routes/api.php`).
- **Reports**: daily sales, production pipeline, unpaid invoices and cash receipts, exportable as PDF, Excel (.xlsx) or CSV.
- **Documents**: specification sheets, invoices and receipts as PDF.
- **Data integrity**: database transactions with a shared write lock, foreign keys, server-side validation and money stored as integer minor units.

## Tech stack

- PHP 8.2+, Laravel 12
- Blade templates, custom CSS design system (`public/apex.css`), Tailwind CSS v4 utilities through Vite
- SQLite by default; MySQL/MariaDB supported through `.env`
- PHPUnit feature tests (13 tests, 137 assertions)

## Installation

Requirements: PHP 8.2+ with PDO SQLite (or MySQL), DOM, GD, mbstring and ZIP extensions, Composer, Node.js 20+.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan apex:demo
npm install
npm run build
php artisan serve
```

Open http://127.0.0.1:8000.

`npm run build` compiles the Tailwind utilities used by the layout. Use `npm run dev` while developing styles.

### Environment configuration

`.env.example` ships with sensible defaults:

```ini
APP_URL=http://localhost
DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=
```

To use MySQL instead of SQLite, create the database, uncomment the `DB_*` lines and set `DB_CONNECTION=mysql`, then run `php artisan migrate`. Keep `APP_DEBUG=false` in production, serve only the `public` directory over HTTPS, and back up the database and private design storage.

### Seeding

- `php artisan apex:demo` populates an **empty local database** with six sample accounts, categories, materials, orders, a schedule, an invoice and a payment. It prints the shared password. Add `--password=YourPassword123` to choose it.
- `php artisan apex:admin` creates the first administrator interactively (name, email, password of at least 12 characters).

Demo users use `ROLE@example.test` for the roles `admin`, `sales`, `designer`, `craftsman`, `accountant` and `client`.

## Verify

```powershell
php artisan test
```

The feature suite covers registration, role scoping, order cancellation and stock restoration, capacity and stock enforcement, multi-day scheduling, design approval, billing balances and report exports.

## Architecture

```
app/
  Http/
    Controllers/        DashboardController, OrderController, AvailabilityController,
                        DirectoryController, BillingController, ReportController,
                        AuthFlowController, Api/StageController
    Middleware/         EnsureRole (role:...), ActiveAccount
    Requests/           StoreOrderRequest, SaveDirectoryRequest, StorePaymentRequest,
                        UploadRevisionRequest, UpdateStageRequest
  Models/               User, Category, Material, Order, ProductionAssignment, Revision,
                        Invoice, Payment
  Services/             Workshop (scheduling, stock, locking), Exports (PDF/XLSX/CSV)
  Support/              Rules (shared validation rules)
database/
  migrations/           users, cache, jobs, Apex schema, production assignments
  seeders/              ApexDemoSeeder
routes/                 web.php (named routes), api.php, console.php (apex:admin, apex:demo)
```

- **Controllers** are split by resource; shared order and invoice scoping lives in reusable concerns (`ScopesOrders`, `HandlesInvoices`).
- **Form Requests** own validation and authorization; business rules that need database state live in the `Workshop` service.
- **Models** define `$fillable` attributes and Eloquent relationships (`hasMany`, `belongsTo`, `belongsToMany`, `hasOne`).
- **Routes** are grouped by middleware (`guest`, `auth`, `role:...`) and every route is named.

## Data model

`users` (role-based staff and clients), `categories`, `materials`, `orders`, `order_material` (pivot), `production_assignments`, `revisions`, `invoices`, `payments`, plus `operations_lock` for serialized writes. Clients are users with the `client` role, keeping one identity per person across orders, billing and login.

Order prices and payments use a single business currency stored as integer minor units. Monthly cash receipts follow the recorded payment date.

## Design system

`public/apex.css` is a small handcrafted design system: a forest-green and warm-oak palette, cream paper background, 14px panels with soft depth, color-coded status pills, gradient buttons and a responsive sidebar layout. Tailwind v4 utilities are also wired through Vite (`resources/css/app.css`) so new markup can use utility classes without a Node build changing the existing look.

Photography in `public/images` is freely licensed from Wikimedia Commons (CC BY-SA 4.0): the interior and reception photographs by Basile Morin and the carpentry workshop by Mostafameraji. See `public/images/CREDITS.json`. Swap the files to use the company's own project photography.
