<?php
// Gunakan path yang benar untuk require
$page_title = "Locations Management";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$database = new Database();
$db = $database->getConnection();
?>

<div class="col-md-9 col-lg-10 main-content">
    <!-- Header -->
    <div class="dashboard-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-geo-alt"></i> Locations Management</h2>
                <p class="text-muted mb-0">Manage monitoring locations</p>
            </div>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <div>
                <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#addLocationModal">
                    <i class="bi bi-plus-circle"></i> Add New Location
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
        <!-- Map and Locations -->
    <div class="row mt-4 mx-4">
        <div class="col-md-8">
            <div class="chart-container">
                <h5>Locations Map</h5>
                <div id="map" style="height: 400px; border-radius: 8px; overflow: hidden;">
                    <div style="height: 100%; display: flex; align-items: center; justify-content: center; background: #f5f5f5;">
                        <div class="text-center text-muted">
                            <i class="bi bi-map" style="font-size: 3rem;"></i>
                            <p class="mt-2">Interactive map would appear here</p>
                            <small>Coordinates from database: 
                                <?php
                                $query = "SELECT COUNT(*) as count FROM locations WHERE latitude IS NOT NULL";
                                $stmt = $db->prepare($query);
                                $stmt->execute();
                                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                echo $result['count'] . " locations have coordinates";
                                ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="chart-container h-100">
                <h5>Location Statistics</h5>
                <div class="mt-4">
                    <?php
                    $query = "SELECT l.*, 
                             (SELECT COUNT(*) FROM devices d WHERE d.location_id = l.location_id) as device_count,
                             (SELECT COUNT(*) FROM measurements m 
                              JOIN devices d ON m.device_id = d.device_id 
                              WHERE d.location_id = l.location_id 
                              AND DATE(m.timestamp) = CURDATE()) as today_readings
                             FROM locations l 
                             ORDER BY l.location_name";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    ?>
                    <canvas id="locationDevicesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Locations Table -->
    <div class="chart-container mt-4">
        <h5>All Locations</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Location Name</th>
                        <th>Coordinates</th>
                        <th>Devices</th>
                        <th>Today's Readings</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT l.*, u.username,
                             (SELECT COUNT(*) FROM devices d WHERE d.location_id = l.location_id) as device_count,
                             (SELECT COUNT(*) FROM measurements m 
                              JOIN devices d ON m.device_id = d.device_id 
                              WHERE d.location_id = l.location_id 
                              AND DATE(m.timestamp) = CURDATE()) as today_readings
                             FROM locations l 
                             LEFT JOIN users u ON l.created_by = u.user_id 
                             ORDER BY l.location_name";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    while ($location = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $coordinates = '';
                        if ($location['latitude'] && $location['longitude']) {
                            $coordinates = number_format($location['latitude'], 6) . ', ' . 
                                         number_format($location['longitude'], 6);
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($location['location_name']); ?></strong>
                        </td>
                        <td>
                            <?php if($coordinates): ?>
                            <span class="text-muted"><?php echo $coordinates; ?></span>
                            <?php else: ?>
                            <span class="text-danger">No coordinates</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?php echo $location['device_count']; ?> devices</span>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo $location['today_readings']; ?> readings</span>
                        </td>
                        <td><?php echo htmlspecialchars($location['username'] ?: 'N/A'); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" 
                                        onclick="viewLocation(<?php echo $location['location_id']; ?>)">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-outline-warning" 
                                        onclick="editLocation(<?php echo $location['location_id']; ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if($_SESSION['role'] == 'admin'): ?>
                                <button class="btn btn-outline-danger" 
                                        onclick="deleteLocation(<?php echo $location['location_id']; ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Location Modal -->
    <div class="modal fade" id="addLocationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Location</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="api/location-action.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="location_name" class="form-label">Location Name *</label>
                            <input type="text" class="form-control" id="location_name" name="location_name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="latitude" class="form-label">Latitude</label>
                                <input type="number" step="any" class="form-control" id="latitude" name="latitude" placeholder="e.g., -6.245678">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="longitude" class="form-label">Longitude</label>
                                <input type="number" step="any" class="form-control" id="longitude" name="longitude" placeholder="e.g., 106.789012">
                            </div>
                        </div>
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="getCurrentLocation()">
                                <i class="bi bi-geo-alt"></i> Use Current Location
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Location</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
</div>
    

<script>
// Chart for devices per location
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('locationDevicesChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Kebun Jagung A', 'Lahan Sayur B', 'Greenhouse C'],
            datasets: [{
                label: 'Number of Devices',
                data: [2, 1, 1], // Example data
                backgroundColor: ['#3498db', '#2ecc71', '#9b59b6'],
                borderColor: ['#2980b9', '#27ae60', '#8e44ad'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});

function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('latitude').value = position.coords.latitude.toFixed(6);
            document.getElementById('longitude').value = position.coords.longitude.toFixed(6);
            alert('Location coordinates filled!');
        }, function(error) {
            alert('Error getting location: ' + error.message);
        });
    } else {
        alert('Geolocation is not supported by this browser.');
    }
}

function viewLocation(locationId) {
    alert('View location ' + locationId);
    // Implement AJAX call to view location details
}

function editLocation(locationId) {
    fetch(`api/get-location-details.php?id=${locationId}`)
        .then(response => response.text())
        .then(html => {
            // Create modal for editing
            const modalContent = `
                <div class="modal fade" id="editLocationModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Location</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            ${html}
                        </div>
                    </div>
                </div>`;
            
            document.body.insertAdjacentHTML('beforeend', modalContent);
            const modal = new bootstrap.Modal(document.getElementById('editLocationModal'));
            modal.show();
            
            // Remove modal from DOM after hiding
            document.getElementById('editLocationModal').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        });
}

function deleteLocation(locationId) {
    if (confirm('Are you sure? This will also remove devices from this location.')) {
        fetch(`api/location-action.php?action=delete&id=${locationId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Location deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>