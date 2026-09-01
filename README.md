# TripGo (B-Ticket) — Setup Guide

## 1. Import the database

Create a MySQL database (XAMPP/phpMyAdmin, or CLI) and import `schema.sql`:

    mysql -u root -p < schema.sql

This creates the `bticket` database with all tables. No fake admin
password is baked in — see step 3.

## 2. Configure the DB connection

Open `db.php` and confirm the credentials match your local MySQL setup
(defaults are `root` / no password / `localhost`, which is standard for
XAMPP/WAMP). Update if your setup differs.

## 3. Create your Super Admin account

Place the whole project folder in your server's web root (e.g.
`htdocs/tripgo`), then visit:

    http://localhost/tripgo/setup-admin.php

Fill in your name, email, phone, and a password. This creates the first
Super Admin account and **deletes itself automatically** afterward, so
it can't be reused by anyone else.

## 4. Log in

Go to `login.php` and sign in with the account you just created. From
the Super Admin dashboard you can create agencies (which also creates
each agency's admin login), and agency admins can add buses, trips,
and manage bookings from there.

## 5. Uploads folder

Logos, bus photos, and profile photos are saved to an `uploads/`
folder that's created automatically the first time someone uploads a
file. Make sure the web server has write permission to the project
folder.

## Notes on things left as placeholders

- **SMS/WhatsApp for password reset**: `api/send-reset-code.php` has a
  TODO marking exactly where to plug in a real gateway (e.g. Twilio,
  Africa's Talking). Until then, the verification code is returned in
  the API response itself so the reset flow is fully testable.
- **Payment methods** (MTN/Orange/Card) on the passenger checkout page
  are simulated — `api/process-payment.php` marks the booking as paid
  immediately rather than calling a real payment gateway. Swap in a
  real gateway call there when you're ready to accept real payments.

## Project structure

    /                     All pages (flat structure, matches how the
                          files reference each other)
    /api/                 All backend endpoints (JSON), one file per action
    /uploads/             User-uploaded images (auto-created)
    schema.sql            Full database schema
    setup-admin.php       One-time super admin creation (self-deletes)
    db.php                Database connection settings
