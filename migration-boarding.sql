-- ============================================================
-- B-Ticket: boarding check (run once in phpMyAdmin, SQL tab or Import).
-- Safe to run twice: it only adds the column if it is missing.
-- ============================================================
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS boarded_at DATETIME NULL AFTER cancel_token;
