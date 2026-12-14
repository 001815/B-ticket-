<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$stmt = $conn->prepare("SELECT name, email, phone, address, logo FROM agencies WHERE id = ?");
$stmt->execute([$agencyId]);
$agency = $stmt->fetch();

if (!$agency) {
    json_response(["error" => "Agency not found."], 404);
}

$stmt2 = $conn->prepare("SELECT * FROM agency_settings WHERE agency_id = ?");
$stmt2->execute([$agencyId]);
$settings = $stmt2->fetch();

if (!$settings) {
    // Safety net in case the settings row is missing for an older agency
    $conn->prepare("INSERT INTO agency_settings (agency_id) VALUES (?)")->execute([$agencyId]);
    $stmt2->execute([$agencyId]);
    $settings = $stmt2->fetch();
}

json_response(array_merge($agency, $settings));
