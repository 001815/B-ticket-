<?php
/* Shared promo-code helpers. Requires bootstrap.php (PDO in $conn). */

function promo_tables_ready(PDO $conn): bool {
    try { $conn->query("SELECT 1 FROM promo_codes LIMIT 1"); return true; }
    catch (Throwable $e) { return false; }
}

function promo_clean_code($raw): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $raw));
}

/**
 * Find a usable promo code for a trip. Returns [promoRow|null, errorMessage|null].
 * A code only works for trips of the agency that created it.
 */
function promo_lookup(PDO $conn, string $code, array $trip, bool $lock = false): array {
    $code = promo_clean_code($code);
    if ($code === "") return [null, "Enter a promo code."];

    $stmt = $conn->prepare("SELECT * FROM promo_codes WHERE code = ? LIMIT 1" . ($lock ? " FOR UPDATE" : ""));
    $stmt->execute([$code]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$p || (int) $p["agency_id"] !== (int) $trip["agency_id"]) return [null, "This promo code is not valid for this trip."];
    if (!(int) $p["is_active"]) return [null, "This promo code is no longer active."];
    $today = date("Y-m-d");
    if ($p["valid_from"] && $today < $p["valid_from"]) return [null, "This promo code is not active yet."];
    if ($p["valid_until"] && $today > $p["valid_until"]) return [null, "This promo code has expired."];
    if ($p["max_uses"] !== null && (int) $p["used_count"] >= (int) $p["max_uses"]) return [null, "This promo code has been used up."];
    return [$p, null];
}

/** Price of ONE seat after the discount (never below 0, whole XAF). */
function promo_seat_price(float $fare, array $promo): float {
    if ($promo["discount_type"] === "percent") {
        $v = max(0, min(100, (int) $promo["discount_value"]));
        return max(0, round($fare * (100 - $v) / 100));
    }
    return max(0, $fare - (int) $promo["discount_value"]);
}
