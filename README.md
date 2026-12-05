# Apex Commercial Order & Production Management System

A Laravel 12 application for Apex Custom Furniture & Commercial Interiors Ltd. The interface uses Blade and a small amount of JavaScript. It runs locally without a Node.js build.

## Start locally

Use PHP 8.2 or later with the extensions reported by Composer, including PDO SQLite, DOM, GD, mbstring and ZIP.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan apex:demo
php artisan serve
```

Open http://127.0.0.1:8000. The demo command prints the shared password for six sample accounts. Their addresses are admin@example.test, sales@example.test, designer@example.test, craftsman@example.test, accountant@example.test, and client@example.test. It works in the local environment with an empty user table. For a fresh live installation, use `php artisan apex:admin` to create the first administrator. Keep `APP_DEBUG=false` in production, serve only the `public` directory over HTTPS, and back up the database and private design storage.

## Workflows

| Role | Available workflows |
| --- | --- |
| Administrator | Maintain clients, staff, categories and material stock. Allocate or adjust production bookings before production starts. Monitor daily orders, unpaid invoices, workshop workload and monthly cash receipts. |
| Sales manager | Create, edit and track orders. The order form checks available material stock and craftsmen's daily hours over AJAX. The server rechecks stock and hours when saving. Administrators adjust existing bookings. |
| Designer | View assigned orders, upload blueprint revisions, and approve the latest revision. Revisions remain in the order history. |
| Craftsman | View assigned orders, specifications, and designs. Advance approved orders through production, quality check, delivery readiness, and delivery. |
| Accountant | Issue one invoice per order, record deposits and final payments, download documents, and run reports. |
| Client | View own order status and approved specifications and design files. Review invoice and payment history and download invoice and receipt PDFs. |

Reports cover daily sales, production pipeline, unpaid invoices, and cash receipts. Filter by date and download PDF, Excel (.xlsx), or CSV. Order, directory, and billing lists provide search and pagination. Orders and billing also have status or payment method filters.

A production schedule contains one or more assignments. Each assignment reserves whole hours for one craftsman on one work date. An order can span dates and include multiple craftsmen. Administrators manage existing schedules before production starts, and craftsmen can filter their own assignments by date. Run php artisan migrate on an existing installation to carry over its original bookings. Stock represents currently unallocated whole units. Order prices and payments use a single business currency and are stored as integer minor units. Monthly cash receipts follow the recorded payment date. Existing spreadsheets and paper records can be entered through the application.

## Verify

```powershell
php artisan test
```

## Authentication and data architecture notes

- Public registration creates **client** accounts only. Internal roles (administrator, sales, designer, craftsman, and accountant) must be provisioned by an administrator.
- Password reset uses Laravel's password broker and the `password_reset_tokens` table. Configure `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` in `.env` before using password-reset emails outside local development. The default `MAIL_MAILER=log` writes reset links to the application log and is intended for local testing.
- Eloquent models are provided for users, categories, materials, orders, production assignments, design revisions, invoices, and payments. The order workflow continues to use the existing transaction-oriented workshop service for stock and scheduling invariants.
- Reusable anonymous Blade components are available as `<x-alert>`, `<x-status-badge>`, `<x-action-button>`, and `<x-dynamic-card>`.

## Verification

Run the automated suite after installing dependencies:

```bash
php artisan test
```

The project archive does not include `vendor/`; run `composer install` before executing Laravel tests or Artisan commands.

### Order cancellation

Administrators and sales staff can cancel an order only while it remains in **Design Review** and has no invoice. Cancellation runs as one guarded transaction, removes its schedule and design revisions, and returns allocated materials to stock. Orders that have progressed into approval/production or entered billing are retained as business records.
