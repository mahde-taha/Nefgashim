<?php
require_once 'connectToDB.php';

if (!isset($_GET['pro_id'])) {
    echo json_encode([]);
    exit;
}

$pro_id = (int)$_GET['pro_id'];
$days = [];

$query = $conn->prepare("SELECT DISTINCT day_of_week FROM professional_availability WHERE professional_id = ?");
$query->bind_param("i", $pro_id);
$query->execute();
$result = $query->get_result();

while ($row = $result->fetch_assoc()) {
    $days[] = $row['day_of_week']; // Sunday, Monday...
}

echo json_encode($days);
?>
