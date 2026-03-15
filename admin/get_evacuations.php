<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM evacuation_points");
    $points = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($points);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}