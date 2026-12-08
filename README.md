# KOSTYUMLUMINA – COSTUME RENTAL MANAGEMENT SYSTEM

**Developer:** Jonafe Estrada  
**Section:** BSIT-3B  
**Technology:** PHP 8, MySQL/MariaDB, HTML, CSS, JavaScript, Bootstrap 5

---

## 1. System Overview

KostyumLumina is a Costume Rental Management System designed to help costume shops manage their costumes, customer reservations, rentals, and returns.

The system is developed to simplify rental transactions and reduce errors when calculating the amount of deposit that should be refunded to customers after returning rented costumes.

It automatically calculates late fees, damage charges, and the remaining deposit refund based on the rental and return information.

## 2. Problem Statement

Costume rental shops provide outfits for school programs, cultural celebrations, and Buwan ng Wika events. However, managing costume rentals and returns manually can cause difficulties for shop staff, especially when calculating the correct amount of money to return to customers.

Staff may experience problems tracking rental dates, identifying late returns, checking damaged costumes, and calculating deposit deductions.

KostyumLumina addresses these problems by providing a centralized system that records costume information, rental transactions, and return details while automatically calculating the customer's deposit refund.

## 3. System Objectives

The system aims to:

1. Manage costume information and availability.
2. Record and monitor customer reservations and rentals.
3. Track rental dates and return dates.
4. Automatically calculate late fees and damage charges.
5. Calculate the correct deposit refund.
6. Allow customers to view available costumes and their own rental records.
7. Help staff monitor currently rented costumes and returned items.

## 4. User Roles and Permissions

### Shop Staff
- Add, edit, and delete costumes.
- Manage costume availability.
- View and manage all rental transactions.
- Record costume returns.
- Record costume conditions.
- Manage late fees and damage charges.
- View customer information.
- Monitor currently rented costumes.

### Customer
- Log in to their account.
- View available costumes.
- Reserve costumes.
- View their own rental transactions.
- Check their own return and refund information.
- View rental status.

Customers cannot access other customers' private rental information or perform staff-only operations.

## 5. Key Features

1. **User Authentication** – Secure login and logout for staff and customers.
2. **Costume Management** – Manage costume names, sizes, rates, deposits, and availability.
3. **Rental Management** – Record and manage reservations and rentals.
4. **Return Management** – Record return dates and costume conditions.
5. **Automatic Refund Calculation** – Automatically calculate the remaining deposit after applicable deductions.
6. **Late Fee Calculation** – Charge ₱50 per day after the due date.
7. **Damage Charge Management** – Record charges for damaged costumes.
8. **Lost Costume Handling** – Apply a charge at least equal to the costume deposit.
9. **Rental Monitoring** – Display costumes that are currently rented out.
10. **Customer Dashboard** – Allow customers to monitor their own rentals and refunds.

## 6. Database Design

The system uses four main database tables.

### A. Users Table

| Field | Data Type | Description |
|---|---|---|
| id | INT | Primary key |
| username | VARCHAR(30) | Login username |
| name | VARCHAR(100) | User's full name |
| email | VARCHAR(120) | Email address |
| password | VARCHAR(255) | Hashed password |
| role | ENUM | Staff or customer |

### B. Costumes Table

| Field | Data Type | Description |
|---|---|---|
| id | INT | Primary key |
| costume_name | VARCHAR(100) | Costume name |
| size | ENUM | Costume size |
| daily_rate | DECIMAL(10,2) | Daily rental price |
| deposit | DECIMAL(10,2) | Security deposit |
| description | TEXT | Costume description |
| availability_status | ENUM | Available, reserved, rented, maintenance |

### C. Rentals Table

| Field | Data Type | Description |
|---|---|---|
| id | INT | Primary key |
| customer_id | INT | Foreign key to users |
| costume_id | INT | Foreign key to costumes |
| rental_date | DATE | Rental start date |
| due_date | DATE | Expected return date |
| total_amount | DECIMAL(10,2) | Rental amount |
| status | ENUM | Reserved, rented, returned, cancelled |

### D. Returns Table

| Field | Data Type | Description |
|---|---|---|
| id | INT | Primary key |
| rental_id | INT | Foreign key to rentals |
| return_date | DATE | Actual return date |
| item_condition | ENUM | Good, damaged, lost |
| late_fee | DECIMAL(10,2) | Late return charge |
| damage_charge | DECIMAL(10,2) | Damage charge |
| refund_amount | DECIMAL(10,2) | Remaining deposit refund |

## 7. Database Relationships

- One user can have many rental transactions.
- One costume can appear in many rental records over time.
- One rental belongs to one customer.
- One rental is associated with one costume.
- One rental can have one return record.

**Relationship structure:**

USERS → RENTALS  
COSTUMES → RENTALS  
RENTALS → RETURNS

Database name: `kostyumlumina`

## 8. Automatic Refund Calculation

The system calculates the customer's remaining deposit after deducting applicable charges.

**Formula:**

Refund Amount = Deposit − Late Fee − Damage Charge

Example:

| Description | Amount |
|---|---:|
| Original Deposit | ₱800.00 |
| Late Fee | ₱100.00 |
| Damage Charge | ₱200.00 |
| Final Refund | ₱500.00 |

The refund cannot be negative. If deductions exceed the deposit, the refund is zero and any additional amount due should be handled separately.

### Business Rules
- Late fee is ₱50 per day after the due date.
- Good condition: Costume becomes available again.
- Damaged condition: Costume goes to maintenance for inspection.
- Lost condition: Apply a charge at least equal to the costume deposit.
- Deposit is separate from the rental amount.
- Rental amount is calculated using the number of rental days multiplied by the daily rate.
- The due date is exclusive in the rental-day calculation.

## 9. API Design

The application uses a PHP REST-style API with JSON responses and PHP session authentication.

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | api/session | Public | Check session and CSRF token |
| POST | api/auth/login | Public | User login |
| POST | api/auth/logout | Authenticated | User logout |
| GET | api/dashboard | Authenticated | Dashboard summary |
| GET | api/costumes | Authenticated | View costumes |
| POST | api/costumes | Staff | Add costume |
| PUT | api/costumes/{id} | Staff | Update costume |
| DELETE | api/costumes/{id} | Staff | Delete costume |
| GET | api/rentals | Authenticated | View rentals |
| POST | api/rentals | Authenticated | Create reservation |
| PUT | api/rentals/{id} | Staff | Update rental status |
| GET | api/returns | Staff | View return records |
| POST | api/returns | Staff | Process costume return |
| GET | api/users | Staff | View users |
| POST | api/users | Staff | Create customer account |
| GET | api/health.php | Public | Check API and database status |

All state-changing API requests require a valid CSRF token.

## 10. Project Structure

```text
KostyumLumina/
│
├── api/
│   ├── .htaccess
│   ├── health.php
│   └── index.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   │
│   └── js/
│       └── app.js
│
├── config/
│   ├── .htaccess
│   ├── config.php
│   ├── config.local.example.php
│   └── helpers.php
│
├── database.sql
├── index.php
├── setup_demo_passwords.php
└── README.md
```

## 11. System Requirements

- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.4+
- XAMPP
- Apache with mod_rewrite enabled
- PDO MySQL extension
- HTML, CSS, JavaScript
- Bootstrap 5
- Modern web browser
- Internet connection for Bootstrap CDN

## 12. Installation Guide

1. Extract the `KostyumLumina` project folder into:

   `C:\xampp\htdocs\`

2. Open XAMPP Control Panel.
3. Start Apache and MySQL.
4. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

5. Import the `database.sql` file.
6. Copy `config/config.local.example.php` to `config/config.local.php`.
7. Configure the database credentials for your XAMPP installation.
8. Open the application:

   `http://localhost/KostyumLumina/`

9. Log in using the demo accounts.

### Demo Accounts

**Staff Account**
- Username: admin
- Password: admin@123

**Customer Account**
- Username: 2026-0001
- Password: student@123

If demo passwords need resetting, use the local-only setup utility once and delete `setup_demo_passwords.php` immediately afterward.

## 13. Security Features

- Password hashing using PHP `password_hash()`.
- Password verification using `password_verify()`.
- PDO prepared statements.
- Session authentication.
- Session ID regeneration after successful login.
- CSRF token protection.
- Staff-only access restrictions.
- Customer data access restrictions.
- Local database configuration excluded from Git.
- HTTPS recommended for production deployment.

## 14. Deployment Configuration

The system supports a server-provided database configuration and a local development configuration.

The production configuration requires:

- Database host
- Database name
- Database username
- Database password

The local configuration is intended for XAMPP development.

Actual public deployment requires a hosting provider, database credentials, and hosting-specific configuration.

## 15. System Limitations and Future Improvements

The current version uses four main database tables and does not include a separate payment transaction ledger.

Possible future improvements include:

- Online payment integration.
- Password reset functionality.
- Audit logs.
- Automated testing.
- Advanced rental reports.
- Email notifications.
- Improved rental availability calendar.
- Production hosting and HTTPS configuration.

## 16. Verification Status

PHP syntax validation using `php -l` is documented as completed for the supplied PHP source files.

However, a complete live MySQL integration test, browser workflow test, and production deployment test still require actual execution in their respective environments.

## 17. Conclusion

KostyumLumina aims to improve the management of costume rental businesses by providing a centralized platform for managing costumes, reservations, rentals, and returns.

Its main feature is the automatic calculation of deposit refunds after considering late fees and damage charges. Through this system, shop staff can manage rental transactions more efficiently while customers can conveniently check available costumes and monitor their own rental information.
