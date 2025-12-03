<?php
$page_title = "Reports & Analytics";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$database = new Database();
$db = $database->getConnection();

// Default parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'daily';
$device_id = isset($_GET['device_id']) ? $_GET['device_id'] : 'all';
$location_id = isset($_GET['location_id']) ? $_GET['location_id'] : 'all';

// Generate report based on parameters
$report_data = generateReport($db, $start_date, $end_date, $report_type, $device_id, $location_id);

// Get devices and locations for filters
$devices = $db->query("SELECT device_id, device_name FROM devices ORDER BY device_name")->fetchAll(PDO::FETCH_ASSOC);
$locations = $db->query("SELECT location_id, location_name FROM locations ORDER BY location_name")->fetchAll(PDO::FETCH_ASSOC);

function generateReport($db, $start_date, $end_date, $type, $device_id, $location_id) {
    $data = [];
    
    // Build WHERE conditions
    $conditions = ["DATE(m.timestamp) BETWEEN :start_date AND :end_date"];
    $params = [':start_date' => $start_date, ':end_date' => $end_date];
    
    if ($device_id != 'all') {
        $conditions[] = "m.device_id = :device_id";
        $params[':device_id'] = $device_id;
    }
    
    if ($location_id != 'all') {
        $conditions[] = "d.location_id = :location_id";
        $params[':location_id'] = $location_id;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $conditions);
    $join_clause = $location_id != 'all' ? 
        "JOIN devices d ON m.device_id = d.device_id" : 
        "LEFT JOIN devices d ON m.device_id = d.device_id";
    
    switch ($type) {
        case 'daily':
            $query = "SELECT 
                        DATE(m.timestamp) as date,
                        COUNT(*) as total_readings,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.ph) as avg_ph,
                        AVG(m.conductivity) as avg_conductivity,
                        AVG(m.salinity) as avg_salinity,
                        AVG(m.tds) as avg_tds,
                        100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score,
                        GROUP_CONCAT(DISTINCT d.device_name) as devices
                      FROM measurements m
                      $join_clause
                      $where_clause
                      GROUP BY DATE(m.timestamp)
                      ORDER BY date DESC";
            break;
            
        case 'weekly':
            $query = "SELECT 
                        YEARWEEK(m.timestamp) as week,
                        MIN(DATE(m.timestamp)) as week_start,
                        MAX(DATE(m.timestamp)) as week_end,
                        COUNT(*) as total_readings,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.ph) as avg_ph,
                        AVG(m.conductivity) as avg_conductivity,
                        100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score,
                        COUNT(DISTINCT d.device_id) as devices_count
                      FROM measurements m
                      $join_clause
                      $where_clause
                      GROUP BY YEARWEEK(m.timestamp)
                      ORDER BY week DESC";
            break;
            
        case 'monthly':
            $query = "SELECT 
                        DATE_FORMAT(m.timestamp, '%Y-%m') as month,
                        COUNT(*) as total_readings,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.ph) as avg_ph,
                        AVG(m.conductivity) as avg_conductivity,
                        MIN(m.moisture) as min_moisture,
                        MAX(m.moisture) as max_moisture,
                        MIN(m.temperature) as min_temperature,
                        MAX(m.temperature) as max_temperature,
                        100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score
                      FROM measurements m
                      $join_clause
                      $where_clause
                      GROUP BY DATE_FORMAT(m.timestamp, '%Y-%m')
                      ORDER BY month DESC";
            break;
            
        case 'device':
            $query = "SELECT 
                        d.device_id,
                        d.device_name,
                        l.location_name,
                        d.status,
                        COUNT(m.measurement_id) as total_readings,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.ph) as avg_ph,
                        AVG(m.conductivity) as avg_conductivity,
                        AVG(m.battery_voltage) as avg_battery,
                        AVG(m.signal_strength) as avg_signal,
                        100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score,
                        MIN(m.timestamp) as first_reading,
                        MAX(m.timestamp) as last_reading
                      FROM devices d
                      LEFT JOIN measurements m ON d.device_id = m.device_id 
                        AND DATE(m.timestamp) BETWEEN :start_date AND :end_date
                      LEFT JOIN locations l ON d.location_id = l.location_id
                      GROUP BY d.device_id
                      ORDER BY d.device_name";
            break;
            
        case 'location':
            $query = "SELECT 
                        l.location_id,
                        l.location_name,
                        l.latitude,
                        l.longitude,
                        COUNT(DISTINCT d.device_id) as devices_count,
                        COUNT(m.measurement_id) as total_readings,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.ph) as avg_ph,
                        AVG(m.conductivity) as avg_conductivity,
                        100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score,
                        GROUP_CONCAT(DISTINCT d.device_name) as devices
                      FROM locations l
                      LEFT JOIN devices d ON l.location_id = d.location_id
                      LEFT JOIN measurements m ON d.device_id = m.device_id 
                        AND DATE(m.timestamp) BETWEEN :start_date AND :end_date
                      GROUP BY l.location_id
                      ORDER BY l.location_name";
            break;
            
        default:
            $query = "SELECT 1 as id";
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="col-md-9 col-lg-10 main-content">
    <!-- Header -->
    <div class="dashboard-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-file-earmark-text"></i> Reports & Analytics</h2>
                <p class="text-muted mb-0">Generate detailed reports and export data</p>
            </div>
            <div class="btn-group">
                <button class="btn btn-primary" onclick="exportToPDF()">
                    <i class="bi bi-file-pdf"></i> Export PDF
                </button>
                <button class="btn btn-success" onclick="exportToExcel()">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
                <button class="btn btn-info" onclick="printReport()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>

    <!-- Report Generator -->
    <div class="chart-container mt-4">
        <h5>Generate Report</h5>
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="report_type" id="reportType">
                    <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Daily Summary</option>
                    <option value="weekly" <?php echo $report_type == 'weekly' ? 'selected' : ''; ?>>Weekly Report</option>
                    <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly Analysis</option>
                    <option value="device" <?php echo $report_type == 'device' ? 'selected' : ''; ?>>Device Performance</option>
                    <option value="location" <?php echo $report_type == 'location' ? 'selected' : ''; ?>>Location Analysis</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" 
                       value="<?php echo $start_date; ?>" 
                       max="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" 
                       value="<?php echo $end_date; ?>" 
                       max="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Device</label>
                <select class="form-select" name="device_id">
                    <option value="all">All Devices</option>
                    <?php foreach ($devices as $device): ?>
                    <option value="<?php echo $device['device_id']; ?>" 
                        <?php echo $device_id == $device['device_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($device['device_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Location</label>
                <select class="form-select" name="location_id">
                    <option value="all">All Locations</option>
                    <?php foreach ($locations as $location): ?>
                    <option value="<?php echo $location['location_id']; ?>" 
                        <?php echo $location_id == $location['location_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($location['location_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-gear"></i> Generate
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="row mt-4">
        <?php
        // Get summary statistics
        $summary_query = "SELECT 
                            COUNT(*) as total_readings,
                            COUNT(DISTINCT m.device_id) as devices_count,
                            AVG(m.moisture) as avg_moisture,
                            AVG(m.temperature) as avg_temperature,
                            AVG(m.ph) as avg_ph,
                            AVG(m.conductivity) as avg_conductivity,
                            100 * SUM(CASE WHEN m.data_quality = 'good' THEN 1 ELSE 0 END) / COUNT(*) as quality_score,
                            MIN(m.timestamp) as first_reading,
                            MAX(m.timestamp) as last_reading
                          FROM measurements m
                          WHERE DATE(m.timestamp) BETWEEN :start_date AND :end_date";
        
        $summary_stmt = $db->prepare($summary_query);
        $summary_stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
        $summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
        
        $days_diff = floor((strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24)) + 1;
        $readings_per_day = $summary['total_readings'] > 0 ? round($summary['total_readings'] / $days_diff, 1) : 0;
        ?>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Report Period</h6>
                    <h5><?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d', strtotime($end_date)); ?></h5>
                    <small class="text-muted">
                        <?php echo $days_diff; ?> days
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Total Readings</h6>
                    <h2 class="stat-number text-primary"><?php echo number_format($summary['total_readings']); ?></h2>
                    <small class="text-muted">
                        <?php echo $readings_per_day; ?>/day avg
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Data Quality</h6>
                    <?php
                    $quality_score = $summary['quality_score'] ? round($summary['quality_score']) : 0;
                    $quality_color = $quality_score >= 80 ? 'success' : 
                                   ($quality_score >= 60 ? 'warning' : 'danger');
                    ?>
                    <h2 class="stat-number text-<?php echo $quality_color; ?>"><?php echo $quality_score; ?>%</h2>
                    <small class="text-muted">Good quality readings</small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card card-dashboard">
                <div class="card-body text-center">
                    <h6 class="text-muted">Active Devices</h6>
                    <h2 class="stat-number text-info"><?php echo $summary['devices_count'] ?? 0; ?></h2>
                    <small class="text-muted">Reporting devices</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="chart-container">
                <h5>Readings Trend</h5>
                <canvas id="readingsTrendChart"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-container">
                <h5>Parameter Averages</h5>
                <canvas id="parameterChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Data Quality Chart -->
    <div class="chart-container mt-4">
        <h5>Data Quality Distribution</h5>
        <div class="row">
            <div class="col-md-8">
                <canvas id="qualityDistributionChart"></canvas>
            </div>
            <div class="col-md-4">
                <?php
                $quality_query = "SELECT 
                                    data_quality,
                                    COUNT(*) as count,
                                    100 * COUNT(*) / (SELECT COUNT(*) FROM measurements WHERE DATE(timestamp) BETWEEN :start_date AND :end_date) as percentage
                                  FROM measurements 
                                  WHERE DATE(timestamp) BETWEEN :start_date AND :end_date
                                  GROUP BY data_quality
                                  ORDER BY FIELD(data_quality, 'good', 'fair', 'poor')";
                $quality_stmt = $db->prepare($quality_query);
                $quality_stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
                $quality_dist = $quality_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div class="mt-3">
                    <?php foreach ($quality_dist as $q): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="data-quality-<?php echo $q['data_quality']; ?>">
                            <i class="bi bi-circle-fill"></i> <?php echo ucfirst($q['data_quality']); ?>
                        </span>
                        <span>
                            <strong><?php echo number_format($q['count']); ?></strong>
                            <small class="text-muted">(<?php echo round($q['percentage'], 1); ?>%)</small>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Data Table -->
    <div class="chart-container mt-4" id="reportDataSection">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Report Data 
                <small class="text-muted">
                    (<?php echo count($report_data); ?> records found)
                </small>
            </h5>
            <button class="btn btn-sm btn-outline-secondary" onclick="toggleDataTable()">
                <i class="bi bi-chevron-down"></i> Toggle View
            </button>
        </div>
        
        <div class="table-responsive" id="reportDataTable">
            <?php if (count($report_data) > 0): ?>
                <?php if ($report_type == 'daily'): ?>
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Readings</th>
                            <th>Avg Moisture</th>
                            <th>Avg Temperature</th>
                            <th>Avg pH</th>
                            <th>Avg EC</th>
                            <th>Avg Salinity</th>
                            <th>Avg TDS</th>
                            <th>Quality Score</th>
                            <th>Devices</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                            <td><?php echo number_format($row['total_readings']); ?></td>
                            <td class="moisture-value"><?php echo number_format($row['avg_moisture'], 1); ?>%</td>
                            <td class="temperature-value"><?php echo number_format($row['avg_temperature'], 1); ?>°C</td>
                            <td class="ph-value"><?php echo number_format($row['avg_ph'], 2); ?></td>
                            <td class="conductivity-value"><?php echo number_format($row['avg_conductivity'], 0); ?> µS/cm</td>
                            <td><?php echo number_format($row['avg_salinity'], 2); ?> ppt</td>
                            <td><?php echo number_format($row['avg_tds'], 0); ?> ppm</td>
                            <td>
                                <span class="badge bg-<?php echo $row['quality_score'] >= 80 ? 'success' : ($row['quality_score'] >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo round($row['quality_score']); ?>%
                                </span>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo $row['devices']; ?></small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php elseif ($report_type == 'weekly'): ?>
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Week</th>
                            <th>Period</th>
                            <th>Readings</th>
                            <th>Avg Moisture</th>
                            <th>Avg Temperature</th>
                            <th>Avg pH</th>
                            <th>Avg EC</th>
                            <th>Quality Score</th>
                            <th>Devices</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td>Week <?php echo substr($row['week'], 4); ?>, <?php echo substr($row['week'], 0, 4); ?></td>
                            <td><?php echo date('M d', strtotime($row['week_start'])); ?> - <?php echo date('M d', strtotime($row['week_end'])); ?></td>
                            <td><?php echo number_format($row['total_readings']); ?></td>
                            <td class="moisture-value"><?php echo number_format($row['avg_moisture'], 1); ?>%</td>
                            <td class="temperature-value"><?php echo number_format($row['avg_temperature'], 1); ?>°C</td>
                            <td class="ph-value"><?php echo number_format($row['avg_ph'], 2); ?></td>
                            <td class="conductivity-value"><?php echo number_format($row['avg_conductivity'], 0); ?> µS/cm</td>
                            <td>
                                <span class="badge bg-<?php echo $row['quality_score'] >= 80 ? 'success' : ($row['quality_score'] >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo round($row['quality_score']); ?>%
                                </span>
                            </td>
                            <td><?php echo $row['devices_count']; ?> devices</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php elseif ($report_type == 'monthly'): ?>
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Month</th>
                            <th>Readings</th>
                            <th>Moisture Range</th>
                            <th>Temperature Range</th>
                            <th>Avg pH</th>
                            <th>Avg EC</th>
                            <th>Quality Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($row['month'] . '-01')); ?></td>
                            <td><?php echo number_format($row['total_readings']); ?></td>
                            <td>
                                <span class="moisture-value"><?php echo number_format($row['min_moisture'], 1); ?>%</span> - 
                                <span class="moisture-value"><?php echo number_format($row['max_moisture'], 1); ?>%</span>
                                <br><small>Avg: <?php echo number_format($row['avg_moisture'], 1); ?>%</small>
                            </td>
                            <td>
                                <span class="temperature-value"><?php echo number_format($row['min_temperature'], 1); ?>°C</span> - 
                                <span class="temperature-value"><?php echo number_format($row['max_temperature'], 1); ?>°C</span>
                                <br><small>Avg: <?php echo number_format($row['avg_temperature'], 1); ?>°C</small>
                            </td>
                            <td class="ph-value"><?php echo number_format($row['avg_ph'], 2); ?></td>
                            <td class="conductivity-value"><?php echo number_format($row['avg_conductivity'], 0); ?> µS/cm</td>
                            <td>
                                <span class="badge bg-<?php echo $row['quality_score'] >= 80 ? 'success' : ($row['quality_score'] >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo round($row['quality_score']); ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php elseif ($report_type == 'device'): ?>
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Device</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Readings</th>
                            <th>Avg Moisture</th>
                            <th>Avg Temperature</th>
                            <th>Avg pH</th>
                            <th>Avg Battery</th>
                            <th>Avg Signal</th>
                            <th>Quality Score</th>
                            <th>First Reading</th>
                            <th>Last Reading</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['device_name']); ?></strong></td>
                            <td><?php echo $row['location_name'] ? htmlspecialchars($row['location_name']) : 'N/A'; ?></td>
                            <td>
                                <span class="status-badge <?php echo $row['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($row['total_readings']); ?></td>
                            <td class="moisture-value"><?php echo number_format($row['avg_moisture'] ?? 0, 1); ?>%</td>
                            <td class="temperature-value"><?php echo number_format($row['avg_temperature'] ?? 0, 1); ?>°C</td>
                            <td class="ph-value"><?php echo number_format($row['avg_ph'] ?? 0, 2); ?></td>
                            <td class="<?php echo ($row['avg_battery'] ?? 0) >= 3.8 ? 'text-success' : (($row['avg_battery'] ?? 0) >= 3.5 ? 'text-warning' : 'text-danger'); ?>">
                                <?php echo number_format($row['avg_battery'] ?? 0, 2); ?>V
                            </td>
                            <td class="<?php echo ($row['avg_signal'] ?? 0) >= -70 ? 'text-success' : (($row['avg_signal'] ?? 0) >= -85 ? 'text-warning' : 'text-danger'); ?>">
                                <?php echo number_format($row['avg_signal'] ?? 0, 0); ?> dBm
                            </td>
                            <td>
                                <?php if ($row['total_readings'] > 0): ?>
                                <span class="badge bg-<?php echo $row['quality_score'] >= 80 ? 'success' : ($row['quality_score'] >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo round($row['quality_score']); ?>%
                                </span>
                                <?php else: ?>
                                <span class="text-muted">No data</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['first_reading']): ?>
                                <?php echo date('M d', strtotime($row['first_reading'])); ?><br>
                                <small><?php echo date('H:i', strtotime($row['first_reading'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['last_reading']): ?>
                                <?php echo date('M d', strtotime($row['last_reading'])); ?><br>
                                <small><?php echo date('H:i', strtotime($row['last_reading'])); ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php elseif ($report_type == 'location'): ?>
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Location</th>
                            <th>Coordinates</th>
                            <th>Devices</th>
                            <th>Readings</th>
                            <th>Avg Moisture</th>
                            <th>Avg Temperature</th>
                            <th>Avg pH</th>
                            <th>Avg EC</th>
                            <th>Quality Score</th>
                            <th>Device List</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['location_name']); ?></strong></td>
                            <td>
                                <?php if ($row['latitude'] && $row['longitude']): ?>
                                <?php echo number_format($row['latitude'], 6); ?>, <?php echo number_format($row['longitude'], 6); ?>
                                <?php else: ?>
                                <span class="text-muted">No coordinates</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $row['devices_count']; ?></td>
                            <td><?php echo number_format($row['total_readings']); ?></td>
                            <td class="moisture-value"><?php echo number_format($row['avg_moisture'] ?? 0, 1); ?>%</td>
                            <td class="temperature-value"><?php echo number_format($row['avg_temperature'] ?? 0, 1); ?>°C</td>
                            <td class="ph-value"><?php echo number_format($row['avg_ph'] ?? 0, 2); ?></td>
                            <td class="conductivity-value"><?php echo number_format($row['avg_conductivity'] ?? 0, 0); ?> µS/cm</td>
                            <td>
                                <?php if ($row['total_readings'] > 0): ?>
                                <span class="badge bg-<?php echo $row['quality_score'] >= 80 ? 'success' : ($row['quality_score'] >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo round($row['quality_score']); ?>%
                                </span>
                                <?php else: ?>
                                <span class="text-muted">No data</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo $row['devices'] ?: 'No devices'; ?></small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-clipboard-x" style="font-size: 3rem; color: #6c757d;"></i>
                <h5 class="mt-3 text-muted">No Data Found</h5>
                <p class="text-muted">Try adjusting your filters or select a different date range.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Insights & Recommendations -->
    <?php if (count($report_data) > 0 && in_array($report_type, ['daily', 'weekly', 'monthly'])): ?>
    <div class="chart-container mt-4">
        <h5>Insights & Recommendations</h5>
        <div class="row">
            <div class="col-md-6">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h6><i class="bi bi-lightbulb text-warning"></i> Key Insights</h6>
                        <ul class="mb-0">
                            <?php
                            // Calculate insights
                            $avg_moisture = array_column($report_data, 'avg_moisture');
                            $avg_temp = array_column($report_data, 'avg_temperature');
                            $avg_ph = array_column($report_data, 'avg_ph');
                            
                            $insights = [];
                            
                            if (!empty($avg_moisture)) {
                                $moisture_avg = array_sum($avg_moisture) / count($avg_moisture);
                                if ($moisture_avg < 30) {
                                    $insights[] = "Average soil moisture is low (below 30%). Consider irrigation.";
                                } elseif ($moisture_avg > 70) {
                                    $insights[] = "Average soil moisture is high (above 70%). Check drainage.";
                                }
                            }
                            
                            if (!empty($avg_temp)) {
                                $temp_avg = array_sum($avg_temp) / count($avg_temp);
                                if ($temp_avg > 35) {
                                    $insights[] = "High soil temperature detected. Monitor for heat stress.";
                                }
                            }
                            
                            if (!empty($avg_ph)) {
                                $ph_avg = array_sum($avg_ph) / count($avg_ph);
                                if ($ph_avg < 5.5) {
                                    $insights[] = "Soil is acidic (pH < 5.5). Consider adding lime.";
                                } elseif ($ph_avg > 7.5) {
                                    $insights[] = "Soil is alkaline (pH > 7.5). Consider sulfur addition.";
                                }
                            }
                            
                            if (empty($insights)) {
                                $insights[] = "Soil parameters are within optimal ranges.";
                            }
                            
                            foreach ($insights as $insight):
                            ?>
                            <li><?php echo $insight; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h6><i class="bi bi-clipboard-check text-success"></i> Recommendations</h6>
                        <ul class="mb-0">
                            <li>Monitor soil moisture daily during dry periods</li>
                            <li>Calibrate sensors every 3 months for accuracy</li>
                            <li>Check battery levels weekly to prevent data gaps</li>
                            <li>Review data quality scores monthly</li>
                            <li>Compare readings across different locations</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Get data for charts via AJAX
    fetchChartData();
    
    // Setup report type change listener
    document.getElementById('reportType').addEventListener('change', function() {
        fetchChartData();
    });
});

// Fetch chart data via AJAX
function fetchChartData() {
    const formData = new FormData(document.querySelector('form'));
    const params = new URLSearchParams(formData);
    
    fetch(`api/report-charts.php?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderCharts(data.charts);
            }
        })
        .catch(error => console.error('Error fetching chart data:', error));
}

// Render charts
function renderCharts(chartData) {
    // Readings Trend Chart
    const trendCtx = document.getElementById('readingsTrendChart').getContext('2d');
    if (window.readingsTrendChart) {
        window.readingsTrendChart.destroy();
    }
    
    window.readingsTrendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: chartData.trend.labels || [],
            datasets: [{
                label: 'Daily Readings',
                data: chartData.trend.data || [],
                borderColor: '#3498db',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Readings'
                    }
                }
            }
        }
    });

    // Parameter Chart
    const paramCtx = document.getElementById('parameterChart').getContext('2d');
    if (window.parameterChart) {
        window.parameterChart.destroy();
    }
    
    window.parameterChart = new Chart(paramCtx, {
        type: 'bar',
        data: {
            labels: chartData.parameters.labels || [],
            datasets: [{
                label: 'Average Value',
                data: chartData.parameters.data || [],
                backgroundColor: ['#3498db', '#e74c3c', '#9b59b6', '#2ecc71'],
                borderColor: ['#2980b9', '#c0392b', '#8e44ad', '#27ae60'],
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
                    beginAtZero: true
                }
            }
        }
    });

    // Quality Distribution Chart
    const qualityCtx = document.getElementById('qualityDistributionChart').getContext('2d');
    if (window.qualityDistributionChart) {
        window.qualityDistributionChart.destroy();
    }
    
    window.qualityDistributionChart = new Chart(qualityCtx, {
        type: 'doughnut',
        data: {
            labels: chartData.quality.labels || [],
            datasets: [{
                data: chartData.quality.data || [],
                backgroundColor: ['#27ae60', '#f39c12', '#e74c3c'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Export functions
function exportToPDF() {
    showNotification('Preparing PDF export...', 'info');
    
    const element = document.getElementById('reportDataSection');
    const opt = {
        margin:       1,
        filename:     'soil-report-' + new Date().toISOString().split('T')[0] + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2 },
        jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    
    // Use html2pdf library (need to include it)
    if (typeof html2pdf !== 'undefined') {
        html2pdf().set(opt).from(element).save();
    } else {
        alert('PDF export requires html2pdf library. Please include it in your project.');
    }
}

function exportToExcel() {
    showNotification('Preparing Excel export...', 'info');
    
    // Get table data
    const table = document.querySelector('#reportDataTable table');
    if (!table) {
        alert('No data to export');
        return;
    }
    
    let csv = [];
    // Get headers
    const headers = [];
    table.querySelectorAll('thead th').forEach(th => {
        headers.push(th.textContent.trim());
    });
    csv.push(headers.join(','));
    
    // Get rows
    table.querySelectorAll('tbody tr').forEach(tr => {
        const row = [];
        tr.querySelectorAll('td').forEach(td => {
            // Remove HTML and get text only
            let text = td.textContent.trim();
            // Remove units for cleaner export
            text = text.replace('%', '').replace('°C', '').replace('µS/cm', '').replace('ppt', '').replace('ppm', '');
            row.push(`"${text}"`);
        });
        csv.push(row.join(','));
    });
    
    // Download CSV file
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'soil-report-' + new Date().toISOString().split('T')[0] + '.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showNotification('Excel export started!', 'success');
}

function printReport() {
    window.print();
}

function toggleDataTable() {
    const table = document.getElementById('reportDataTable');
    const button = document.querySelector('[onclick="toggleDataTable()"]');
    
    if (table.style.display === 'none') {
        table.style.display = 'block';
        button.innerHTML = '<i class="bi bi-chevron-up"></i> Collapse';
    } else {
        table.style.display = 'none';
        button.innerHTML = '<i class="bi bi-chevron-down"></i> Expand';
    }
}

function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);';
    
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// Auto-refresh data every 5 minutes
setInterval(fetchChartData, 300000);
</script>

<style>
@media print {
    .sidebar, .dashboard-header button, .chart-container button {
        display: none !important;
    }
    
    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
    }
    
    .chart-container {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    
    table {
        font-size: 11px;
    }
}

/* Report specific styles */
.report-table th {
    background-color: #f8f9fa;
    position: sticky;
    top: 0;
    z-index: 10;
}

.insight-card {
    border-left: 4px solid #f39c12;
}

.recommendation-card {
    border-left: 4px solid #27ae60;
}
</style>

<?php require_once 'includes/footer.php'; ?>