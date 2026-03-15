<?php
// File: admin/get_layers.php

// Ubah require_once menjadi path absolut atau relatif yang benar
require_once __DIR__ . '/config.php';  // Menggunakan __DIR__ untuk path absolut

header('Content-Type: application/json');

try {
    // Ambil data layer
    $layers = $pdo->query("SELECT * FROM map_layers WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil data titik evakuasi
    $evacuationPoints = $pdo->query("SELECT * FROM evacuation_points")->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil data legenda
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