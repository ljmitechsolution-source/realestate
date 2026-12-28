# TRICORE Real Estate POS & Property Management System

## Project overview

This project is a modular PHP/PDO/MySQL real estate POS and property management application for TRICORE CEBU IT SYSTEMS. Phase 1 provides the secure foundation: database schema, authentication, company settings, branches, users, roles, granular permissions, audit logging, responsive layout, and branding.

## Technology stack

- PHP 8.2+
- MySQL 8 / MariaDB 10.5+
- PDO
- Apache
- HTML5, CSS, and JavaScript
- PWA manifest and service worker shell

## System requirements

- Apache with `mod_rewrite` enabled
- PHP 8.2+ with PDO MySQL
- MySQL or MariaDB
- HTTPS for production PWA and secure cookies

## Local setup

1. Place the project in `C:\xampp\htdocs\Real Estate POS`.
2. Start Apache and MySQL.
3. Import `database/schema.sql`.
4. Import `database/seed.sql`.
5. Import migrations in numeric order:
   - `database/migrations/002_property_management.sql`
   - `database/migrations/003_customers_sales.sql`
   - `database/migrations/004_finance_accounting.sql`
   - `database/migrations/005_documents_reports.sql`
   - `database/migrations/006_phase345_completion.sql`
   - `database/migrations/007_offline_sync.sql`
6. Update `config/database.php` or set environment variables:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
7. Open `http://localhost/Real%20Estate%20POS/public/login.php`.

Default seed account:

- Username: `admin`
- Password: `Admin@123`

Change this password before deployment outside a local development environment.

## Database setup

In phpMyAdmin:

1. Import `database/schema.sql`.
2. Import `database/seed.sql`.
3. Import migrations `002` through `007` in numeric order.
4. Confirm the `tricore_realestate` database exists.
5. Use `InnoDB` and foreign key checks enabled.

## Folder structure

```text
realestate-pos/
├── config/
├── database/
├── includes/
├── public/
│   ├── assets/
│   ├── modules/
│   │   ├── branches/
│   │   ├── roles/
│   │   ├── settings/
│   │   └── users/
│   ├── login.php
│   ├── dashboard.php
│   └── manifest.json
├── storage/
├── templates/
├── index.php
└── README.md
```

## Roles and permissions

The seed role is `Administrator`. Granular module permissions include view, add, edit, delete, approve, print, export, cancel, and restore. Permission checks are enforced by server-side `require_permission()` calls.

## Hostinger deployment

1. Upload application files outside `public_html` when possible.
2. Configure Apache to serve `public/` as the document root.
3. If `public/` cannot be the document root, keep the project below `public_html` and block direct access to `config/`, `includes/`, `database/`, and `storage/`.
4. Set database environment variables or update `config/database.php`.
5. Configure SSL and use HTTPS.
6. Change the default administrator password immediately.

## PWA

The manifest and service worker provide installability and an offline application-shell fallback. Confidential API responses, customer records, and financial records must not be cached.

## Backup and restore

- Export the database with phpMyAdmin or `mysqldump`.
- Back up `public/uploads/` and `storage/generated_documents/`.
- Test restores on a separate environment.

## Security

- CSRF tokens protect POST forms.
- Passwords use `password_hash()` and `password_verify()`.
- Sessions use HTTP-only cookies and ID regeneration.
- Database access uses PDO prepared statements.
- Company and branch records are server-controlled.
- Audit logs capture authentication and administrative changes.

## Development phases

Phases 1–7 establish the core modules, financial workflows, reports, PWA shell, and deployment guidance. Review `TESTING.md` and `HOSTINGER_DEPLOYMENT.md` before production use.
