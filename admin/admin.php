<?php
require_once 'config.php';

// Cek login
if (!isset($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

// Fungsi upload file
function uploadFile($file, $layerType) {
    $targetDir = "../img_layer/";
    if (!file_exists($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            return ['success' => false, 'message' => 'Gagal membuat folder upload.'];
        }
    }

    $originalName = basename($file["name"]);
    $newName = time() . '_' . $originalName;
    $targetFile = $targetDir . $newName;
    $relativePath = 'img_layer/' . $newName;
    
    // Dapatkan ekstensi file
    $fileExtension = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    // Validasi berbeda untuk raster dan vector
    if ($layerType === 'raster') {
        $allowedFormats = ['jpg', 'jpeg', 'png', 'gif', 'tif', 'tiff'];
        
        // Validasi khusus untuk gambar
        $check = getimagesize($file["tmp_name"]);
        if ($check === false) {
            return ['success' => false, 'message' => 'File bukan gambar yang valid.'];
        }
    } else { // vector
        $allowedFormats = ['geojson', 'json', 'shp', 'shx', 'dbf', 'prj'];
    }

    if ($file["size"] > 5000000) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 5MB.'];
    }

    if (!in_array($fileExtension, $allowedFormats)) {
        return ['success' => false, 'message' => 'Format file tidak didukung.'];
    }

    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        chmod($targetFile, 0644);
        return ['success' => true, 'file_path' => $relativePath];
    } else {
        return ['success' => false, 'message' => 'Terjadi kesalahan saat upload file.'];
    }
}
// In the add_layer POST handler
if (isset($_POST['add_layer'])) {
    $layerType = sanitize($_POST['layer_type']);
    $uploadResult = uploadFile($_FILES['layer_file'], $layerType);
    
    if ($uploadResult['success']) {
        $stmt = $pdo->prepare("INSERT INTO map_layers (layer_name, layer_type, file_path, is_vector) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            sanitize($_POST['layer_name']),
            $layerType,
            $uploadResult['file_path'],
            ($layerType === 'vector') ? 1 : 0
        ]);
        $_SESSION['success'] = "Layer berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = $uploadResult['message'];
    }
    header('Location: admin.php');
    exit;
}

// In the edit_layer POST handler
if (isset($_POST['edit_layer'])) {
    $id = (int)$_POST['id'];
    $data = [
        'layer_name' => sanitize($_POST['layer_name']),
        'layer_type' => sanitize($_POST['layer_type']),
        'id' => $id
    ];

        if (!empty($_FILES['layer_file']['name'])) {
        $uploadResult = uploadFile($_FILES['layer_file'], $_POST['layer_type']);
        if ($uploadResult['success']) {
            // Hapus file lama
            $stmt = $pdo->prepare("SELECT file_path FROM map_layers WHERE id = ?");
            $stmt->execute([$id]);
            $oldFile = $stmt->fetchColumn();
            if ($oldFile && file_exists("../" . $oldFile)) {
                unlink("../" . $oldFile);
            }
            $data['file_path'] = $uploadResult['file_path'];
        } else {
            $_SESSION['error'] = $uploadResult['message'];
            header('Location: admin.php');
            exit;
        }
    }

    $sql = "UPDATE map_layers SET layer_name = :layer_name, layer_type = :layer_type" . 
           (isset($data['file_path']) ? ", file_path = :file_path" : "") . 
           " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
    $_SESSION['success'] = "Layer berhasil diperbarui!";
    header('Location: admin.php');
    exit;
}

if (isset($_GET['delete_layer'])) {
    $id = (int)$_GET['delete_layer'];
    $stmt = $pdo->prepare("SELECT file_path FROM map_layers WHERE id = ?");
    $stmt->execute([$id]);
    $filePath = $stmt->fetchColumn();
    
    if ($filePath && file_exists("../" . $filePath)) {
        unlink("../" . $filePath);
    }
    
    $pdo->prepare("DELETE FROM map_layers WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Layer berhasil dihapus!";
    header('Location: admin.php');
    exit;
}// Proses tambah titik evakuasi
if (isset($_POST['add_evacuation'])) {
    $name = sanitize($_POST['name']);
    $latitude = (float)$_POST['latitude'];
    $longitude = (float)$_POST['longitude'];
    $capacity = sanitize($_POST['capacity']);
    $facilities = sanitize($_POST['facilities']);
    $contact = sanitize($_POST['contact']);
    
    $stmt = $pdo->prepare("INSERT INTO evacuation_points (name, latitude, longitude, capacity, facilities, contact) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $latitude, $longitude, $capacity, $facilities, $contact]);
    $_SESSION['success'] = "Titik evakuasi berhasil ditambahkan!";
    header('Location: admin.php');
    exit;
}

// Proses edit titik evakuasi
if (isset($_POST['edit_evacuation'])) {
    $id = (int)$_POST['id'];
    $name = sanitize($_POST['name']);
    $latitude = (float)$_POST['latitude'];
    $longitude = (float)$_POST['longitude'];
    $capacity = sanitize($_POST['capacity']);
    $facilities = sanitize($_POST['facilities']);
    $contact = sanitize($_POST['contact']);
    
    $stmt = $pdo->prepare("UPDATE evacuation_points SET name = ?, latitude = ?, longitude = ?, capacity = ?, facilities = ?, contact = ? WHERE id = ?");
    $stmt->execute([$name, $latitude, $longitude, $capacity, $facilities, $contact, $id]);
    $_SESSION['success'] = "Titik evakuasi berhasil diperbarui!";
    header('Location: admin.php');
    exit;
}

// Proses hapus titik evakuasi
if (isset($_GET['delete_evacuation'])) {
    $id = (int)$_GET['delete_evacuation'];
    
    $stmt = $pdo->prepare("DELETE FROM evacuation_points WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Titik evakuasi berhasil dihapus!";
    header('Location: admin.php');
    exit;
}

// Proses CRUD Legenda
if (isset($_POST['save_legend'])) {
    $layer_id = (int)$_POST['layer_id']; // Pastikan berupa integer
    $title = sanitize($_POST['title']);
    $items = [];
    
    // Validasi item legenda
    foreach ($_POST['items'] as $item) {
        if (!empty($item['color']) && !empty($item['label'])) {
            $items[] = [
                'color' => sanitize($item['color']),
                'label' => sanitize($item['label'])
            ];
        }
    }
    
    if (empty($items)) {
        $_SESSION['error'] = 'Minimal harus ada satu item legenda';
        header('Location: admin.php');
        exit;
    }
    
    // CEK APAKAH LAYER ID ADA DI DATABASE
    $checkLayer = $pdo->prepare("SELECT id FROM map_layers WHERE id = ?");
    $checkLayer->execute([$layer_id]);
    
    if (!$checkLayer->fetch()) {
        $_SESSION['error'] = 'Layer yang dipilih tidak valid';
        header('Location: admin.php');
        exit;
    }
    
    // Lanjutkan dengan insert/update
    $stmt = $pdo->prepare("SELECT id FROM map_legends WHERE layer_id = ?");
    $stmt->execute([$layer_id]);
    
    if ($stmt->fetch()) {
        // Update
        $stmt = $pdo->prepare("UPDATE map_legends SET title = ?, items = ? WHERE layer_id = ?");
        $stmt->execute([$title, json_encode($items), $layer_id]);
    } else {
        // Insert baru
        $stmt = $pdo->prepare("INSERT INTO map_legends (layer_id, title, items) VALUES (?, ?, ?)");
        $stmt->execute([$layer_id, $title, json_encode($items)]);
    }
    
    $_SESSION['success'] = 'Legenda berhasil disimpan!';
    header('Location: admin.php');
    exit;
}

if (isset($_GET['delete_legend'])) {
    $id = (int)$_GET['delete_legend'];
    $pdo->prepare("DELETE FROM map_legends WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Legenda berhasil dihapus!";
    header('Location: admin.php');
    exit;
}

// Ambil data
$layers = $pdo->query("SELECT * FROM map_layers ORDER BY created_at DESC")->fetchAll();
$evacuationPoints = $pdo->query("SELECT * FROM evacuation_points")->fetchAll();
$legends = $pdo->query("SELECT * FROM map_legends")->fetchAll();

// Format legenda untuk ditampilkan
$formattedLegends = [];
foreach ($legends as $legend) {
    $formattedLegends[$legend['layer_id']] = [
        'id' => $legend['id'],
        'title' => $legend['title'],
        'items' => json_decode($legend['items'], true)
    ];
}

$layerTypes = [
    'flood' => 'Kerawanan Banjir',
    'riverDensity' => 'Kerapatan Sungai',
    'rain' => 'Curah Hujan',
    'slope' => 'Kemiringan Lereng',
    'elevation' => 'Ketinggian Lahan',
    'landuse' => 'Penggunaan Lahan',
    'soil' => 'Jenis Tanah'
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - WebGIS Banjir Singkawang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../admin/css/style.css" rel="stylesheet">

</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-map-marked-alt me-2"></i>Admin Panel</a>
            <div class="d-flex">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="../index.php"><i class="fas fa-globe me-1"></i> Lihat
                            Peta</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>
                            Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h3><i class="fas fa-layer-group text-primary"></i></h3>
                        <h5><?= count($layers) ?></h5>
                        <p class="text-muted">Layer Peta</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h3><i class="fas fa-home text-success"></i></h3>
                        <h5><?= count($evacuationPoints) ?></h5>
                        <p class="text-muted">Titik Evakuasi</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h3><i class="fas fa-legend text-warning"></i></h3>
                        <h5><?= count($legends) ?></h5>
                        <p class="text-muted">Legenda</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Layer Management -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-layer-group me-2"></i>Manajemen Layer</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addLayerModal">
                    <i class="fas fa-plus me-1"></i>Tambah Layer
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Layer</th>
                                <th>Tipe</th>
                                <th>File</th>
                                <th>Terakhir Update</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($layers as $layer): ?>
                            <tr>
                                <td><?= htmlspecialchars($layer['layer_name']) ?></td>
                                <td><?= ucfirst($layer['layer_type']) ?></td>
                                <td><?= htmlspecialchars(basename($layer['file_path'])) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($layer['updated_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1 edit-layer-btn"
                                        data-id="<?= $layer['id'] ?>"
                                        data-name="<?= htmlspecialchars($layer['layer_name']) ?>"
                                        data-type="<?= $layer['layer_type'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="?delete_layer=<?= $layer['id'] ?>" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Yakin ingin menghapus layer ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Evacuation Points Management -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-home me-2"></i>Manajemen Titik Evakuasi</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addEvacuationModal">
                    <i class="fas fa-plus me-1"></i>Tambah Titik
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Lokasi</th>
                                <th>Koordinat</th>
                                <th>Kapasitas</th>
                                <th>Kontak</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($evacuationPoints as $point): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($point['name']); ?></td>
                                <td><?php echo $point['latitude']; ?>, <?php echo $point['longitude']; ?></td>
                                <td><?php echo htmlspecialchars($point['capacity']); ?></td>
                                <td><?php echo htmlspecialchars($point['contact']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1 edit-evacuation-btn"
                                        data-id="<?php echo $point['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($point['name']); ?>"
                                        data-latitude="<?php echo $point['latitude']; ?>"
                                        data-longitude="<?php echo $point['longitude']; ?>"
                                        data-capacity="<?php echo htmlspecialchars($point['capacity']); ?>"
                                        data-facilities="<?php echo htmlspecialchars($point['facilities']); ?>"
                                        data-contact="<?php echo htmlspecialchars($point['contact']); ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="?delete_evacuation=<?php echo $point['id']; ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Yakin ingin menghapus titik ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Legend Management -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-legend me-2"></i>Manajemen Legenda</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addLegendModal">
                    <i class="fas fa-plus me-1"></i>Tambah Legenda
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Layer</th>
                                <th>Judul Legenda</th>
                                <th>Item Legenda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($legends as $legend): 
                                $items = json_decode($legend['items'], true);
                                $layerName = $layerTypes[$legend['layer_id']] ?? $legend['layer_id'];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($layerName) ?></td>
                                <td><?= htmlspecialchars($legend['title']) ?></td>
                                <td>
                                    <?php foreach ($items as $item): ?>
                                    <span class="legend-item-badge" style="background-color: <?= $item['color'] ?>">
                                        <?= htmlspecialchars($item['label']) ?>
                                    </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1 edit-legend-btn"
                                        data-id="<?= $legend['id'] ?>" data-layer="<?= $legend['layer_id'] ?>"
                                        data-title="<?= htmlspecialchars($legend['title']) ?>"
                                        data-items='<?= htmlspecialchars($legend['items']) ?>'>
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="?delete_legend=<?= $legend['id'] ?>" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Yakin ingin menghapus legenda ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Layer Modal -->
    <div class="modal fade" id="addLayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Layer Peta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Layer</label>
                            <input type="text" class="form-control" name="layer_name" required>
                        </div>
                        <!-- In the addLayerModal -->
                        <div class="mb-3">
                            <label class="form-label">Tipe Layer</label>
                            <select class="form-select" name="layer_type" id="layerTypeSelect" required>
                                <option value="raster">Raster</option>
                                <option value="vector">Vector</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">File Layer</label>
                            <input type="file" class="form-control" name="layer_file" id="layerFileInput" required>
                            <div class="form-text" id="fileFormatText">Format yang didukung: JPG, PNG, GIF, TIFF (Maks.
                                5MB)</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="add_layer" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Layer Modal -->
    <div class="modal fade" id="editLayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Layer Peta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" id="editLayerForm">
                    <input type="hidden" name="id" id="edit_layer_id">
                    <input type="hidden" name="layer_type" id="edit_layer_type">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Layer</label>
                            <input type="text" class="form-control" name="layer_name" id="edit_layer_name" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipe Layer</label>
                            <select class="form-select" id="edit_layer_type_display" disabled>
                                <option value="raster">Raster</option>
                                <option value="vector">Vector</option>
                            </select>
                            <div class="form-text">Tipe layer tidak dapat diubah setelah dibuat</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">File Layer (Biarkan kosong jika tidak ingin mengubah)</label>
                            <input type="file" class="form-control" name="layer_file" id="edit_layer_file">
                            <div id="file-format-text" class="form-text">Format yang didukung: JPG, PNG, GIF, TIFF
                                (Maks. 5MB)</div>
                            <div id="current-file-info" class="mt-2 text-muted"></div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_layer" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="addEvacuationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Titik Evakuasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lokasi</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Latitude</label>
                                <input type="number" step="any" class="form-control" name="latitude" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Longitude</label>
                                <input type="number" step="any" class="form-control" name="longitude" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kapasitas</label>
                            <input type="text" class="form-control" name="capacity" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <textarea class="form-control" name="facilities" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kontak</label>
                            <input type="text" class="form-control" name="contact" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="add_evacuation" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Evacuation Point Modal -->
    <div class="modal fade" id="editEvacuationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Titik Evakuasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="edit_evacuation_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lokasi</label>
                            <input type="text" class="form-control" name="name" id="edit_evacuation_name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Latitude</label>
                                <input type="number" step="any" class="form-control" name="latitude"
                                    id="edit_evacuation_latitude" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Longitude</label>
                                <input type="number" step="any" class="form-control" name="longitude"
                                    id="edit_evacuation_longitude" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kapasitas</label>
                            <input type="text" class="form-control" name="capacity" id="edit_evacuation_capacity"
                                required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <textarea class="form-control" name="facilities" id="edit_evacuation_facilities" rows="2"
                                required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kontak</label>
                            <input type="text" class="form-control" name="contact" id="edit_evacuation_contact"
                                required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_evacuation" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Add Legend Modal -->
    <div class="modal fade" id="addLegendModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Legenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Layer Terkait</label>
                            <select class="form-select" name="layer_id" required>
                                <option value="">Pilih Layer</option>
                                <?php foreach ($layers as $layer): ?>
                                <option value="<?= $layer['id'] ?>">
                                    <?= htmlspecialchars($layer['layer_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Judul Legenda</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Item Legenda</label>
                            <div id="legend-items-container">
                                <div class="legend-item mb-2 p-2 border rounded">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label class="form-label">Warna</label>
                                            <input type="color" class="form-control form-control-color"
                                                name="items[0][color]" value="#ff0000" required>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label">Label</label>
                                            <input type="text" class="form-control" name="items[0][label]" required>
                                        </div>
                                        <div class="col-md-1 d-flex align-items-end">
                                            <button type="button" class="btn btn-sm btn-danger remove-item" disabled>
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary mt-2" id="add-legend-item">
                                <i class="fas fa-plus"></i> Tambah Item
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="save_legend" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Legend Modal -->
    <div class="modal fade" id="editLegendModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Legenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="edit_legend_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Layer Terkait</label>
                            <input type="text" class="form-control" id="edit_legend_layer" readonly>
                            <input type="hidden" name="layer_id" id="edit_legend_layer_id">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Judul Legenda</label>
                            <input type="text" class="form-control" name="title" id="edit_legend_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Item Legenda</label>
                            <div id="edit-legend-items-container">
                                <!-- Items will be added by JavaScript -->
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary mt-2" id="add-edit-legend-item">
                                <i class="fas fa-plus"></i> Tambah Item
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="save_legend" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../admin/js/admin.js"></script>

</body>

</html>