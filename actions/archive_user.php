<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// 1. Check if user_id exists and is not empty
if (empty($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

$user_id = (int)$_POST['user_id'];

// 2. Prepare and execute
$stmt = $conn->prepare("UPDATE users SET archived_at = NOW() WHERE user_id = ?");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    // 3. Check if a row was actually updated
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'User archived successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found or already archived']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}

$stmt->close();
exit;