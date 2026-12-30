# Event Management System

Classic Events is a PHP web application for browsing event services, requesting bookings, and managing event operations from an administrator dashboard. The project runs locally with XAMPP and MariaDB/MySQL.

## Features

- Customer registration, sign-in, profile and booking history
- Wedding, birthday, anniversary, and custom event catalogues
- Catalogue packages with availability and pricing validation
- Booking requests, status updates, service snapshots, receipts, and cancellation requests
- Admin dashboard, booking management, customer access controls, vendors, reports, feedback, notifications, and settings
- CSRF-protected forms, prepared SQL statements, password hashing, and session checks
- Optional Razorpay test-mode payment workflow; no live payment credentials are included

## Technologies

- PHP 8.0 or newer
- Apache through XAMPP
- MariaDB 10.4 or MySQL 8+
- MySQLi, HTML, CSS, JavaScript, and Bootstrap assets
- Razorpay PHP SDK for test-mode payment flows

## Project structure

```text
Admin/          Administrator pages and event, booking, and customer workflows
app/            Database bootstrap, authentication, booking, payment, and staff services
Database/       Complete sanitized SQL export and installation SQL
css/            Site and administration stylesheets
images/         Site images and icons
js/             Browser-side scripts
migrations/     Incremental database migrations and rollback scripts
tests/          Isolated booking, customer, payment, and catalogue QA scripts
tools/          CLI setup and maintenance utilities
Vendor/         Vendor portal
```

## XAMPP installation

1. Install XAMPP with PHP 8.0 or newer and the `mysqli`, `mbstring`, `json`, `curl`, and `openssl` extensions enabled.
2. Copy the project folder to `C:\xampp\htdocs\Event-Management-System-master`.
3. Start Apache and MySQL from the XAMPP Control Panel. This project’s supplied connection example uses MariaDB port `3307`; change `CE_PORT` below if your XAMPP installation uses another port.
4. Create a new empty database named `classic_events` with the `utf8mb4` character set and collation in phpMyAdmin.
5. Select `classic_events`, choose **Import**, and import `Database/classic_events_public.sql`. This export contains the full current schema, relationships, required empty settings row, and public demo catalogue. It contains no admin credentials, customer accounts, bookings, payments, or audit records.
6. Create the database connection file outside the web root at `C:\xampp\private\classic-events-db.ini`:

   ```ini
   CE_HOST=127.0.0.1
   CE_PORT=3307
   CE_DB_NAME=classic_events
   CE_USER=root
   CE_PASSWORD=
   ```

   Use the database username and password configured on your own machine. Do not put real credentials in this repository. For a non-local deployment, use a dedicated database account instead of `root`.

7. Open `http://localhost/Event-Management-System-master/` in a browser.

`Database/install.sql` is the older baseline used by the isolated workflow tests. For a fresh project install, use the complete `Database/classic_events_public.sql` export above.

## Admin account setup

The sanitized database intentionally has no default administrator account. After importing the database and creating the private connection file, provision the first admin from PowerShell in the project directory:

```powershell
$secure = Read-Host "Choose an admin password (10+ characters, mixed case and a digit)" -AsSecureString
$env:CE_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $secure).Password
& 'C:\xampp\php\php.exe' '.\tools\provision_admin.php' admin
Remove-Item Env:\CE_ADMIN_PASSWORD
```

The utility creates admin ID 1 only when the `admin` table is empty. It refuses to replace an existing account. The password is read from the temporary environment variable and stored as a `password_hash()` value.

Open the admin sign-in page at `http://localhost/Event-Management-System-master/Admin/login.php` and sign in with the username and password you chose above. There is no shared or published default password.

## Database configuration

`Database/connect.php` reads `CE_HOST`, `CE_PORT`, `CE_DB_NAME`, `CE_USER`, and `CE_PASSWORD` from the process environment or from `C:\xampp\private\classic-events-db.ini`. Keep private settings outside `htdocs` and out of Git.

The public SQL export is intended for a **new empty database**. Back up any existing database before applying migrations or importing another copy. After setup, contact details can be entered through **Admin → Settings**.

## Run and test

Start Apache and MariaDB in XAMPP, then browse to:

- Public site: `http://localhost/Event-Management-System-master/`
- Admin sign-in: `http://localhost/Event-Management-System-master/Admin/login.php`
- Admin dashboard: `http://localhost/Event-Management-System-master/Admin/index.php`

The PHP QA scripts can be run from PowerShell while XAMPP’s MariaDB is running:

```powershell
& 'C:\xampp\php\php.exe' '.\tests\booking_selection_qa.php'
& 'C:\xampp\php\php.exe' '.\tests\customer_workflow_qa.php'
& 'C:\xampp\php\php.exe' '.\tests\payment_workflow_qa.php'
```

These workflows create isolated temporary QA schemas and remove them after a successful run. Do not point test scripts at a production database.

## Payment setup

The included payment flow is configured for Razorpay test mode. Install PHP dependencies with `composer install` if `third_party/vendor` is not present. Store test keys and webhook settings outside the project as described in `PAYMENT_SETUP.md`. Do not use live payment keys for a local college demonstration.

## Security and privacy

- No administrator password or private database configuration is committed.
- The distributable SQL export includes schema and public catalogue data only.
- Passwords are stored using PHP’s password hashing functions.
- State-changing administrator actions require POST requests and CSRF validation.
- Booking deletion refuses to remove bookings with related payment, service, feedback, or audit records.