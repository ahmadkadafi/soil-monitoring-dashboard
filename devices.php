<?php
$page_title = "Devices Management";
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
                <h2><i class="bi bi-cpu"></i> Devices Management</h2>
                <p class="text-muted mb-0">Manage and monitor all sensor devices</p>
            </div>
            <div>
                <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                    <i class="bi bi-plus-circle"></i> Add New Device
                </button>
            </div>
        </div>
    </div>

    <!-- Device Cards -->
    <div class="row mt-4">
        <?php
        $query = "SELECT d.*, l.location_name 
                  FROM devices d 
                  LEFT JOIN locations l ON d.location_id = l.location_id 
                  ORDER BY d.status DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        while ($device = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $status_class = $device['status'] == 'active' ? 'status-active' : 'status-inactive';
            
            // Get latest measurement for this device
            $query2 = "SELECT moisture, temperature, ph, conductivity, timestamp, battery_voltage 
                      FROM measurements 
                      WHERE device_id = :device_id 
                      ORDER BY timestamp DESC LIMIT 1";
            $stmt2 = $db->prepare($query2);
            $stmt2->bindParam(':device_id', $device['device_id']);
            $stmt2->execute();
            $latest = $stmt2->fetch(PDO::FETCH_ASSOC);
        ?>
        
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card card-dashboard h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><?php echo htmlspecialchars($device['device_name']); ?></h6>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <?php echo ucfirst($device['status']); ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Device ID:</small>
                        <p class="mb-1"><?php echo htmlspecialchars($device['device_serial']); ?></p>
                        
                        <small class="text-muted">Location:</small>
                        <p class="mb-1"><?php echo $device['location_name'] ? htmlspecialchars($device['location_name']) : 'Not assigned'; ?></p>
                        
                        <?php if($latest): ?>
                        <small class="text-muted">Last Update:</small>
                        <p class="mb-1"><?php echo date('H:i', strtotime($latest['timestamp'])); ?></p>
                        
                        <small class="text-muted">Battery:</small>
                        <div class="progress mb-2" style="height: 10px;">
                            <?php 
                            $battery_percent = ($latest['battery_voltage'] / 4.2) * 100;
                            $battery_color = $battery_percent > 50 ? 'bg-success' : ($battery_percent > 20 ? 'bg-warning' : 'bg-danger');
                            ?>
                            <div class="progress-bar <?php echo $battery_color; ?>" 
                                 style="width: <?php echo min(100, $battery_percent); ?>%">
                            </div>
                        </div>
                        <small><?php echo $latest['battery_voltage']; ?>V (<?php echo round($battery_percent); ?>%)</small>
                        <?php endif; ?>
                    </div>
                    
                    <?php if($latest): ?>
                    <div class="row text-center">
                        <div class="col-3">
                            <small class="text-muted d-block">Moisture</small>
                            <strong class="moisture-value"><?php echo $latest['moisture']; ?>%</strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Temp</small>
                            <strong class="temperature-value"><?php echo $latest['temperature']; ?>°C</strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">pH</small>
                            <strong class="ph-value"><?php echo $latest['ph']; ?></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">EC</small>
                            <strong class="conductivity-value"><?php echo $latest['conductivity']; ?></strong>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-3">
                        <span class="text-muted">No data available</span>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <div class="d-flex justify-content-between">
                        <button class="btn btn-sm btn-outline-primary" 
                                onclick="viewDeviceDetails(<?php echo $device['device_id']; ?>)">
                            <i class="bi bi-eye"></i> View
                        </button>
                        <button class="btn btn-sm btn-outline-warning" 
                                onclick="editDevice(<?php echo $device['device_id']; ?>)">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                        <button class="btn btn-sm btn-outline-danger" 
                                onclick="deleteDevice(<?php echo $device['device_id']; ?>)">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <!-- Device Details Modal -->
    <div class="modal fade" id="deviceDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Device Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="deviceDetailsContent">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Add Device Modal -->
    <div class="modal fade" id="addDeviceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="api/device-action.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="device_serial" class="form-label">Device Serial Number *</label>
                            <input type="text" class="form-control" id="device_serial" name="device_serial" required>
                        </div>
                        <div class="mb-3">
                            <label for="device_name" class="form-label">Device Name *</label>
                            <input type="text" class="form-control" id="device_name" name="device_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="location_id" class="form-label">Location</label>
                            <select class="form-select" id="location_id" name="location_id">
                                <option value="">Select Location</option>
                                <?php
                                $query = "SELECT * FROM locations ORDER BY location_name";
                                $stmt = $db->prepare($query);
                                $stmt->execute();
                                while ($loc = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='{$loc['location_id']}'>{$loc['location_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Device</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function viewDeviceDetails(deviceId) {
    fetch(`api/get-device-details.php?id=${deviceId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('deviceDetailsContent').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('deviceDetailsModal'));
            modal.show();
        })
        .catch(error => console.error('Error:', error));
}

function editDevice(deviceId) {
    // Load edit form via AJAX
    fetch(`api/get-device-details.php?id=${deviceId}&edit=true`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('deviceDetailsContent').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('deviceDetailsModal'));
            modal.show();
        });
}

function deleteDevice(deviceId) {
    if (confirm('Are you sure you want to delete this device?')) {
        fetch(`api/device-action.php?action=delete&id=${deviceId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Device deleted successfully!');
                    location.reload();
                } else {
                    alert('Error deleting device: ' + data.message);
                }
            });
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>