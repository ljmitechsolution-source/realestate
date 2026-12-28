# Phase 7 Testing and Deployment

## Database

1. Import `database/schema.sql`.
2. Import `database/seed.sql`.
3. Import migrations `002` through `007`.
4. Confirm foreign keys and all core and module tables.
5. Use environment variables for database credentials.

## Authentication

1. Open `/public/login.php`.
2. Login with the seed administrator.
3. Verify the dashboard and logout redirect.
4. Change the seed password before deployment.

## RBAC

1. Create users and branches.
2. Assign a role and module permissions.
3. Verify denied modules return HTTP 403.
4. Verify company and branch filtering.

## Transactions

1. Create a property and project.
2. Reserve the property and verify the status changes to Reserved.
3. Create a sale and verify the remaining balance calculation.
4. Create a schedule and collect a partial payment.
5. Verify the schedule balance and receipt values.
6. Retry the same external payment reference and verify duplicate protection.

## PWA

1. Open over HTTPS.
2. Confirm manifest discovery.
3. Confirm install prompt support.
4. Confirm offline fallback is displayed.
5. Confirm financial and customer data is not cached.

## Deployment

1. Enable HTTPS and secure cookies.
2. Configure database credentials through environment variables.
3. Hide `config`, `database`, `storage`, and `includes`.
4. Disable PHP error display.
5. Take database and upload backups.
