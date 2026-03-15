<?php
require_once 'admin/config.php';

// Ambil data layer aktif dari database
$layers = $pdo->query("
    SELECT ml.*, ml.id as layer_id, ml.layer_name as layer_name
    FROM map_layers ml
    WHERE ml.is_active = 1
    ORDER BY ml.created_at DESC
")->fetchAll();

// Ambil data titik evakuasi
$evacuationPoints = $pdo->query("SELECT * FROM evacuation_points WHERE is_active = 1")->fetchAll();

// Ambil data legenda
$legends = $pdo->query("
    SELECT ml.id, ml.layer_id, ml.title, ml.items, 
           l.layer_name as layer_name
    FROM map_legends ml
    JOIN map_layers l ON ml.layer_id = l.id
    WHERE l.is_active = 1
")->fetchAll();

// Format legenda untuk frontend
$formattedLegends = [];
foreach ($legends as $legend) {
    $formattedLegends[$legend['layer_id']] = [
        'title' => $legend['title'],
        'items' => json_decode($legend['items'], true)
    ];
}

// Koordinat bounds untuk Singkawang (pastikan sesuai dengan area Anda)
$singkawangBounds = [
    'southwest' => ['lat' => 0.744860, 'lng' => 108.873853],  // Titik Barat Daya
    'northeast' => ['lat' => 1.018082, 'lng' => 109.176334]   // Titik Timur Laut
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebGIS Kerawanan Banjir Kota Singkawang</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/stylee.css">

    <head>

    <body>
        <div id="title-bar">
            <i class="fas fa-map-marked-alt"></i> Peta Kerawanan Banjir Kota Singkawang
        </div>
        <div id="adminButton"
            style="position:fixed; top:20px; left:50px; width:50px; height:50px; background:white; border-radius:50%; display:flex; align-items:center; justify-content:center; z-index:1000; box-shadow:0 2px 5px rgba(0,0,0,0.2);">
            <i class="fas fa-user-cog" style="font-size:20px; color:#333;"></i>
        </div>
        <div id="map"></div>

        <!-- Floating Controls -->
        <div class="floating-controls">
            <div class="floating-icon" id="warningIcon" title="Peringatan Dini BMKG">
                <i class="fas fa-exclamation-triangle text-danger"></i>
            </div>
            <div class="floating-icon" id="infoIcon" title="Informasi Banjir">
                <i class="fas fa-info-circle text-primary"></i>
            </div>
            <div class="floating-icon" id="statsIcon" title="Statistik Risiko">
                <i class="fas fa-chart-bar text-warning"></i>
            </div>
        </div>

        <!-- Stats Modal -->
        <div class="custom-modal" id="statsModal">
            <div class="modal-header">
                <h5><i class="fas fa-chart-bar"></i> Statistik Risiko</h5>
                <span class="modal-close" id="closeStats">&times;</span>
            </div>
            <div class="district-risk">
                <span class="district-name">Singkawang Barat</span>
                <span class="district-percent">25%</span>
                <div class="progress mt-1" style="height: 8px;">
                    <div class="progress-bar bg-danger" role="progressbar" style="width: 26%" aria-valuenow="26"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="district-risk">
                <span class="district-name">Singkawang Tengah</span>
                <span class="district-percent">24%</span>
                <div class="progress mt-1" style="height: 8px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 23%" aria-valuenow="23"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="district-risk">
                <span class="district-name">Singkawang Utara</span>
                <span class="district-percent">20%</span>
                <div class="progress mt-1" style="height: 8px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 22%" aria-valuenow="22"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="district-risk">
                <span class="district-name">Singkawang Selatan</span>
                <span class="district-percent">16%</span>
                <div class="progress mt-1" style="height: 8px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 13%" aria-valuenow="13"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="district-risk">
                <span class="district-name">Singkawang Timur</span>
                <span class="district-percent">15%</span>
                <div class="progress mt-1" style="height: 8px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 16%" aria-valuenow="16"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>

        <!-- BMKG Warning Modal -->
        <div class="custom-modal" id="warningModal">
            <div class="modal-header">
                <h5><i class="fas fa-exclamation-triangle"></i> Peringatan Dini</h5>
                <span class="modal-close" id="closeWarning">&times;</span>
            </div>
            <div id="warningContent">
                <p>Memuat informasi peringatan dini BMKG...</p>
            </div>
        </div>

        <!-- Panel Informasi -->
        <div id="info" class="map-overlay">
            <h5><i class="fas fa-info-circle"></i> Informasi Peta</h5>
            <div id="pd">
                <p>Gerakkan mouse di atas peta untuk melihat koordinat</p>
            </div>
        </div>

        <!-- Panel Legenda -->
        <div id="legend" class="map-overlay">
            <h5><i class="fas fa-layer-group"></i> Legenda</h5>
            <div id="legend-content">
                <!-- Legenda akan diisi secara dinamis -->
            </div>
        </div>

        <!-- Kontrol layer di sebelah kiri -->
        <div id="sidebar" class="map-overlay">
            <h5><i class="fas fa-sliders-h"></i> Kontrol Layer</h5>

            <!-- Peta Dasar -->
            <div class="layer-control">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="baseMapToggle" checked disabled>
                </div>
                <label for="baseMapToggle">Peta Dasar</label>
            </div>

            <?php foreach ($layers as $layer): ?>
            <div class="layer-control <?= $layer['is_default'] ? 'active-layer' : '' ?>">
                <div class="form-check form-switch">
                    <input class="form-check-input layer-toggle" type="checkbox" id="layer_<?= $layer['id'] ?>"
                        data-layer-id="<?= $layer['id'] ?>" <?= $layer['is_default'] ? 'checked' : '' ?>>
                </div>
                <label for="layer_<?= $layer['id'] ?>"><?= htmlspecialchars($layer['layer_name']) ?></label>
                <div class="opacity-control">
                    <input type="range" class="form-range opacity-slider" min="0" max="1" step="0.1" value="0.8"
                        data-layer-id="<?= $layer['id'] ?>">
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Layer Titik Evakuasi -->
            <div class="layer-control">
                <div class="form-check form-switch">
                    <input class="form-check-input layer-toggle" type="checkbox" id="evacuationLayer" checked>
                </div>
                <label for="evacuationLayer">Titik Evakuasi</label>
                <div class="opacity-control">
                    <input type="range" class="form-range opacity-slider" min="0" max="1" step="0.1" value="0.8"
                        data-layer-id="evacuation">
                </div>
            </div>
        </div>
        <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
        // Redirect ke halaman admin ketika tombol admin diklik
        document.getElementById('adminButton').addEventListener('click', function() {
            window.location.href = 'admin/admin.php';
        });
        // Data dari PHP ke JavaScript
        const mapData = {
            layers: <?= json_encode($layers) ?>,
            points: <?= json_encode($evacuationPoints) ?>,
            legends: <?= json_encode($formattedLegends) ?>,
            bounds: <?= json_encode($singkawangBounds) ?>
        };
        </script>
        <script src="js/scripts.js"></script>

    </body>

</html>