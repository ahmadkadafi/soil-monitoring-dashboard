<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$response = [
    'success' => false,
    'message' => '',
    'stats' => null,
    'charts' => null,
    'recent_measurements' => null
];

try {
    // Get statistics
    $query = "SELECT 
                (SELECT COUNT(*) FROM devices) as total_devices,
                (SELECT COUNT(*) FROM devices WHERE status = 'active') as active_devices,
                (SELECT COUNT(*) FROM measurements) as total_measurements,
                (SELECT COUNT(*) FROM measurements WHERE DATE(timestamp) = CURDATE()) as today_measurements,
                (SELECT AVG(moisture) FROM measurements WHERE DATE(timestamp) = CURDATE()) as avg_moisture,
                (SELECT AVG(temperature) FROM measurements WHERE DATE(timestamp) = CURDATE()) as avg_temperature";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $response['stats'] = $stats;
    
    // Get charts data
    $charts = [];
    
    // Device Status
    $query = "SELECT status, COUNT(*) as count FROM devices GROUP BY status";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $device_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $charts['device_status'] = [
        'labels' => [],
        'data' => []
    ];
    
    foreach ($device_status as $status) {
        $charts['device_status']['labels'][] = ucfirst($status['status']);
        $charts['device_status']['data'][] = $status['count'];
    }
    
    // Hourly data (last 24 hours)
    $query = "SELECT 
                DATE_FORMAT(timestamp, '%H:00') as hour,
                AVG(moisture) as avg_moisture,
                AVG(temperature) as avg_temperature
              FROM measurements 
              WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
              GROUP BY HOUR(timestamp)
              ORDER BY timestamp";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $hourly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $charts['hourly'] = [
        'labels' => [],
        'moisture' => [],
        'temperature' => []
    ];
    
    foreach ($hourly_data as $hour) {
        $charts['hourly']['labels'][] = $hour['hour'];
        $charts['hourly']['moisture'][] = round($hour['avg_moisture'], 1);
        $charts['hourly']['temperature'][] = round($hour['avg_temperature'], 1);
    }
    
    // pH Distribution
    $query = "SELECT 
                CASE 
                    WHEN ph < 5.5 THEN '5.0-5.5'
                    WHEN ph BETWEEN 5.5 AND 6.0 THEN '5.5-6.0'
                    WHEN ph BETWEEN 6.0 AND 6.5 THEN '6.0-6.5'
                    WHEN ph BETWEEN 6.5 AND 7.0 THEN '6.5-7.0'
                    WHEN ph >= 7.0 THEN '7.0+'
                END as ph_range,
                COUNT(*) as count
              FROM measurements 
              WHERE DATE(timestamp) = CURDATE()
              GROUP BY ph_range";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $ph_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $ph_ranges = ['5.0-5.5', '5.5-6.0', '6.0-6.5', '6.5-7.0', '7.0+'];
    $ph_counts = array_fill(0, count($ph_ranges), 0);
    
    foreach ($ph_data as $ph) {
        $index = array_search($ph['ph_range'], $ph_ranges);
        if ($index !== false) {
            $ph_counts[$index] = $ph['count'];
        }
    }
    
    $charts['ph_distribution'] = [
        'labels' => $ph_ranges,
        'data' => $ph_counts
    ];
    
    // Data Quality
    $query = "SELECT data_quality, COUNT(*) as count FROM measurements 
              WHERE DATE(timestamp) = CURDATE() 
              GROUP BY data_quality";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $quality_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $charts['quality'] = [
        'labels' => [],
        'data' => []
    ];
    
    foreach ($quality_data as $quality) {
        $charts['quality']['labels'][] = ucfirst($quality['data_quality']);
        $charts['quality']['data'][] = $quality['count'];
    }
    
    $response['charts'] = $charts;
    
    // Get recent measurements
    $query = "SELECT m.*, d.device_name 
              FROM measurements m 
              JOIN devices d ON m.device_id = d.device_id 
              ORDER BY m.timestamp DESC 
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $response['recent_measurements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['success'] = true;
    
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log("Dashboard API Error: " . $e->getMessage());
}

echo json_encode($response);
?>