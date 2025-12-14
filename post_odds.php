<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require 'config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

$category = $input['category'] ?? '';
$match = $input['match'] ?? '';
$league = $input['league'] ?? 'Premier League';  // New field
$pick = $input['pick'] ?? '';
$odds = $input['odds'] ?? '';

if (!$category || !$match || !$pick || !$odds) {
    echo json_encode(['success' => false, 'message' => 'All fields required']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO odds (category, match_name, league, pick, odds) VALUES (?, ?, ?, ?, ?)");
    $success = $stmt->execute([$category, $match, $league, $pick, $odds]);

    echo json_encode(['success' => $success, 'message' => $success ? 'Posted!' : 'Failed']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>