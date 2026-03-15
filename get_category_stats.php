<?php
require_once 'includes/db_connect.php';

// Get date parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;

// Prepare the base query
$query = "SELECT c.cat_name, COUNT(n.id) as news_count 
          FROM categories c 
          LEFT JOIN news n ON c.id = n.cat_id
          WHERE (n.status = 'approved' OR n.status IS NULL)";

// Add date filtering if dates are provided
if ($start_date && $end_date) {
    $query .= " AND n.created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)";
}

$query .= " GROUP BY c.cat_name ORDER BY c.cat_name";

$stmt = $conn->prepare($query);

// Bind parameters if dates are provided
if ($start_date && $end_date) {
    $stmt->bind_param("ss", $start_date, $end_date);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];
$labels = [];

while ($row = $result->fetch_assoc()) {
    $data[] = (int)$row['news_count'];
    $labels[] = htmlspecialchars($row['cat_name']);
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode([
    'labels' => $labels,
    'data' => $data
]); 