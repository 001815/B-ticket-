<?php
// TEMPORARY diagnostic page. Delete this file after use.
if (!hash_equals("c53857686cd42153", (string) ($_GET["k"] ?? ""))) { http_response_code(404); exit; }
header("Content-Type: text/plain; charset=utf-8");
echo "PHP " . PHP_VERSION . " | " . date("c") . "\n\n== files ==\n";
foreach (["db.php","session.php","esc.js","api/bootstrap.php","api/Mailer.php","api/get-trip-seats.php","api/get-trip-details.php","api/db.php","seats-selection.php"] as $f) {
    echo str_pad($f, 28) . (is_file(__DIR__ . "/" . $f) ? filesize(__DIR__ . "/" . $f) . " bytes, " . date("Y-m-d H:i", filemtime(__DIR__ . "/" . $f)) : "MISSING") . "\n";
}
echo "\n== session ==\n";
set_error_handler(function ($no, $str, $file, $line) { echo "[php warning] $str at " . basename($file) . ":$line\n"; return true; });
register_shutdown_function(function () {
    $out = ob_get_level() ? ob_get_clean() : "";
    echo "\n== endpoint output ==\n" . $out . "\n";
    $e = error_get_last();
    if ($e) echo "\n== last PHP error ==\n" . $e["message"] . " in " . basename($e["file"]) . ":" . $e["line"] . "\n";
    echo "\n== done ==\n";
});
try {
    require __DIR__ . "/api/bootstrap.php";
    echo "bootstrap loaded OK; logged in as user_id=" . ($_SESSION["user_id"] ?? "none") . " role=" . ($_SESSION["role"] ?? "-") . "\n";
    echo "db connection: " . (isset($conn) ? "ok" : "MISSING \$conn") . "\n";
    $tid = (int) $conn->query("SELECT id FROM trips ORDER BY id DESC LIMIT 1")->fetchColumn();
    echo "testing trip id $tid\n";
    foreach (["users" => ["status","failed_logins","locked_until"], "bookings" => ["cancel_token"], "password_resets" => ["attempts"]] as $t => $cols) {
        foreach ($cols as $c) {
            $ok = $conn->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetch();
            echo "column $t.$c: " . ($ok ? "ok" : "MISSING (run the migration)") . "\n";
        }
    }
    ob_start();
    $_GET["trip_id"] = $tid;
    require __DIR__ . "/api/get-trip-seats.php";
} catch (Throwable $t) {
    echo "\nEXCEPTION " . get_class($t) . ": " . $t->getMessage() . " in " . basename($t->getFile()) . ":" . $t->getLine() . "\n";
}
