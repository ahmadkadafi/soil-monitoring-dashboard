<?php
$page_title = "Dashboard";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$database = new Database();
$db = $database->getConnection();

// Get data for charts
$chart_data = [];

// 1. Device Status Data
$query = "SELECT status, COUNT(*) as count FROM devices GROUP BY status";
$stmt = $db->prepare($query);
$stmt->execute();
$device_status = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_data['device_status'] = [
    'labels' => [],
    'data' => [],
    'colors' => []
];

foreach ($device_status as $status) {
    $chart_data['device_status']['labels'][] = ucfirst($status['status']);
    $chart_data['device_status']['data'][] = $status['count'];
    $chart_data['device_status']['colors'][] = $status['status'] == 'active' ? '#27ae60' : '#e74c3c';
}

// 2. Last 100 measurements data (moisture & temperature)
$query = "SELECT 
            m.timestamp,
            m.moisture,
            m.temperature,
            DATE_FORMAT(m.timestamp, '%H:%i') as time_display
          FROM measurements m 
          ORDER BY m.timestamp DESC 
          LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_measurements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Reverse untuk urutan waktu yang benar (dari lama ke baru)
$recent_measurements = array_reverse($recent_measurements);

$chart_data['recent'] = [
    'labels' => [],
    'moisture' => [],
    'temperature' => []
];

foreach ($recent_measurements as $measurement) {
    $chart_data['recent']['labels'][] = $measurement['time_display'];
    $chart_data['recent']['moisture'][] = round($measurement['moisture'], 1);
    $chart_data['recent']['temperature'][] = round($measurement['temperature'], 1);
}

// 3. pH Distribution dari 100 data terakhir
$query = "SELECT 
            CASE 
                WHEN ph < 5.5 THEN '5.0-5.5'
                WHEN ph BETWEEN 5.5 AND 6.0 THEN '5.5-6.0'
                WHEN ph BETWEEN 6.0 AND 6.5 THEN '6.0-6.5'
                WHEN ph BETWEEN 6.5 AND 7.0 THEN '6.5-7.0'
                WHEN ph >= 7.0 THEN '7.0+'
            END as ph_range,
            COUNT(*) as count
          FROM (
            SELECT ph FROM measurements 
            ORDER BY timestamp DESC 
            LIMIT 100
          ) as recent_data
          GROUP BY ph_range
          ORDER BY ph_range";
$stmt = $db->prepare($query);
$stmt->execute();
$ph_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_data['ph_distribution'] = [
    'labels' => ['5.0-5.5', '5.5-6.0', '6.0-6.5', '6.5-7.0', '7.0+'],
    'data' => [0, 0, 0, 0, 0]
];

foreach ($ph_data as $ph) {
    $index = array_search($ph['ph_range'], $chart_data['ph_distribution']['labels']);
    if ($index !== false) {
        $chart_data['ph_distribution']['data'][$index] = $ph['count'];
    }
}

// 4. Data Quality dari 100 data terakhir
$query = "SELECT data_quality, COUNT(*) as count 
          FROM (
            SELECT data_quality FROM measurements 
            ORDER BY timestamp DESC 
            LIMIT 100
          ) as recent_data
          GROUP BY data_quality";
$stmt = $db->prepare($query);
$stmt->execute();
$quality_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_data['quality'] = [
    'labels' => [],
    'data' => [],
    'colors' => []
];

foreach ($quality_data as $quality) {
    $chart_data['quality']['labels'][] = ucfirst($quality['data_quality']);
    $chart_data['quality']['data'][] = $quality['count'];
    
    $color = match($quality['data_quality']) {
        'good' => '#27ae60',
        'fair' => '#f39c12',
        'poor' => '#e74c3c',
        default => '#95a5a6'
    };
    $chart_data['quality']['colors'][] = $color;
}

// Get statistics for cards
$query = "SELECT 
            (SELECT COUNT(*) FROM devices) as total_devices,
            (SELECT COUNT(*) FROM devices WHERE status = 'active') as active_devices,
            (SELECT COUNT(*) FROM measurements) as total_measurements,
            (SELECT COUNT(*) FROM measurements WHERE DATE(timestamp) = CURDATE()) as today_measurements,
            (SELECT AVG(moisture) FROM (SELECT moisture FROM measurements ORDER BY timestamp DESC LIMIT 100) as recent) as avg_moisture,
            (SELECT AVG(temperature) FROM (SELECT temperature FROM measurements ORDER BY timestamp DESC LIMIT 100) as recent) as avg_temperature";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="col-md-9 col-lg-10 main-content">
    <!-- Header -->
    <div class="dashboard-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
                <p class="text-muted mb-0">Real-time soil monitoring - Last 100 readings</p>
            </div>
            <div>
                <button id="refreshBtn" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="quick-stats mx-4">
        <div class="card card-dashboard">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Total Devices</h6>
                        <h2 class="stat-number text-primary" id="totalDevices"><?php echo $stats['total_devices']; ?></h2>
                        <small class="text-muted" id="activeDevices"><?php echo $stats['active_devices']; ?> active</small>
                    </div>
                    <div class="card-icon text-primary">
                        <i class="bi bi-cpu"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card card-dashboard">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Total Measurements</h6>
                        <h2 class="stat-number text-success" id="totalMeasurements"><?php echo number_format($stats['total_measurements']); ?></h2>
                        <small class="text-muted" id="todayMeasurements"><?php echo $stats['today_measurements']; ?> today</small>
                    </div>
                    <div class="card-icon text-success">
                        <i class="bi bi-graph-up"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card card-dashboard">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Avg. Moisture</h6>
                        <h2 class="stat-number moisture-value" id="avgMoisture"><?php echo number_format($stats['avg_moisture'] ?? 0, 1); ?>%</h2>
                        <small class="text-muted">Last 100 readings</small>
                    </div>
                    <div class="card-icon text-info">
                        <i class="bi bi-droplet-half"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card card-dashboard">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Avg. Temperature</h6>
                        <h2 class="stat-number temperature-value" id="avgTemperature"><?php echo number_format($stats['avg_temperature'] ?? 0, 1); ?>°C</h2>
                        <small class="text-muted">Last 100 readings</small>
                    </div>
                    <div class="card-icon text-danger">
                        <i class="bi bi-thermometer-half"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row mt-4 mx-4">
        <h5 class="mb-0">Soil Monitoring Data Visualizations</h5>
        <div class="chart-container" style="height: 500px;">
            <canvas id="moistureTempChart"></canvas>
        </div>
    </div>
    
    <div class="row mt-4 mx-4">
        <div class="col-md-6">
            <div class="chart-container">
                <h5>Soil pH Distribution (Last 100 Readings)</h5>
                <canvas id="phDistributionChart"></canvas>
            </div>
        </div>
        <div class="col-md-3">
            <div class="chart-container">
                <h5>Data Quality Overview (Last 100 Readings)</h5>
                <canvas id="qualityChart"></canvas>
            </div>
        </div>
        <div class="col-md-3">
            <div class="chart-container">
                <h5>Device Status</h5>
                <canvas id="deviceStatusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Measurements Table -->
    <div class="chart-container mt-4 mx-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Recent Measurements (Last 100 Readings)</h5>
            <a href="pages/measurements.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover recent-data">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Device</th>
                        <th>Moisture</th>
                        <th>Temperature</th>
                        <th>pH</th>
                        <th>Conductivity</th>
                        <th>Battery</th>
                        <th>Quality</th>
                    </tr>
                </thead>
                <tbody id="recentData">
                    <?php
                    $query = "SELECT m.*, d.device_name 
                              FROM measurements m 
                              JOIN devices d ON m.device_id = d.device_id 
                              ORDER BY m.timestamp DESC 
                              LIMIT 15"; // Tampilkan 15 terbaru di table
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $battery_voltage = $row['battery_voltage'];
                        $battery_class = $battery_voltage >= 3.8 ? 'text-success' : 
                                       ($battery_voltage >= 3.5 ? 'text-warning' : 'text-danger');
                        
                        $signal_strength = $row['signal_strength'];
                        $signal_class = $signal_strength >= -70 ? 'text-success' : 
                                      ($signal_strength >= -85 ? 'text-warning' : 'text-danger');
                        
                        echo "<tr>";
                        echo "<td>" . date('H:i', strtotime($row['timestamp'])) . "</td>";
                        echo "<td><strong>{$row['device_name']}</strong></td>";
                        echo "<td class='moisture-value'>{$row['moisture']}%</td>";
                        echo "<td class='temperature-value'>{$row['temperature']}°C</td>";
                        echo "<td class='ph-value'>{$row['ph']}</td>";
                        echo "<td class='conductivity-value'>{$row['conductivity']} µS/cm</td>";
                        echo "<td class='{$battery_class}'>{$battery_voltage}V</td>";
                        echo "<td class='data-quality-{$row['data_quality']}'>" . ucfirst($row['data_quality']) . "</td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Device Summary -->
    <div class="chart-container mt-4 mx-4">
        <h5>Device Summary (Last 100 Readings)</h5>
        <div class="row">
            <?php
            $query = "SELECT 
                        d.device_id,
                        d.device_name,
                        d.status,
                        COUNT(m.measurement_id) as reading_count,
                        AVG(m.moisture) as avg_moisture,
                        AVG(m.temperature) as avg_temperature,
                        AVG(m.battery_voltage) as avg_battery
                      FROM devices d
                      LEFT JOIN (
                        SELECT * FROM measurements 
                        ORDER BY timestamp DESC 
                        LIMIT 100
                      ) m ON d.device_id = m.device_id
                      GROUP BY d.device_id
                      ORDER BY d.device_name";
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            while ($device = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $status_class = $device['status'] == 'active' ? 'status-active' : 'status-inactive';
                $battery_percent = ($device['avg_battery'] / 4.2) * 100;
                $battery_color = $battery_percent > 50 ? 'bg-success' : 
                               ($battery_percent > 20 ? 'bg-warning' : 'bg-danger');
            ?>
            <div class="col-md-3 mb-3">
                <div class="card card-dashboard">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0"><?php echo htmlspecialchars($device['device_name']); ?></h6>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo ucfirst($device['status']); ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Readings: <?php echo $device['reading_count']; ?></small>
                        </div>
                        <div class="row text-center">
                            <div class="col-6">
                                <small class="text-muted d-block">Moisture</small>
                                <strong class="moisture-value"><?php echo number_format($device['avg_moisture'] ?? 0, 1); ?>%</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Temp</small>
                                <strong class="temperature-value"><?php echo number_format($device['avg_temperature'] ?? 0, 1); ?>°C</strong>
                            </div>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Battery:</small>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar <?php echo $battery_color; ?>" 
                                     style="width: <?php echo min(100, $battery_percent); ?>%">
                                </div>
                            </div>
                            <small><?php echo number_format($device['avg_battery'] ?? 0, 2); ?>V</small>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<script>
// Initialize charts with real data
document.addEventListener('DOMContentLoaded', function() {
    // Device Status Chart
    const deviceStatusCtx = document.getElementById('deviceStatusChart').getContext('2d');
    new Chart(deviceStatusCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($chart_data['device_status']['labels']); ?>,
            datasets: [{
                data: <?php echo json_encode($chart_data['device_status']['data']); ?>,
                backgroundColor: <?php echo json_encode($chart_data['device_status']['colors']); ?>,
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

    // Moisture & Temperature Chart (Last 100 readings)
    const moistureTempCtx = document.getElementById('moistureTempChart').getContext('2d');
    window.moistureTempChart = new Chart(moistureTempCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_data['recent']['labels']); ?>,
            datasets: [
                {
                    label: 'Moisture (%)',
                    data: <?php echo json_encode($chart_data['recent']['moisture']); ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.8,
                    fill: false
                },
                {
                    label: 'Temperature (°C)',
                    data: <?php echo json_encode($chart_data['recent']['temperature']); ?>,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.1)',
                    tension: 0.8,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                x: {
                    ticks: {
                        maxTicksLimit: 10,
                        autoSkip: true,
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Moisture (%)'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Temperature (°C)'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            }
        }
    });

    // pH Distribution Chart
    const phDistributionCtx = document.getElementById('phDistributionChart').getContext('2d');
    new Chart(phDistributionCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_data['ph_distribution']['labels']); ?>,
            datasets: [{
                label: 'Number of Readings',
                data: <?php echo json_encode($chart_data['ph_distribution']['data']); ?>,
                backgroundColor: '#9b59b6',
                borderColor: '#8e44ad',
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
                        stepSize: 5
                    }
                }
            }
        }
    });

    // Data Quality Chart
    const qualityCtx = document.getElementById('qualityChart').getContext('2d');
    new Chart(qualityCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($chart_data['quality']['labels']); ?>,
            datasets: [{
                data: <?php echo json_encode($chart_data['quality']['data']); ?>,
                backgroundColor: <?php echo json_encode($chart_data['quality']['colors']); ?>,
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

    // Setup refresh button
    document.getElementById('refreshBtn').addEventListener('click', function() {
        refreshDashboardData();
    });

    // Auto-refresh every 2 minutes
    setInterval(refreshDashboardData, 120000);
});

// Function to refresh dashboard data
function refreshDashboardData() {
    const refreshBtn = document.getElementById('refreshBtn');
    const originalHtml = refreshBtn.innerHTML;
    
    refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';
    refreshBtn.disabled = true;
    
    fetch('api/dashboard-data.php?limit=100')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboard(data);
                
                // Update last updated time
                const now = new Date();
                document.querySelector('.dashboard-header span.text-muted').textContent = 
                    'Last updated: ' + now.toLocaleTimeString();
                
                // Show success notification
                showNotification('Dashboard updated successfully!', 'success');
            } else {
                showNotification('Error: ' + data.message, 'danger');
            }
            
            // Reset button
            setTimeout(() => {
                refreshBtn.innerHTML = originalHtml;
                refreshBtn.disabled = false;
            }, 1000);
        })
        .catch(error => {
            console.error('Error refreshing data:', error);
            showNotification('Error refreshing data. Please try again.', 'danger');
            refreshBtn.innerHTML = originalHtml;
            refreshBtn.disabled = false;
        });
}

// Function to update dashboard with new data
function updateDashboard(data) {
    // Update stats
    if (data.stats) {
        document.getElementById('totalDevices').textContent = data.stats.total_devices;
        document.getElementById('activeDevices').textContent = data.stats.active_devices + ' active';
        document.getElementById('totalMeasurements').textContent = 
            data.stats.total_measurements.toLocaleString();
        document.getElementById('todayMeasurements').textContent = data.stats.today_measurements + ' today';
        document.getElementById('avgMoisture').textContent = data.stats.avg_moisture.toFixed(1) + '%';
        document.getElementById('avgTemperature').textContent = data.stats.avg_temperature.toFixed(1) + '°C';
    }
    
    // Update charts if data available
    if (data.charts) {
        updateChartData('moistureTempChart', data.charts.recent);
        updateChartData('deviceStatusChart', data.charts.device_status);
        updateChartData('phDistributionChart', data.charts.ph_distribution);
        updateChartData('qualityChart', data.charts.quality);
    }
    
    // Update recent data table
    if (data.recent_measurements) {
        updateRecentDataTable(data.recent_measurements);
    }
    
    // Update device summary
    if (data.device_summary) {
        updateDeviceSummary(data.device_summary);
    }
}

// Helper function to update chart data
function updateChartData(chartId, newData) {
    const chart = Chart.getChart(chartId);
    if (chart && newData) {
        if (chartId === 'moistureTempChart') {
            chart.data.labels = newData.labels;
            chart.data.datasets[0].data = newData.moisture;
            chart.data.datasets[1].data = newData.temperature;
        } else if (chartId === 'deviceStatusChart' || chartId === 'qualityChart') {
            chart.data.labels = newData.labels;
            chart.data.datasets[0].data = newData.data;
        } else {
            chart.data.labels = newData.labels;
            chart.data.datasets[0].data = newData.data;
        }
        chart.update('none'); // Update without animation for better performance
    }
}

// Update recent data table
function updateRecentDataTable(measurements) {
    const tbody = document.getElementById('recentData');
    if (!tbody || !measurements) return;
    
    tbody.innerHTML = measurements.map(m => {
        const batteryClass = m.battery_voltage >= 3.8 ? 'text-success' : 
                           (m.battery_voltage >= 3.5 ? 'text-warning' : 'text-danger');
        
        return `
        <tr>
            <td>${new Date(m.timestamp).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</td>
            <td><strong>${m.device_name}</strong></td>
            <td class="moisture-value">${m.moisture}%</td>
            <td class="temperature-value">${m.temperature}°C</td>
            <td class="ph-value">${m.ph}</td>
            <td class="conductivity-value">${m.conductivity} µS/cm</td>
            <td class="${batteryClass}">${m.battery_voltage}V</td>
            <td class="data-quality-${m.data_quality}">${m.data_quality.charAt(0).toUpperCase() + m.data_quality.slice(1)}</td>
        </tr>
        `;
    }).join('');
}

// Update device summary cards
function updateDeviceSummary(devices) {
    // Implement if needed
}

// Show notification
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.custom-notification');
    existingNotifications.forEach(notification => notification.remove());
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `custom-notification alert alert-${type} alert-dismissible fade show`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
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
</script>

<?php require_once 'includes/footer.php'; ?>