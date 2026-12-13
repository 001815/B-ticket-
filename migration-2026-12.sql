-- ============================================================
-- B-Ticket: upgrade an EXISTING database (run once in phpMyAdmin,
-- on the SQL tab, BEFORE uploading the new code).
-- Fresh installs do not need this: schema.sql already has it all.
-- ============================================================

-- 1. Login lockout
ALTER TABLE users
    ADD COLUMN failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER last_login,
    ADD COLUMN locked_until  DATETIME NULL AFTER failed_logins;

-- 2. Password-reset guess limiter
ALTER TABLE password_resets
    ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER used;

-- 3. Allow a cancelled seat to be booked again
ALTER TABLE bookings
    ADD COLUMN cancel_token INT UNSIGNED NOT NULL DEFAULT 0 AFTER status;

-- Seats that were already cancelled get their own id as token.
UPDATE bookings SET cancel_token = id WHERE status = 'Cancelled';

-- Add the new key FIRST: the trip_id foreign key needs an index at all times.
ALTER TABLE bookings ADD UNIQUE KEY uniq_trip_seat_v2 (trip_id, seat_no, cancel_token);
ALTER TABLE bookings DROP INDEX uniq_trip_seat;

-- 4. Old reset codes are no longer valid under the new flow.
UPDATE password_resets SET used = 1;
