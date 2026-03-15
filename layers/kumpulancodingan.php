<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Interaktif dengan MapTiler</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.maptiler.com/maptiler-sdk-js/v2.0.3/maptiler-sdk.css" />
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        #map {
            height: 600px;
            position: relative;
        }

        .overlay {
            position: absolute;
            background: white;
            padding: 10px;
            border-radius: 3px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            color: black;
        }

        #info {
            top: 20px;
            left: 20px;
            width: 250px;
            font-family: Arial, sans-serif;
            overflow: auto;
            margin-top: 120px;
        }

        #legend {
            bottom: 30px;
            left: 10px;
            padding: 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        #legend h4 {
            margin: 0 0 10px;
        }

        #legend div {
            display: flex;
            align-items: center;
        }

        #legend span {
            width: 18px;
            height: 18px;
            margin-right: 8px;
        }

        #legend .labels {
            display: flex;
            justify-content: space-between;
        }

        #legend label {
            font-size: 12px;
        }

        #sidebar {
            position: absolute;
            top: 60px; /* Menghindari overlap dengan navbar */
            right: 0;
            width: 250px;
            height: calc(100% - 60px); /* Menghindari overlap dengan navbar */
            background-color: #d3d3d3; /* Abu-abu */
            padding: 15px;
            box-shadow: -2px 0 5px rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow-y: auto;
        }

        #sidebar h4 {
            color: black; /* Mengubah warna teks menjadi hitam */
            margin-bottom: 15px;
        }

        #sidebar .form-check {
            margin-bottom: 10px;
        }

        #sidebar .form-check label {
            margin-left: 5px;
            color: black; /* Mengubah warna teks menjadi hitam */
        }
    </style>
</head>

<body>
    <?php 
        $title = "Sistem Informasi Geografis Banjir";
        include_once "../layers/header.php"; 
    ?>
    <div id="map"></div>
    <div class="overlay" id="info">
        <h2>Ketinggian Topografi</h2>
        <div id="pd"><p>Hover over the map!</p></div>
    </div>
    <div id="legend" class="overlay">
        <h4>Ketinggian</h4>
        <div>
            <span style="background-color: #ff7800"></span><label>< 500 m</label>
        </div>
        <div>
            <span style="background-color: #800026"></span><label>< 700 m</label>
        </div>
    </div>
    <div id="sidebar">
        <h4>Layers</h4>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="layerCurahHujan">
            <label class="form-check-label" for="layerCurahHujan">Layer Curah Hujan</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="layerTopografi">
            <label class="form-check-label" for="layerTopografi">Layer Topografi</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="layerPenggunaanLahan">
            <label class="form-check-label" for="layerPenggunaanLahan">Layer Penggunaan Lahan</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="layerDrainase">
            <label class="form-check-label" for="layerDrainase">Layer Drainase</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="layerTitikEvakuasi">
            <label class="form-check-label" for="layerTitikEvakuasi">Layer Titik Evakuasi</label>
        </div>
    </div>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://cdn.maptiler.com/maps/leaflet/2.0/leaflet-maptiler.js"></script>
    <script src="https://cdn.maptiler.com/maptiler-sdk-js/v2.0.3/maptiler-sdk.umd.js"></script>
    <script src="https://cdn.maptiler.com/leaflet-maptilersdk/v2.0.0/leaflet-maptilersdk.js"></script>
    <script>
        // Inisialisasi peta
        var map = L.map('map').setView([0.8836818, 108.879993], 13);

        // Tambahkan layer peta dasar dari MapTiler dengan peta topografi
        const mtLayer = L.maptilerLayer({
            apiKey: 'PkRci6rkKCrPbuoxHmej',
            style: 'topo' // gaya peta topografi dari MapTiler
        }).addTo(map);

        // Path ke file GeoJSON untuk setiap layer
        var geojsonCurahHujanPath = '../geojson/curahhujan.geojson';
        var geojsonTopografiPath = '../geojson/topografi.geojson';
        var geojsonPenggunaanLahanPath = '../geojson/penggunaanlahan.geojson';
        var geojsonDrainasePath = '../geojson/drainase.geojson';
        var geojsonTitikEvakuasiPath = '../geojson/titikevakuasi.geojson';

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

        // Fungsi untuk memuat file GeoJSON dan mengembalikan layer
        function loadGeoJSONLayer(path, style) {
            return fetch(path)
                .then(response => response.json())
                .then(data => {
                    return L.geoJSON(data, {
                        style: style
                    });
                });
        }

        // Inisialisasi layer GeoJSON
        var curahHujanLayer, topografiLayer, penggunaanLahanLayer, drainaseLayer, titikevakuasiLayer;

        loadGeoJSONLayer(geojsonCurahHujanPath, style).then(layer => { curahHujanLayer = layer; });
        loadGeoJSONLayer(geojsonTopografiPath, style).then(layer => { topografiLayer = layer; });
        loadGeoJSONLayer(geojsonPenggunaanLahanPath, style).then(layer => { penggunaanLahanLayer = layer; });
        loadGeoJSONLayer(geojsonDrainasePath, style).then(layer => { drainaseLayer = layer; });
        loadGeoJSONLayer(geojsonTitikEvakuasiPath, style).then(layer => { titikevakuasiLayer = layer; });

        // Mengontrol visibilitas layer berdasarkan checkbox
        document.getElementById('layerCurahHujan').addEventListener('change', function() {
            if (this.checked) {
                map.addLayer(curahHujanLayer);
            } else {
                map.removeLayer(curahHujanLayer);
            }
        });

        document.getElementById('layerTopografi').addEventListener('change', function() {
            if (this.checked) {
                window.location.href = "../layers/topografi.php";
            }
        });

        document.getElementById('layerPenggunaanLahan').addEventListener('change', function() {
            if (this.checked) {
                map.addLayer(penggunaanLahanLayer);
            } else {
                map.removeLayer(penggunaanLahanLayer);
            }
        });

        document.getElementById('layerDrainase').addEventListener('change', function() {
            if (this.checked) {
                map.addLayer(drainaseLayer);
            } else {
                map.removeLayer(drainaseLayer);
            }
        });

        document.getElementById('layerTitikEvakuasi').addEventListener('change', function() {
            if (this.checked) {
                map.addLayer(titikevakuasiLayer);
            } else {
                map.removeLayer(titikevakuasiLayer);
            }
        });

        // Fungsi untuk menyoroti fitur pada hover
        function highlightFeature(e) {
            var layer = e.target;

            layer.setStyle({
                weight: 5,
                color: '#666',
                dashArray: '',
                fillOpacity: 0.7
            });

            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
                layer.bringToFront();
            }

            info.update(layer.feature.properties);
        }

        // Fungsi untuk menghapus sorotan fitur
        function resetHighlight(e) {
            geojsonLayer.resetStyle(e.target);
            info.update();
        }

        // Fungsi untuk memperbesar fitur pada klik
        function zoomToFeature(e) {
            map.fitBounds(e.target.getBounds());
        }

        // Fungsi untuk setiap fitur
        function onEachFeature(feature, layer) {
            layer.on({
                mouseover: highlightFeature,
                mouseout: resetHighlight,
                click: zoomToFeature
            });
        }

        var info = L.control();

        info.onAdd = function(map) {
            this._div = L.DomUtil.create('div', 'info');
            this.update();
            return this._div;
        };

        info.update = function(props) {
            this._div.innerHTML = '<h4>Ketinggian Topografi</h4>' + (props ?
                '<b>' + props.name + '</b><br />' + props.elevation + ' meters' :
                'Hover over the map!');
        };

        info.addTo(map);

        var legend = L.control({
            position: 'bottomright'
        });

        legend.onAdd = function(map) {
            var div = L.DomUtil.create('div', 'info legend'),
                grades = [0, 500, 700],
                labels = [];

            for (var i = 0; i < grades.length; i++) {
                div.innerHTML +=
                    '<i style="background:' + getColor(grades[i] + 1) + '"></i> ' +
                    grades[i] + (grades[i + 1] ? '&ndash;' + grades[i + 1] + '<br>' : '+');
            }

            return div;
        };

        legend.addTo(map);
    </script>
    <?php include_once "../layers/layer-bawah.php"; ?>
</body>

</html>
