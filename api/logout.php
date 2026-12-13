<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . "/../session.php";
}

$_SESSION = [];
session_destroy();

header("Content-Type: application/json; charset=utf-8");
echo json_encode(["message" => "Logged out."]);
