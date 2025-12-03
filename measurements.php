<?php
$page_title = "Measurements Data";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$database = new Database();
$db = $database->getConnection();

// Filters
$device_id = isset($_GET['device_id']) ? $_GET['device_id'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-7 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$data_quality = isset($_GET['data_quality']) ? $_GET['data_quality'] : '';
?>

<div class="col-md-9 col-lg-10 main-content">
    <!-- Header -->
    <div class="dashboard-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-graph-up"></i> Measurements Data</h2>
                <p class="text-muted mb-0">View and analyze sensor measurements</p>
            </div>
            <div>
                <button class="btn btn-outline-primary" onclick="exportData()">
                    <i class="bi bi-download"></i> Export Data
                </button>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="chart-container mt-4">
        <h5>Filters</h5>
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Device</label>
                <select class="form-select" name="device_id">
                    <option value="">All Devices</option>
                    <?php
                    $query = "SELECT * FROM devices ORDER BY device_name";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    while ($device = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $selected = $device_id == $device['device_id'] ? 'selected' : '';
                        echo "<option value='{$device['device_id']}' $selected>{$device['device_name']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Data Quality</label>
                <select class="form-select" name="data_quality">
                    <option value="">All</option>
                    <option value="good" <?php echo $data_quality == 'good' ? 'selected' : ''; ?>>Good</option>
                    <option value="fair" <?php echo $data_quality == 'fair' ? 'selected' : ''; ?>>Fair</option>
                    <option value="poor" <?php echo $data_quality == 'poor' ? 'selected' : ''; ?>>Poor</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="btn-group w-100">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Apply Filters
                    </button>
                    <a href="measurements.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="row mt-4">
        <?php
        // Build query conditions
        $conditions = [];
        $params = [];
        
        if ($device_id) {
            $conditions[] = "m.device_id = :device_id";
            $params[':device_id'] = $device_id;
        }
        
        if ($date_from) {
            $conditions[] = "DATE(m.timestamp) >= :date_from";
            $params[':date_from'] = $date_from;
        }
        
        if ($date_to) {
            $conditions[] = "DATE(m.timestamp) <= :date_to";
            $params[':date_to'] = $date_to;
        }
        
        if ($data_quality) {
            $conditions[] = "m.data_quality = :data_quality";
            $params[':data_quality'] = $data_quality;
        }
        
        $where_clause = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";
        
        // Get summary statistics
        $query = "SELECT 
                    COUNT(*) as total_readings,
                    AVG(moisture) as avg_moisture,
                    AVG(temperature) as avg_temperature,
                    AVG(ph) as avg_ph,
                    AVG(conductivity) as avg_conductivity
                  FROM measurements m $where_clause";
        
        $stmt = $db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        ?>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Total Readings</h6>
                    <h2 class="stat-number text-primary"><?php echo number_format($summary['total_readings']); ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Avg. Moisture</h6>
                    <h2 class="stat-number moisture-value"><?php echo number_format($summary['avg_moisture'], 1); ?>%</h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Avg. Temperature</h6>
                    <h2 class="stat-number temperature-value"><?php echo number_format($summary['avg_temperature'], 1); ?>°C</h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Avg. pH</h6>
                    <h2 class="stat-number ph-value"><?php echo number_format($summary['avg_ph'], 2); ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Time Series Chart -->
    <div class="chart-container mt-4">
        <h5>Time Series Analysis</h5>
        <div>
            <canvas id="timeSeriesChart" height="100"></canvas>
        </div>
    </div>

    <!-- Data Table -->
    <div class="chart-container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Raw Data</h5>
            <div>
                <span class="text-muted me-3">
                    Showing <?php echo isset($_GET['page']) ? 'page ' . $_GET['page'] : 'latest'; ?> data
                </span>
            </div>
        </div>
        
        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
            <table class="table table-hover table-sm">
                <thead style="position: sticky; top: 0; background: white; z-index: 1;">
                    <tr>
                        <th>Timestamp</th>
                        <th>Device</th>
                        <th>Moisture (%)</th>
                        <th>Temp (°C)</th>
                        <th>pH</th>
                        <th>EC (µS/cm)</th>
                        <th>Salinity</th>
                        <th>TDS</th>
                        <th>Signal</th>
                        <th>Battery</th>
                        <th>Quality</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Pagination
                    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                    $limit = 50;
                    $offset = ($page - 1) * $limit;
                    
                    // Count total
                    $count_query = "SELECT COUNT(*) as total FROM measurements m $where_clause";
                    $count_stmt = $db->prepare($count_query);
                    foreach ($params as $key => $value) {
                        $count_stmt->bindValue($key, $value);
                    }
                    $count_stmt->execute();
                    $total_rows = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    $total_pages = ceil($total_rows / $limit);
                    
                    // Get data
                    $query = "SELECT m.*, d.device_name 
                             FROM measurements m 
                             JOIN devices d ON m.device_id = d.device_id 
                             $where_clause 
                             ORDER BY m.timestamp DESC 
                             LIMIT :limit OFFSET :offset";
                    
                    $params[':limit'] = $limit;
                    $params[':offset'] = $offset;
                    
                    $stmt = $db->prepare($query);
                    foreach ($params as $key => $value) {
                        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
                    }
                    $stmt->execute();
                    
                    if ($stmt->rowCount() > 0) {
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $signal_strength = $row['signal_strength'];
                            $signal_class = $signal_strength >= -70 ? 'text-success' : 
                                          ($signal_strength >= -85 ? 'text-warning' : 'text-danger');
                            
                            $battery_voltage = $row['battery_voltage'];
                            $battery_class = $battery_voltage >= 3.8 ? 'text-success' : 
                                           ($battery_voltage >= 3.5 ? 'text-warning' : 'text-danger');
                    ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($row['timestamp'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['device_name']); ?></strong></td>
                        <td class="moisture-value"><?php echo $row['moisture']; ?></td>
                        <td class="temperature-value"><?php echo $row['temperature']; ?></td>
                        <td class="ph-value"><?php echo $row['ph']; ?></td>
                        <td class="conductivity-value"><?php echo $row['conductivity']; ?></td>
                        <td><?php echo $row['salinity']; ?></td>
                        <td><?php echo $row['tds']; ?></td>
                        <td class="<?php echo $signal_class; ?>"><?php echo $signal_strength; ?> dBm</td>
                        <td class="<?php echo $battery_class; ?>"><?php echo $battery_voltage; ?>V</td>
                        <td class="data-quality-<?php echo $row['data_quality']; ?>">
                            <?php echo ucfirst($row['data_quality']); ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-info" 
                                    onclick="viewMeasurementDetails(<?php echo $row['measurement_id']; ?>)">
                                <i class="bi bi-info-circle"></i>
                            </button>
                            <?php if($_SESSION['role'] == 'admin'): ?>
                            <button class="btn btn-sm btn-outline-danger" 
                                    onclick="deleteMeasurement(<?php echo $row['measurement_id']; ?>)">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo '<tr><td colspan="12" class="text-center py-4 text-muted">No data found</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                </li>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<script>
// Time Series Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('timeSeriesChart').getContext('