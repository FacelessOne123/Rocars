<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_POST['mechanic_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
    exit;
}

$mechanic_id = (int) $_POST['mechanic_id'];

$stmt = $conn->prepare("
    UPDATE mechanics
    SET archived_at = NOW()
    WHERE mechanic_id = ?
");

$stmt->bind_param("i", $mechanic_id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Mechanic archived successfully'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to archive mechanic'
    ]);
}
?>