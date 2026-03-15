const map = L.map('map', {
    maxBounds: [
        [0.744860, 108.873853], // SW (Lat, Lng)
        [1.018082, 109.176334]  // NE (Lat, Lng)
    ],
    maxBoundsViscosity: 1.0,
    center: [(0.744860 + 1.018082) / 2, (108.873853 + 109.176334) / 2],
    zoom: 12
});

// Sistem layer management yang diperbaiki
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
                    this.setActiveLayer(layer.id); // Set layer aktif dan update legend
                }
            } else if (layer.layer_type === 'vector') {
                fetch(layer.file_path)
                    .then(response => response.json())
                    .then(data => {
                        this.layers[layer.id] = L.geoJSON(data, {
                            style: {
                                color: "#ff7800",
                                weight: 1,
                                opacity: 0.8,
                                fillOpacity: 0.7
                            },
                            onEachFeature: function(feature, layer) {
                                if (feature.properties && feature.properties.name) {
                                    layer.bindPopup("<b>" + feature.properties.name + "</b>");
                                }
                            }
                        });

                        if (layer.is_default) {
                            map.addLayer(this.layers[layer.id]);
                            this.setActiveLayer(layer.id); // Set layer aktif dan update legend
                        }
                    })
                    .catch(error => console.error('Error loading layer:', error));
            }
        });

        // Evacuation points
        this.evacuationLayer = L.layerGroup();
        mapData.points.forEach(point => {
            const marker = L.marker([point.latitude, point.longitude], {
                icon: L.divIcon({
                    className: 'evacuation-icon',
                    html: '<i class="fas fa-home"></i>',
                    iconSize: [30, 30]
                })
            }).bindPopup(`
                <div class="evacuation-popup">
                    <h5>${point.name}</h5>
                    <p><i class="fas fa-users"></i> Kapasitas: ${point.capacity}</p>
                    <p><i class="fas fa-phone"></i> Kontak: ${point.contact}</p>
                </div>
            `);
            
            this.evacuationLayer.addLayer(marker);
        });
        this.evacuationLayer.addTo(map);
    },

    setActiveLayer: function(layerId) {
        // Nonaktifkan layer sebelumnya
        if (this.activeLayer && this.layers[this.activeLayer]) {
            map.removeLayer(this.layers[this.activeLayer]);
        }

        // Aktifkan layer baru
        if (this.layers[layerId]) {
            map.addLayer(this.layers[layerId]);
            this.activeLayer = layerId;
            this.updateLegend(layerId); // Update legenda
        }
    },

    updateLegend: function(layerId) {
        const legendContent = document.getElementById('legend-content');
        legendContent.innerHTML = '';

        if (mapData.legends && mapData.legends[layerId]) {
            const legend = mapData.legends[layerId];
            
            // Tambahkan judul legenda
            const title = document.createElement('h6');
            title.className = 'legend-title';
            title.textContent = legend.title;
            legendContent.appendChild(title);

            // Tambahkan item legenda
            legend.items.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.className = 'legend-item';
                itemDiv.innerHTML = `
                    <span class="legend-color" style="background-color:${item.color}"></span>
                    <span class="legend-label">${item.label}</span>
                `;
                legendContent.appendChild(itemDiv);
            });
        } else {
            legendContent.innerHTML = '<p>Legenda tidak tersedia</p>';
        }
    },

    setLayerOpacity: function(layerId, opacity) {
        if (layerId === 'evacuation') {
            this.evacuationLayer.eachLayer(layer => {
                if (layer.setOpacity) {
                    layer.setOpacity(opacity);
                }
            });
        } else if (this.layers[layerId]) {
            if (this.layers[layerId].setOpacity) {
                this.layers[layerId].setOpacity(opacity);
            } else if (this.layers[layerId].eachLayer) {
                this.layers[layerId].eachLayer(layer => {
                    if (layer.setStyle) {
                        layer.setStyle({
                            opacity: opacity,
                            fillOpacity: opacity * 0.9
                        });
                    }
                });
            }
        }
    }
};

// Fungsi untuk toggle modal
const toggleModal = (modalId) => {
    const modal = document.getElementById(modalId);
    modal.style.display = modal.style.display === 'block' ? 'none' : 'block';
};

// Inisialisasi saat DOM siap
document.addEventListener('DOMContentLoaded', function() {
    layerManager.init();

    // Event listeners untuk layer controls
    document.querySelectorAll('.opacity-slider').forEach(slider => {
        slider.addEventListener('input', function() {
            const layerId = this.dataset.layerId;
            layerManager.setLayerOpacity(layerId, this.value);
        });
    });

    document.querySelectorAll('.layer-toggle').forEach(toggle => {
        toggle.addEventListener('change', function() {
            const layerId = this.dataset.layerId;
            if (this.id === 'evacuationLayer') {
                if (this.checked) {
                    map.addLayer(layerManager.evacuationLayer);
                } else {
                    map.removeLayer(layerManager.evacuationLayer);
                }
            } else if (layerId) {
                if (this.checked) {
                    layerManager.setActiveLayer(layerId);
                } else {
                    map.removeLayer(layerManager.layers[layerId]);
                }
            }
        });
    });

    // Mouse move coordinate display
    map.on('mousemove', function(e) {
        document.getElementById('pd').innerHTML = `
            <p><i class="fas fa-city"></i> <strong>Kota Singkawang</strong></p>
            <p><i class="fas fa-map-marked-alt"></i> ${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}</p>
            <p><i class="fas fa-info-circle"></i> Kalimantan Barat, Indonesia</p>
        `;
    });
    

    // Event listeners untuk tombol modal
    document.getElementById('warningIcon').addEventListener('click', () => {
        toggleModal('warningModal');
        // Load BMKG warning data
        setTimeout(() => {
            document.getElementById('warningContent').innerHTML = `
                <div class="alert alert-warning">
                    <strong>Status:</strong> Siaga Banjir Rendah
                </div>
                <p><strong>Update Terakhir:</strong> ${new Date().toLocaleString()}</p>
                <p><strong>Rekomendasi:</strong> Waspada terhadap genangan air di daerah rawan banjir</p>
            `;
        }, 500);
    });

    document.getElementById('statsIcon').addEventListener('click', () => toggleModal('statsModal'));
    document.getElementById('infoIcon').addEventListener('click', () => {
        const infoPanel = document.getElementById('info');
        infoPanel.style.display = infoPanel.style.display === 'none' ? 'block' : 'none';
    });

    // Close buttons
    document.getElementById('closeWarning').addEventListener('click', () => toggleModal('warningModal'));
    document.getElementById('closeStats').addEventListener('click', () => toggleModal('statsModal'));

    // Admin button
    document.getElementById('adminButton').addEventListener('click', function() {
        window.location.href = 'admin/admin.php';
    });
});