<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$stats = [];

try {
    // Total devices
    $query = "SELECT COUNT(*) as total FROM devices";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_devices'] = (int)$stmt->fetchColumn();
    
    // Active devices
    $query = "SELECT COUNT(*) as total FROM devices WHERE status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['active_devices'] = (int)$stmt->fetchColumn();
    
    // Total locations
    $query = "SELECT COUNT(*) as total FROM locations";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_locations'] = (int)$stmt->fetchColumn();
    
    // Today's measurements
    $query = "SELECT COUNT(*) as total FROM measurements WHERE DATE(timestamp) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['today_measurements'] = (int)$stmt->fetchColumn();
    
    // Unread alerts (if table exists)
    try {
        $query = "SELECT COUNT(*) as total FROM alerts WHERE status = 'unread'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats['unread_alerts'] = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $stats['unread_alerts'] = 0;
    }
    
    // Success
    $stats['success'] = true;
    
} catch (PDOException $e) {
    $stats['success'] = false;
    $stats['error'] = $e->getMessage();
}

echo json_encode($stats);
?>