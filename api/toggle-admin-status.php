<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);
$status = $_POST["status"] ?? null;

if (!$id) {
    json_response(["error" => "Missing admin id."], 400);
}

if ($status === "Removed") {
    $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'agency'")->execute([$id]);
    json_response(["message" => "Administrator removed."]);
}

$stmt = $conn->prepare("SELECT status FROM users WHERE id = ? AND role = 'agency'");
$stmt->execute([$id]);
$admin = $stmt->fetch();

if (!$admin) {
    json_response(["error" => "Administrator not found."], 404);
}

$newStatus = $admin["status"] === "Active" ? "Suspended" : "Active";

$conn->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $id]);

json_response(["message" => "Status updated.", "status" => $newStatus]);