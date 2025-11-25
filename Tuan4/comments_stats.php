<?php
include "config.php";
header('Content-Type: application/json; charset=utf-8');

$product_id = (int) ($_GET['product_id'] ?? 0);
if ($product_id <= 0) {
    echo json_encode(['avg_rating' => null, 'count' => 0], JSON_UNESCAPED_UNICODE);
    exit;
}

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt, AVG(rating) AS avg_rating FROM comments WHERE product_id = $product_id");
$row = mysqli_fetch_assoc($res);
$avg = $row['avg_rating'] !== null ? round((float) $row['avg_rating'], 1) : null;
$count = (int) ($row['cnt'] ?? 0);

echo json_encode(['avg_rating' => $avg, 'count' => $count], JSON_UNESCAPED_UNICODE);
exit;
?>