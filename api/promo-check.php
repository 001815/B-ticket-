<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/promo-common.php";
require_login();

$tripId = (int) ($_POST["trip_id"] ?? 0);
$seats = max(1, min(10, (int) ($_POST["seats"] ?? 1)));
$code = promo_clean_code($_POST["code"] ?? "");

if (!promo_tables_ready($conn)) {
    json_response(["valid" => false, "message" => "Promo codes are not available yet."]);
}

$stmt = $conn->prepare("SELECT id, agency_id, fare FROM trips WHERE id = ? AND status = 'Active' LIMIT 1");
$stmt->execute([$tripId]);
$trip = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$trip) json_response(["valid" => false, "message" => "This trip is no longer available."], 404);

[$promo, $err] = promo_lookup($conn, $code, $trip);
if (!$promo) json_response(["valid" => false, "message" => $err]);

$fare = (float) $trip["fare"];
$seatPrice = promo_seat_price($fare, $promo);
json_response([
    "valid" => true,
    "code" => $promo["code"],
    "label" => $promo["discount_type"] === "percent" ? ((int) $promo["discount_value"] . "% off") : ("XAF " . number_format((int) $promo["discount_value"]) . " off per seat"),
    "seat_price" => $seatPrice,
    "total" => $seatPrice * $seats,
    "saved" => ($fare - $seatPrice) * $seats,
    "message" => "Promo code applied.",
]);
