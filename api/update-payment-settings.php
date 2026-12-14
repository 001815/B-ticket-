<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$mtn = isset($_POST["mtn"]) && $_POST["mtn"] == 1 ? 1 : 0;
$orange = isset($_POST["orange"]) && $_POST["orange"] == 1 ? 1 : 0;
$card = isset($_POST["card"]) && $_POST["card"] == 1 ? 1 : 0;

$stmt = $conn->prepare("
    UPDATE agency_settings
    SET mtn = ?, orange = ?, card = ?
    WHERE agency_id = ?
");
$stmt->execute([$mtn, $orange, $card, $agencyId]);

json_response(["message" => "Payment settings updated."]);
