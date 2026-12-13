<?php

$host = "sql204.infinityfree.com";
$dbname = "if0_42745469_bticket_db";
$username = "jong";
$password = "vaden12345";

try {

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die("Database Connection Failed: " . $e->getMessage());

}

?>
