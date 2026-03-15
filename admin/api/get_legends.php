<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_GET['layer_id'])) {
    echo json_encode([]);
    exit;
}

$layer_id = (int)$_GET['layer_id'];
$stmt = $pdo->prepare("SELECT * FROM legends WHERE layer_id = ? ORDER BY id");
$stmt->execute([$layer_id]);
$legends = $stmt->fetchAll();

echo json_encode($legends);