<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

// Get parameters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'daily';
$device_id = $_GET['device_id'] ?? 'all';
$location_id = $_GET['location_id'] ?? 'all';

$response = ['success' => false, 'charts' => []];

try {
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
    
    // 1. Readings Trend Chart
    $query = "SELECT 
                DATE(m.timestamp) as date,
                COUNT(*) as count
              FROM measurements m
              $join_clause
              $where_clause
              GROUP BY DATE(m.timestamp)
              ORDER BY date";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $trend_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['charts']['trend'] = [
        'labels' => array_map(function($item) {
            return date('M d', strtotime($item['date']));
        }, $trend_data),
        'data' => array_column($trend_data, 'count')
    ];
    
    // 2. Parameters Chart
    $query = "SELECT 
                AVG(m.moisture) as moisture,
                AVG(m.temperature) as temperature,
                AVG(m.ph) as ph,
                AVG(m.conductivity) as conductivity
              FROM measurements m
              $join_clause
              $where_clause";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $params_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $response['charts']['parameters'] = [
        'labels' => ['Moisture', 'Temperature', 'pH', 'Conductivity'],
        'data' => [
            round($params_data['moisture'] ?? 0, 1),
            round($params_data['temperature'] ?? 0, 1),
            round($params_data['ph'] ?? 0, 2),
            round($params_data['conductivity'] ?? 0, 0)
        ]
    ];
    
    // 3. Quality Distribution Chart
    $query = "SELECT 
                data_quality,
                COUNT(*) as count
              FROM measurements m
              $join_clause
              $where_clause
              GROUP BY data_quality
              ORDER BY FIELD(data_quality, 'good', 'fair', 'poor')";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $quality_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['charts']['quality'] = [
        'labels' => array_map(function($item) {
            return ucfirst($item['data_quality']);
        }, $quality_data),
        'data' => array_column($quality_data, 'count')
    ];
    
    $response['success'] = true;
    
} catch (PDOException $e) {
    $response['error'] = $e->getMessage();
    error_log("Report Charts Error: " . $e->getMessage());
}

echo json_encode($response);
?>