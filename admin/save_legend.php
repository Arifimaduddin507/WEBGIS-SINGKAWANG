<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method not allowed');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$layer_id = sanitize($_POST['layer_id']);
$title = sanitize($_POST['title']);
$items = $_POST['items'];

// Validasi items
$validItems = [];
foreach ($items as $item) {
    if (!isset($item['color']) || !isset($item['label'])) continue;
    $validItems[] = [
        'color' => sanitize($item['color']),
        'label' => sanitize($item['label'])
    ];
}

if (empty($validItems)) {
    $_SESSION['error'] = 'Minimal harus ada satu item legenda';
    header('Location: admin.php');
    exit;
}

try {
    if ($id > 0) {
        // Update existing legend
        $stmt = $pdo->prepare("UPDATE map_legends SET title = ?, items = ? WHERE id = ?");
        $stmt->execute([$title, json_encode($validItems), $id]);
    } else {
        // Insert new legend
        $stmt = $pdo->prepare("INSERT INTO map_legends (layer_id, title, items) VALUES (?, ?, ?)");
        $stmt->execute([$layer_id, $title, json_encode($validItems)]);
    }
    
    $_SESSION['success'] = 'Legenda berhasil disimpan!';
} catch (PDOException $e) {
    $_SESSION['error'] = 'Gagal menyimpan legenda: ' . $e->getMessage();
}

header('Location: admin.php');
exit;