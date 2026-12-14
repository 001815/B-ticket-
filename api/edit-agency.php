<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);
$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$address = trim($_POST["address"] ?? "");

if (!$id || !$name || !$email || !$phone) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$stmt = $conn->prepare("
    UPDATE agencies
    SET name = ?, email = ?, phone = ?, address = ?
    WHERE id = ?
");
$stmt->execute([$name, $email, $phone, $address, $id]);

log_activity($conn, $id, require_login(), "Agency \"$name\" details were updated.");

json_response(["message" => "Agency updated successfully."]);
