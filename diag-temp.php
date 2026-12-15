<?php
// TEMPORARY diagnostic page. Delete after use.
if (!hash_equals("a72c77061e9ccdbc", (string) ($_GET["k"] ?? ""))) { http_response_code(404); exit; }
@ini_set("display_errors", "1"); error_reporting(E_ALL);
header("Content-Type: text/plain; charset=utf-8");
echo "PHP " . PHP_VERSION . " | " . date("c") . "\n\n== files (size, modified) ==\n";
foreach (["db.php","session.php","api/bootstrap.php","api/agency-stats.php","api/get-agencies.php","api/Mailer.php","errors.js","manage-agencies.php"] as $f) {
    $p = __DIR__ . "/" . $f;
    echo str_pad($f, 26) . (is_file($p) ? filesize($p) . " bytes, " . date("Y-m-d H:i", filemtime($p)) : "MISSING") . "\n";
}
$bs = @file_get_contents(__DIR__ . "/api/bootstrap.php");
echo "\nbootstrap has json_response_then: " . (strpos((string)$bs, "json_response_then") !== false ? "yes" : "NO") . " | has crash handler: " . (strpos((string)$bs, "B-Ticket fatal") !== false ? "yes" : "NO") . "\n";
echo "\n== loading step by step ==\n";
register_shutdown_function(function () { $e = error_get_last(); if ($e) echo "\n[LAST ERROR] " . $e["message"] . " in " . $e["file"] . ":" . $e["line"] . "\n"; echo "\n== end ==\n"; });
try {
    require_once __DIR__ . "/session.php"; echo "session.php ok; user_id=" . ($_SESSION["user_id"] ?? "none") . " role=" . ($_SESSION["role"] ?? "-") . "\n";
    ob_start(); require_once __DIR__ . "/db.php"; $stray = ob_get_clean();
    echo "db.php ok" . (strlen($stray) ? " (printed " . strlen($stray) . " stray bytes: " . bin2hex(substr($stray,0,12)) . ")" : "") . "; \$conn " . (isset($conn) && $conn ? "ok" : "MISSING") . "\n";
    echo "fetch mode ok: " . ($conn->query("SELECT COUNT(*) AS c FROM agencies")->fetch()["c"] ?? "n/a") . " agencies\n";
    echo "error mode: " . $conn->getAttribute(PDO::ATTR_ERRMODE) . " (2 = exceptions)\n";
    require_once __DIR__ . "/api/bootstrap.php"; echo "bootstrap.php ok; function exists: " . (function_exists("require_role") ? "yes" : "NO") . "\n";
    ob_start(); require __DIR__ . "/api/agency-stats.php"; $out = ob_get_clean(); echo "agency-stats says: " . $out . "\n";
} catch (Throwable $t) { echo "\nEXCEPTION " . get_class($t) . ": " . $t->getMessage() . " in " . $t->getFile() . ":" . $t->getLine() . "\n"; }
