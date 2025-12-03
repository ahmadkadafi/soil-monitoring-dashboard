<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$device_id = isset($_GET['device_id']) ? $_GET['device_id'] : null;

$query = "SELECT m.*, d.device_name 
          FROM measurements m 
          JOIN devices d ON m.device_id = d.device_id";
          
if ($device_id) {
    $query .= " WHERE m.device_id = :device_id";
}

$query .= " ORDER BY m.timestamp DESC LIMIT :limit";

$stmt = $db->prepare($query);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);

if ($device_id) {
    $stmt->bindParam(':device_id', $device_id);
}

$stmt->execute();

$measurements = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $measurements[] = $row;
}

echo json_encode($measurements);
?>