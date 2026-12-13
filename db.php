
<?php

$host = "sql204.infinityfree.com";
$dbname = "if0_42745469_bticket_db";
$username = "if0_42745469";
$password = "vaden2027";

try {

    $conn = new PDO(
        "mysql:host=$host;port=3306;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Database Connection Failed. Please try again later.");

}

?>
