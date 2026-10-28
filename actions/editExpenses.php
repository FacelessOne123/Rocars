<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Return JSON
header('Content-Type: application/json');

$expense_id = $_GET['expense_id'] ?? 0;
$branchId = $_SESSION['branch_id'] ?? 0;

if(!$expense_id){
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM expenses WHERE expense_id=? AND branch_id=?");
$stmt->bind_param("ii", $expense_id, $branchId);
$stmt->execute();
$result = $stmt->get_result();

$data = $result->fetch_assoc();
$stmt->close();

// Return expense data as JSON
echo json_encode($data ?: []);
?>