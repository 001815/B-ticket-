<?php
/*
 * Shared helpers for the agency boarding check.
 * Every query in the boarding files is limited to the logged-in agency's own bookings.
 */
function boarding_require_column(PDO $conn): void {
    try {
        $has = (bool) $conn->query("SHOW COLUMNS FROM bookings LIKE 'boarded_at'")->fetch();
    } catch (Throwable $e) { $has = false; }
    if (!$has) {
        json_response(["error" => "Boarding needs a one-time database update. Ask the administrator to run migration-boarding.sql in phpMyAdmin."], 503);
    }
}

/** Accepts "TG-ABC123", "TG-ABC123-S4" or a pasted/scanned verification link. Returns "" when invalid. */
function boarding_clean_reference(string $raw): string {
    $raw = strtoupper(trim($raw));
    if (preg_match('/REF=([A-Z0-9\-]+)/', $raw, $m)) $raw = $m[1];          // scanned QR link
    return preg_match('/^TG-[A-Z0-9]{6}(-S[0-9]{1,3})?$/', $raw) ? $raw : "";
}

/** Plain-language state of one ticket row (columns from bookings + trips). */
function boarding_state(array $b): array {
    if ($b["status"] === "Cancelled")       return ["cancelled", "Cancelled ticket - do not board."];
    if ($b["status"] !== "Confirmed")       return ["unpaid", "Payment not confirmed."];
    if (($b["trip_status"] ?? "") === "Cancelled") return ["trip_cancelled", "This trip was cancelled."];
    if (!empty($b["boarded_at"]))           return ["boarded", "Already boarded at " . substr($b["boarded_at"], 11, 5) . "."];
    if ($b["travel_date"] !== $b["today"])  return ["wrong_day", "This ticket is for " . $b["travel_date"] . ", not today."];
    return ["ok", "Valid - ready to board."];
}
