<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Interaktif dengan MapTiler</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.maptiler.com/maptiler-sdk-js/v2.0.3/maptiler-sdk.css" />
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../style.css">
</head>

<body>
    <?php 
        $title = "Sistem Informasi Geografis Banjir";
        include_once "../layers/header.php"; 
    ?>
    <div id="map"></div>
    <div class="overlay" id="info">
        <h2>curah hujan</h2>
        <div id="pd"><p>Hover over the map!</p></div>
    </div>
    <div id="legend" class="overlay">
        <h4>Curah Hujan</h4>
        <div>
            <span style="background-color: #ff7800"></span><label>< 500 m</label>
        </div>
        <div>
            <span style="background-color: #800026"></span><label>< 700 m</label>
        </div>
        <div>
            <span style="background-color: #800026"></span><label>< 700 m</label>
        </div>
    </div>
    <div id="sidebar">
        <h4>Layers</h4>
        <button class="btn btn-secondary btn-layer" onclick="window.location.href='../layers/curahhujan.php'">Layer Curah Hujan</button>
        <button class="btn btn-secondary btn-layer" onclick="window.location.href='../layers/Kemiringanlereng.php'">Layer Kemiringan Lereng</button>
        <button class="btn btn-secondary btn-layer" onclick="window.location.href='../layers/Ketinggianlahan.php'">Layer Ketinggian Lahan</button>
        <button class="btn btn-secondary btn-layer" onclick="window.location.href='../layers/Penggunaanlahan.php'">Layer Penggunaan Lahan</button>
        <button class="btn btn-secondary btn-layer" onclick="window.location.href='../layers/Jenistanah.php'"> Layer Jenis Tanah</button>
    </div>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://cdn.maptiler.com/maps/leaflet/2.0/leaflet-maptiler.js"></script>
    <script src="https://cdn.maptiler.com/maptiler-sdk-js/v2.0.3/maptiler-sdk.umd.js"></script>
    <script src="https://cdn.maptiler.com/leaflet-maptilersdk/v2.0.0/leaflet-maptilersdk.js"></script>
    <script>
        // Inisialisasi peta
        var map = L.map('map').setView([0.8836818, 108.879993], 11);
        //menggeser peta kekanan
        map.panBy([200,0]);

        // Tambahkan layer peta dasar dari MapTiler dengan peta topografi
        const mtLayer = L.maptilerLayer({
            apiKey: 'PkRci6rkKCrPbuoxHmej',
            style: 'topo' // gaya peta topografi dari MapTiler
        }).addTo(map);

        // Path ke file GeoJSON
        var geojsonPath = '../geojson/bataswilayah.geojson';

        // Fungsi untuk menentukan gaya berdasarkan ketinggian
        function getColor(d) {
            return d < 500 ? '#ff7800' :
                   d < 700 ? '#800026' :
                             '#FFEDA0';
        }

        function style(feature) {
            return {
                fillColor: getColor(feature.properties.elevation),
                weight: 2,
                opacity: 1,
                color: 'white', // Mengubah garis batas wilayah menjadi putih
                dashArray: '3',
                fillOpacity: 0.5 // Menurunkan kepekatan warna
            };
        }

        // Fungsi untuk memuat file GeoJSON
        fetch(geojsonPath)
            .then(response => response.json())
            .then(data => {
                // Tambahkan layer GeoJSON ke peta dengan gaya kustom
                L.geoJSON(data, {
                    style: style,
                    onEachFeature: onEachFeature
                }).addTo(map);
            })
            .catch(error => {
                console.error('Error:', error);
            });

        // Info overlay update function
        function updateInfo(props) {
            var info = document.getElementById('pd');
            info.innerHTML = props ? '<b>' + props.name + '</b><br />' + props.elevation + ' m'
                                   : 'Hover over the map!';
        }

        // Event listener for mouseover event to update info overlay
        function onEachFeature(feature, layer) {
            layer.on({
                mouseover: function(e) {
                    var layer = e.target;
                    layer.setStyle({
                        weight: 3,
                        color: '#666',
                        dashArray: '',
                        fillOpacity: 0.7
                    });
                    updateInfo(layer.feature.properties);
                },
                mouseout: function(e) {
                    var layer = e.target;
                    layer.setStyle({
                        weight: 2,
                        color: 'white',
                        dashArray: '3',
                        fillOpacity: 0.5 // Menurunkan kepekatan warna
                    });
                    updateInfo();
                }
            });
        }
        
    </script>
    <?php include_once "../footer.php"; ?>
</body>

</html>
