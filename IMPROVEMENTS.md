# Improvement batch 1

This batch strengthens the existing Apex application without replacing its current DB-facade-based workshop and billing workflows.

## Added

- Eloquent models for `Category`, `Material`, `Order`, `ProductionAssignment`, `Revision`, `Invoice`, and `Payment`.
- Eloquent relationships across users, orders, categories, materials, production assignments, revisions, invoices, and payments.
- A surrogate primary key for production assignments while retaining a unique constraint across order, craftsman, and production date. This makes the table friendlier to Eloquent while preserving duplicate-booking protection.
- Client-only public registration. A public registrant cannot select an internal staff role.
- Laravel password-reset request and token-reset flows using the configured password broker.
- Reusable Blade components for alerts, status badges, action buttons, and dynamic cards. Alerts and order-stage badges are now used by existing views.
- Feature tests for client-only registration and core Eloquent relationships.
- A missing `DB` facade import in the main Apex migration.

## Verification performed

- PHP syntax lint passed for all PHP files under `app`, `database`, `routes`, `tests`, and `bootstrap`.
- The Laravel test suite could not be executed in this environment because the uploaded archive does not contain `vendor/` and Composer is not installed here. Run `composer install` and then `php artisan test` locally.

## Existing application behavior preserved

The order, stock, scheduling, invoicing, payment, reporting, and AJAX availability workflows remain in place. This batch adds the Eloquent layer alongside the existing transaction-oriented services rather than rewriting those business-critical operations.

- Added a guarded order-cancellation workflow for unapproved, uninvoiced orders. It removes schedule/material allocations and restores stock transactionally; design files are cleaned up after the database transaction.
- Added feature coverage for stock restoration and cancellation restrictions.
