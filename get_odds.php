<?php
require 'config.php';
header('Content-Type: application/json');

$category = $_GET['category'] ?? '';

if (!$category) {
    echo json_encode([]);
    exit;
}

$cutoffDate = date('Y-m-d', strtotime('-5 days'));

$stmt = $pdo->prepare("SELECT match_name AS `match`, pick, odds, DATE(posted_at) AS date FROM odds WHERE category = ? AND DATE(posted_at) >= ? ORDER BY posted_at DESC");
$stmt->execute([$category, $cutoffDate]);
$odds = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($odds);
?>