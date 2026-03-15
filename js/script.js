const map = L.map('map', {
    maxBounds: [
        [0.744860, 108.873853], // SW (Lat, Lng)
        [1.018082, 109.176334]  // NE (Lat, Lng)
    ],
    maxBoundsViscosity: 1.0,
    center: [(0.744860 + 1.018082) / 2, (108.873853 + 109.176334) / 2], // Pusat peta
    zoom: 12
});
// Sistem layer management
const layerManager = {
    layers: {},
    activeLayer: null,
    evacuationLayer: null,

    init: function() {
        // Base map
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Add all layers from database
        mapData.layers.forEach(layer => {
            if (layer.layer_type === 'raster') {
                this.layers[layer.id] = L.imageOverlay(
                    layer.file_path,
                    [
                        [mapData.bounds.southwest.lat, mapData.bounds.southwest.lng],
                        [mapData.bounds.northeast.lat, mapData.bounds.northeast.lng]
                    ], {
                        opacity: 0.8
                    }
                );
                
                // Add to map if default
                if (layer.is_default) {
                    map.addLayer(this.layers[layer.id]);
                }
            } else if (layer.layer_type === 'vector') {
                fetch(layer.file_path)
                    .then(response => response.json())
                    .then(data => {
                        this.layers[layer.id] = L.geoJSON(data, {
                            style: function(feature) {
                                return {
                                    color: "#ff7800",
                                    weight: 1,
                                    opacity: 0.8,
                                    fillOpacity: 0.7
                                };
                            },
                            onEachFeature: function(feature, layer) {
                                if (feature.properties && feature.properties.name) {
                                    layer.bindPopup("<b>" + feature.properties.name + "</b>");
                                }
                            }
                        });

                        if (layer.is_default) {
                            map.addLayer(this.layers[layer.id]);
                        }
                    });
            }
        });

        // Evacuation points
        this.evacuationLayer = L.layerGroup();
        mapData.points.forEach(point => {
            L.marker([point.latitude, point.longitude], {
                icon: L.divIcon({
                    className: 'evacuation-icon',
                    html: '<i class="fas fa-home"></i>',
                    iconSize: [30, 30]
                })
            }).addTo(this.evacuationLayer)
            .bindPopup(`...`); // popup content
        });
        this.evacuationLayer.addTo(map);
    },

    setLayerOpacity: function(layerId, opacity) {
        if (layerId === 'evacuation') {
            // Handle evacuation layer opacity
            this.evacuationLayer.eachLayer(layer => {
                if (layer.setOpacity) {
                    layer.setOpacity(opacity);
                }
            });
        } else if (this.layers[layerId]) {
            // Handle other layers
            if (this.layers[layerId].setOpacity) {
                this.layers[layerId].setOpacity(opacity);
            } else if (this.layers[layerId].eachLayer) {
                // For vector layers
                this.layers[layerId].eachLayer(layer => {
                    if (layer.setStyle) {
                        layer.setStyle({
                            opacity: opacity,
                            fillOpacity: opacity * 0.9 // Slightly less for fill
                        });
                    }
                });
            }
        }
    }
};

// Event listener untuk opacity slider
document.querySelectorAll('.opacity-slider').forEach(slider => {
    slider.addEventListener('input', function() {
        const layerId = this.dataset.layerId;
        layerManager.setLayerOpacity(layerId, this.value);
    });
});

    // Menampilkan koordinat saat mouse bergerak di peta
    map.on('mousemove', function (e) {
        document.getElementById('pd').innerHTML = `
        <p><i class="fas fa-city"></i> <strong>Kota Singkawang</strong></p>
        <p><i class="fas fa-map-marked-alt"></i> ${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}</p>
        <p><i class="fas fa-info-circle"></i> Kalimantan Barat, Indonesia</p>
    `;
    });


    // Event listener untuk modal
    document.getElementById('warningIcon').addEventListener('click', function () {
        const modal = document.getElementById('warningModal');
        if (modal.style.display === 'block') {
            modal.style.display = 'none';
        } else {
            modal.style.display = 'block';
            // Simulasi data BMKG
            setTimeout(() => {
                document.getElementById('warningContent').innerHTML = `
                <div class="alert alert-warning">
                    <strong>Status:</strong> Siaga Banjir Rendah
                </div>
                <p><strong>Update Terakhir:</strong> ${new Date().toLocaleString()}</p>
                <p><strong>Rekomendasi:</strong> Waspada terhadap genangan air di daerah rawan banjir</p>
            `;
            }, 500);
        }
    });

    document.getElementById('closeWarning').addEventListener('click', function () {
        document.getElementById('warningModal').style.display = 'none';
    });

    document.getElementById('infoIcon').addEventListener('click', function () {
        const infoPanel = document.getElementById('info');
        if (infoPanel.style.display === 'none') {
            infoPanel.style.display = 'block';
        } else {
            infoPanel.style.display = 'none';
        }
    });

    document.getElementById('statsIcon').addEventListener('click', function () {
        const statsModal = document.getElementById('statsModal');
        if (statsModal.style.display === 'block') {
            statsModal.style.display = 'none';
        } else {
            statsModal.style.display = 'block';
        }
    });

    document.getElementById('closeStats').addEventListener('click', function () {
        document.getElementById('statsModal').style.display = 'none';
    });
