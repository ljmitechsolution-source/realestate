# Hostinger Deployment

## 1. Database

The database `u994519757_realestate` is already created. Before deployment:

1. Rotate the database password immediately in Hostinger.
2. In phpMyAdmin, import in this order:
   - `database/schema.sql`
   - `database/seed.sql`
   - `database/migrations/002_property_management.sql`
   - `database/migrations/003_customers_sales.sql`
   - `database/migrations/004_finance_accounting.sql`
   - `database/migrations/005_documents_reports.sql`
   - `database/migrations/006_phase345_completion.sql`
   - `database/migrations/007_offline_sync.sql`

Do not place the database password in `database.php`, Git, or the README.

## 2. Upload

1. Create `public_html/realestate`.
2. Upload and extract `realestate-hostinger.zip` inside that folder.
3. Create `.env` in `public_html/realestate` with:

```text
DB_HOST=localhost
DB_PORT=3306
DB_NAME=u994519757_realestate
DB_USER=u994519757_realestate
DB_PASS=the_rotated_password
APP_URL=https://realestate.tricorecebu.com
APP_BASE_PATH=
```

4. Set the domain `realestate.tricorecebu.com` document root to `public_html/realestate/public`.
5. Enable SSL and force HTTPS.

## 3. Security

Create or verify these Apache protections:

- `public/.htaccess` denies access to sensitive extensions and private folders.
- `config`, `database`, `includes`, and `storage` are outside the public document root.
- PHP display errors are disabled.
- Session cookies use HTTPS in production.
- The default administrator password is changed immediately after login.

## 4. Verify

Open:

- `https://realestate.tricorecebu.com/login.php`
- `https://realestate.tricorecebu.com/dashboard.php`
- `https://realestate.tricorecebu.com/manifest.json`
- `https://realestate.tricorecebu.com/service-worker.js`
