<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM map_legends");
    $dbLegends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data legenda
    $legends = [];
    foreach ($dbLegends as $legend) {
        $items = json_decode($legend['items'], true);
        $legends[$legend['layer_id']] = [
            'title' => $legend['title'],
            'items' => $items
        ];
    }
    
    echo json_encode($legends);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}