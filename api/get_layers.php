<?php
// File: api/get_layers.php
require_once __DIR__ . '/../admin/config.php';

header('Content-Type: application/json');

try {
    // Ambil data layer aktif
    $layers = $pdo->query("SELECT * FROM map_layers WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil semua titik evakuasi
    $evacuationPoints = $pdo->query("SELECT * FROM evacuation_points")->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil semua legenda
    $legends = $pdo->query("SELECT * FROM map_legends")->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'layers' => $layers,
        'evacuationPoints' => $evacuationPoints,
        'legends' => $legends
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}