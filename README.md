# B-Ticket

A multi-agency intercity bus booking platform built with PHP 8, MySQL (PDO), Bootstrap and jQuery.
Passengers search trips, pick seats, pay and receive a QR-coded ticket; agencies manage their own
buses, trips and bookings; a super admin oversees every agency.

**Live demo:** https://bticket05.infinityfreeapp.com/

> **Payments are a labelled demo.** The MTN / Orange / card screens simulate a payment
> (`DEMO-` transaction references). No real money moves and no real payment gateway is connected.

## Roles

| Role | Can do |
|------|--------|
| Passenger | Search trips, book seats, pay (demo), view/cancel tickets, review agencies |
| Agency admin | Manage own buses, trips, bookings, payments, settings and reports |
| Super admin | Manage agencies and agency admins, see all bookings, buses, payments and reports |

## Tech

PHP 8 + PDO (MySQL/MariaDB) - jQuery - Bootstrap 5 - Chart.js - Font Awesome (vendored in `vendor/`).

## Setup

### 1. Database
Create an **empty** database (XAMPP: phpMyAdmin > New. InfinityFree: *MySQL Databases*), select it,
then import `schema.sql`. The file has no `CREATE DATABASE` so it works on shared hosting.

Upgrading an existing database from the earlier version? Run `migration-2026-12.sql` once in
phpMyAdmin (SQL tab) **before** uploading the new code.

### 2. Configuration (credentials are never committed)
Copy each template and fill it in. The real `*.local.php` files are git-ignored.

| Template | Copy to | Purpose |
|----------|---------|---------|
| `db.local.example.php` | `db.local.php` (or put the same settings straight into your server's own `db.php`) | Database host, name, user, password, setup key |
| `mail-config.local.example.php` | `mail-config.local.php` | SMTP for booking emails (optional) |
| `sms-config.local.example.php` | `sms-config.local.php` | Africa's Talking SMS for password reset |

Local XAMPP example for `db.local.php`: host `localhost`, dbname `bticket`, user `root`, empty password.

### 3. First super admin
1. Set a long random `setup_key` in `db.local.php`.
2. Open `setup-admin.php?key=YOUR_KEY` once and create the admin (password min. 10 characters).
3. Delete `setup-admin.php` and clear `setup_key` afterwards.

### 4. Deploy to InfinityFree
Upload everything (including `vendor/`) to `htdocs/`, plus your three `*.local.php` files.
Keep `uploads/` (with its `.htaccess`) writable.

## Security notes
- Passwords hashed with `password_hash`; prepared statements everywhere.
- Password reset requires the SMS code at every step, with a guess limit and request throttle.
- Login: generic error message, session id regenerated, temporary lockout after repeated failures.
- Sessions: HttpOnly, SameSite=Lax (Secure on HTTPS). Cross-site POSTs are rejected.
- Suspended users/agencies are blocked on their next request, not only at login.
- All API data is HTML-escaped before display (`esc.js`) and `<`/`>` are stripped on write.
- Uploads are checked by content (real jpg/png/webp, max 3 MB), renamed, and the upload folder cannot execute scripts.
- `SMS_DEBUG_MODE` defaults to `false`; never enable it on a public site (it returns the reset code in the response).
- The public ticket-verification page needs an exact ticket reference and masks the passenger name.

## Known limitations / roadmap
- Real payment gateway (MTN MoMo, Orange Money, card) not integrated.
- Booking confirmation e-mail is sent after payment when SMTP is configured in `mail-config.local.php` (Gmail on port 587 works on InfinityFree); with no SMTP settings nothing is sent and bookings still work.
- Seats are numbered `S1..Sn` (no seat-map layout per bus type).
