 // Edit Layer Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Handle edit layer button clicks
    document.querySelectorAll('.edit-layer-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const type = this.dataset.type;
            const currentFile = this.closest('tr').querySelector('td:nth-child(3)').textContent.trim();

            // Set form values
            document.getElementById('edit_layer_id').value = id;
            document.getElementById('edit_layer_name').value = name;
            document.getElementById('edit_layer_type').value = type;
            
            // Set the display of layer type (disabled dropdown)
            document.getElementById('edit_layer_type_display').value = type;
            
            // Show current file info
            document.getElementById('current-file-info').innerHTML = 
                `<i class="fas fa-info-circle"></i> File saat ini: ${currentFile}`;
            
            // Update file format text based on layer type
            const formatText = document.getElementById('file-format-text');
            if (type === 'vector') {
                formatText.textContent = 'Format yang didukung: GeoJSON, SHP (Maks. 5MB)';
                document.getElementById('edit_layer_file').accept = '.geojson,.json,.shp,.shx,.dbf,.prj';
            } else {
                formatText.textContent = 'Format yang didukung: JPG, PNG, GIF, TIFF (Maks. 5MB)';
                document.getElementById('edit_layer_file').accept = '.jpg,.jpeg,.png,.gif,.tif,.tiff';
            }
            
            // Show the modal
            const editModal = new bootstrap.Modal(document.getElementById('editLayerModal'));
            editModal.show();
        });
    });

    // Handle file input change to show selected file name
    document.getElementById('edit_layer_file').addEventListener('change', function() {
        if (this.files.length > 0) {
            document.getElementById('current-file-info').innerHTML = 
                `<i class="fas fa-file-upload"></i> File baru: ${this.files[0].name}`;
        } else {
            document.getElementById('current-file-info').innerHTML = 
                `<i class="fas fa-info-circle"></i> File saat ini: (tidak ada perubahan)`;
        }
    });
});
    // Edit Legend
    document.querySelectorAll('.edit-legend-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const layerId = this.dataset.layer;
            const title = this.dataset.title;
            const items = JSON.parse(this.dataset.items);

            document.getElementById('edit_legend_id').value = id;
            document.getElementById('edit_legend_layer').value =
                document.querySelector(`option[value="${layerId}"]`).text;
            document.getElementById('edit_legend_layer_id').value = layerId;
            document.getElementById('edit_legend_title').value = title;

            const container = document.getElementById('edit-legend-items-container');
            container.innerHTML = '';

            items.forEach((item, index) => {
                container.innerHTML += `
                    <div class="legend-item mb-2 p-2 border rounded">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">Warna</label>
                                <input type="color" class="form-control form-control-color" 
                                    name="items[${index}][color]" value="${item.color}" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Label</label>
                                <input type="text" class="form-control" 
                                    name="items[${index}][label]" value="${item.label}" required>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="button" class="btn btn-sm btn-danger remove-item">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });

            new bootstrap.Modal(document.getElementById('editLegendModal')).show();
        });
    });
    // Handle edit evacuation point button click
    document.querySelectorAll('.edit-evacuation-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const latitude = this.getAttribute('data-latitude');
            const longitude = this.getAttribute('data-longitude');
            const capacity = this.getAttribute('data-capacity');
            const facilities = this.getAttribute('data-facilities');
            const contact = this.getAttribute('data-contact');

            document.getElementById('edit_evacuation_id').value = id;
            document.getElementById('edit_evacuation_name').value = name;
            document.getElementById('edit_evacuation_latitude').value = latitude;
            document.getElementById('edit_evacuation_longitude').value = longitude;
            document.getElementById('edit_evacuation_capacity').value = capacity;
            document.getElementById('edit_evacuation_facilities').value = facilities;
            document.getElementById('edit_evacuation_contact').value = contact;

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('editEvacuationModal'));
            modal.show();
        });
    });

    // Add Legend Item
    document.getElementById('add-legend-item').addEventListener('click', function() {
        const container = document.getElementById('legend-items-container');
        const index = container.querySelectorAll('.legend-item').length;

        container.innerHTML += `
            <div class="legend-item mb-2 p-2 border rounded">
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Warna</label>
                        <input type="color" class="form-control form-control-color" 
                            name="items[${index}][color]" value="#ffffff" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Label</label>
                        <input type="text" class="form-control" 
                            name="items[${index}][label]" required>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-danger remove-item">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    // Add Edit Legend Item
    document.getElementById('add-edit-legend-item').addEventListener('click', function() {
        const container = document.getElementById('edit-legend-items-container');
        const index = container.querySelectorAll('.legend-item').length;

        container.innerHTML += `
            <div class="legend-item mb-2 p-2 border rounded">
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Warna</label>
                        <input type="color" class="form-control form-control-color" 
                            name="items[${index}][color]" value="#ffffff" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Label</label>
                        <input type="text" class="form-control" 
                            name="items[${index}][label]" required>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-danger remove-item">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    // Remove Legend Item
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item')) {
            const item = e.target.closest('.legend-item');
            if (item && item.parentNode.querySelectorAll('.legend-item').length > 1) {
                item.remove();
                // Re-index items
                const container = item.parentNode;
                container.querySelectorAll('.legend-item').forEach((item, index) => {
                    item.querySelector('input[type="color"]').name = `items[${index}][color]`;
                    item.querySelector('input[type="text"]').name = `items[${index}][label]`;
                });
            }
        }
    });

    // Form validation
    document.getElementById('editLayerForm').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('edit_layer_file');
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/tiff'];

            if (!validTypes.includes(file.type)) {
                e.preventDefault();
                alert('Format file tidak didukung. Harap upload file JPG, PNG, GIF, atau TIFF.');
                return false;
            }

            if (file.size > 5000000) {
                e.preventDefault();
                alert('Ukuran file terlalu besar. Maksimal 5MB.');
                return false;
            }
        }
        return true;
    });
    // Fungsi untuk edit legend
    document.querySelectorAll('.edit-legend-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const legendData = JSON.parse(this.dataset.legend);
            document.getElementById('edit_legend_id').value = legendData.id;
            document.getElementById('edit_legend_layer').value = legendData.layer_name;
            document.getElementById('edit_legend_layer_id').value = legendData.layer_id;
            document.getElementById('edit_legend_title').value = legendData.title;

            const container = document.getElementById('edit-legend-items-container');
            container.innerHTML = '';

            legendData.items.forEach((item, index) => {
                container.innerHTML += `
                <div class="legend-item mb-2 p-2 border rounded">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Warna</label>
                            <input type="color" class="form-control form-control-color" 
                                   name="items[${index}][color]" value="${item.color}" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Label</label>
                            <input type="text" class="form-control" 
                                   name="items[${index}][label]" value="${item.label}" required>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="button" class="btn btn-sm btn-danger remove-item">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            });

            new bootstrap.Modal(document.getElementById('editLegendModal')).show();
        });
    });
    document.getElementById('layerTypeSelect').addEventListener('change', function() {
    const fileInput = document.getElementById('layerFileInput');
    const formatText = document.getElementById('fileFormatText');
    
    if (this.value === 'vector') {
        fileInput.accept = '.geojson,.json,.shp,.shx,.dbf,.prj';
        formatText.textContent = 'Format yang didukung: GeoJSON, SHP (Maks. 5MB)';
    } else {
        fileInput.accept = '.jpg,.jpeg,.png,.gif,.tif,.tiff';
        formatText.textContent = 'Format yang didukung: JPG, PNG, GIF, TIFF (Maks. 5MB)';
    }
});