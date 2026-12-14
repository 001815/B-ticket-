<?php
/*
 * Database bootstrap. Credentials live in db.local.php (git-ignored).
 * See db.local.example.php for the template.
 */

$__cfgFile = __DIR__ . "/db.local.php";
if (!is_file($__cfgFile)) {
    http_response_code(500);
    error_log("B-Ticket: db.local.php is missing (copy db.local.example.php).");
    die("Server is not configured. Please contact the administrator.");
}
$__cfg = require $__cfgFile;

$host     = $__cfg["host"] ?? "";
// Accept the old "database name" spelling too, so existing server files keep working.
$dbname   = $__cfg["dbname"] ?? ($__cfg["database name"] ?? "");
$username = $__cfg["username"] ?? "";
$password = $__cfg["password"] ?? "";
if (!defined("SETUP_KEY")) {
    define("SETUP_KEY", (string)($__cfg["setup_key"] ?? ""));
}
unset($__cfg, $__cfgFile);

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Never leak connection details to the browser.
    error_log("B-Ticket DB connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Database connection failed. Please try again later.");
}
