<?php
require_once __DIR__ . "/bootstrap.php";

$userId = require_login();

$text = clean_text($_POST["text"] ?? "", 200);
if (!$text) {
    json_response(["error" => "Missing activity text."], 400);
}

$agencyId = !empty($_SESSION["agency_id"]) ? (int) $_SESSION["agency_id"] : null;

log_activity($conn, $agencyId, $userId, $text);

json_response(["message" => "Logged."]);
