<?php
require_once __DIR__ . "/bootstrap.php";

$limit = (int) ($_GET["limit"] ?? 6);
if ($limit < 1 || $limit > 20) $limit = 6;

$stmt = $conn->prepare("
    SELECT
        reviews.rating, reviews.comment, reviews.created_at,
        users.full_name AS passenger,
        agencies.name AS agency
    FROM reviews
    JOIN users ON reviews.user_id = users.id
    JOIN agencies ON reviews.agency_id = agencies.id
    WHERE reviews.comment IS NOT NULL AND reviews.comment != ''
    ORDER BY reviews.id DESC
    LIMIT $limit
");
$stmt->execute();
$reviews = $stmt->fetchAll();

$avgStmt = $conn->query("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total FROM reviews");
$summary = $avgStmt->fetch();

json_response([
    "reviews" => $reviews,
    "average_rating" => $summary["avg_rating"] ?? 0,
    "total_reviews" => (int) $summary["total"],
]);
