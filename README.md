# KostyumLumina – Costume Rental Management System

A PHP 8 + MySQL/MariaDB application with an HTML, CSS, JavaScript and Bootstrap 5 frontend. The API is served by PHP and uses same-origin session authentication.

## System requirements

- PHP 8.0+ with PDO MySQL enabled (XAMPP PHP 8+ is suitable)
- MySQL 5.7+ or MariaDB 10.4+
- Apache with `mod_rewrite` and `.htaccess` enabled
- Modern browser
- Internet connection for Bootstrap 5 CDN

## Project structure

```text
KostyumLumina/
├── api/
│   ├── .htaccess
│   ├── health.php
│   └── index.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── config/
│   ├── .htaccess
│   ├── config.php
│   ├── config.local.example.php
│   └── helpers.php
├── database.sql
├── index.php
├── setup_demo_passwords.php
└── README.md
```

## Local installation (XAMPP)

1. Extract the `KostyumLumina` folder into `C:\\xampp\\htdocs\\`. The expected file is `C:\\xampp\\htdocs\\KostyumLumina\\index.php` (do not leave an extra nested `KostyumLumina` folder).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin`.
4. Import `database.sql`. It creates/selects the `kostyumlumina` database. The script uses `CREATE TABLE IF NOT EXISTS` and `INSERT IGNORE`; it does not drop tables or delete existing rows.
5. Copy `config/config.local.example.php` to `config/config.local.php`. Keep the default XAMPP values (`root` and blank password) unless your MySQL setup uses different credentials.
6. Open `http://localhost/KostyumLumina/`.
7. The seeded password hashes have been checked with PHP `password_verify()`:
   - Staff: username `admin`, password `admin@123`
   - Customer: username `2026-0001`, password `student@123`
8. If you need to reset demo passwords, visit `http://localhost/KostyumLumina/setup_demo_passwords.php` once, then **delete `setup_demo_passwords.php` immediately**. This is a local-only utility and rejects non-local requests.

## Deployment configuration pattern (adapted from Locker Lumina)

The reference project loads database configuration in this order:

1. A server-provided `config.php` two directory levels above the application project.
2. A local-only configuration file for development.

KostyumLumina follows the same pattern. In production, place a `config.php` at the hosting account's configured application-parent location. It must return:

```php
<?php
return [
    'db_host' => 'YOUR_DATABASE_HOST',
    'db_name' => 'YOUR_DATABASE_NAME',
    'db_user' => 'YOUR_DATABASE_USER',
    'db_pass' => 'YOUR_DATABASE_PASSWORD',
];
```

For XAMPP only, use `config/config.local.php`, copied from `config/config.local.example.php`. That local file is excluded from Git. Do not commit or publish database credentials.

The frontend calls relative paths such as `api/session`; it does not hard-code `localhost`. The Apache API rewrite routes `/api/...` to `api/index.php`. The application can be hosted at a domain root or inside a project subfolder, provided Apache `.htaccess`/`mod_rewrite` is enabled and the hosting provider permits PHP/MySQL.

**Deployment limitation:** The Locker Lumina README does not identify a specific hosting provider, provide its actual database host, or document a deploy command/build pipeline. Therefore this package follows its server-config lookup and relative API URL pattern, but a live deployment cannot be verified until the actual host, database credentials, and hosting-specific requirements are supplied. Do not upload the local demo credentials for public use.

## API endpoints

All endpoints return JSON. Login uses PHP sessions. State-changing requests require the `X-CSRF-Token` header. The frontend obtains this token from `GET api/session`.

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | `api/session` | Public | Current login and CSRF token |
| POST | `api/auth/login` | Public + CSRF | Sign in (`login`, `password`) |
| POST | `api/auth/logout` | Signed in + CSRF | Sign out |
| GET | `api/dashboard` | Signed in | Dashboard summary |
| GET | `api/costumes` | Signed in | List costumes; customers see available costumes |
| POST | `api/costumes` | Staff | Add costume |
| PUT | `api/costumes/{id}` | Staff | Update costume details when no active rental exists |
| DELETE | `api/costumes/{id}` | Staff | Delete costume if no active rental/history FK prevents it |
| GET | `api/rentals` | Signed in | Own rentals (customer) or all rentals (staff) |
| POST | `api/rentals` | Signed in | Create reservation |
| PUT | `api/rentals/{id}` | Staff | Change status to reserved, rented or cancelled |
| GET | `api/returns` | Staff | View return records |
| POST | `api/returns` | Staff | Process a return |
| GET | `api/users` | Staff | List users |
| POST | `api/users` | Staff | Create a customer account |
| GET | `api/health.php` | Public | PHP/API/database health check |

### Example JSON payloads

Add costume:

```json
{
  "costume_name": "Filipiniana Dress",
  "size": "M",
  "daily_rate": 250,
  "deposit": 500,
  "description": "Traditional Filipiniana costume",
  "availability_status": "available"
}
```

Create reservation:

```json
{
  "costume_id": 3,
  "rental_date": "2026-12-10",
  "due_date": "2026-12-12"
}
```

Staff must also include `customer_id`.

Process return:

```json
{
  "rental_id": 1,
  "return_date": "2026-12-12",
  "item_condition": "good",
  "damage_charge": 0
}
```

## Business rules implemented

- Rental amount = number of days between rental date and due date × daily rate. The due date is exclusive in the day count, matching the sample totals.
- Deposit is separate from the rental amount.
- Late fee is ₱50 per day after the due date.
- A lost item is charged at least the costume deposit.
- A good return makes the costume available again.
- Damaged or lost returns set the costume to maintenance for staff inspection.
- A costume with an active reservation/rental cannot be edited to an unrelated availability state or deleted.
- Rental creation locks the costume row in a database transaction so two concurrent requests cannot reserve the same currently-available costume.
- Customer API access is limited to their own rental records; return records are staff-only.
- The supplied schema has no dedicated payment table, so this version does not record payment transactions.

## Security notes

- PDO prepared statements are used for database operations.
- Passwords are verified with `password_verify()` and stored using `password_hash()`.
- Session IDs are regenerated after successful login.
- Staff-only API operations are checked on the server.
- Mutating API requests require a CSRF token.
- Local config files and hidden files are blocked by Apache rules; `config.local.php` is excluded from Git.
- Use HTTPS and replace demo passwords before public use.
- Before real business use, add password reset, rate limiting, audit logs, a payment ledger if needed, automated integration tests, and shop-specific rental date/availability policy.

## Verification status

The PHP source files were checked with `php -l` (syntax validation). This confirms PHP syntax only. A live MySQL integration test, browser workflow test, and production-host deployment test require a running XAMPP/MySQL instance and the actual hosting environment. They are not claimed as passed by this package.
