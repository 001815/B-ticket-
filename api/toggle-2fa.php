<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$enabled = isset($_POST["enabled"]) && $_POST["enabled"] == 1 ? 1 : 0;

$conn->prepare("UPDATE agency_settings SET two_factor = ? WHERE agency_id = ?")
     ->execute([$enabled, $agencyId]);

json_response(["message" => $enabled ? "Two-factor authentication enabled." : "Two-factor authentication disabled."]);
