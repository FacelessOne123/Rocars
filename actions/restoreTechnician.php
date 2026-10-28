<?php
ob_start();
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../includes/config.php';
require_once '../includes/auth.php';
try {
    $mechanic_id = filter_input(INPUT_POST, 'mechanic_id', FILTER_VALIDATE_INT);

    if (!$mechanic_id) {
        throw new Exception('Invalid Technician ID');
    }

    // Set archived_at to NULL to restore the record
    $stmt = $conn->prepare("UPDATE mechanics SET archived_at = NULL WHERE mechanic_id = ?");
    $stmt->bind_param("i", $mechanic_id);
    
    if ($stmt->execute()) {
        $response = ['success' => true, 'message' => 'Technician restored successfully!'];
    } else {
        throw new Exception($stmt->error);
    }

    $stmt->close();
} catch (Exception $e) {
    $response = ['success' => false, 'message' => $e->getMessage()];
}

ob_clean();
echo json_encode($response);