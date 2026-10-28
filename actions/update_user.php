<?php
// Start session at the very top if not already started in auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../includes/config.php';
require '../includes/auth.php'; 

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    if (empty($_POST['user_id'])) {
        $response['message'] = 'User ID is missing.';
        echo json_encode($response);
        exit;
    }

    $user_id = (int)$_POST['user_id']; // Cast to int
    $username = $_POST['username'];
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $contact = $_POST['contact_number'];
    $branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : NULL;
    $role = $_POST['role'];

    // 1️⃣ Update user
    $stmt = $conn->prepare("
        UPDATE users SET
            username = ?,
            fullname = ?,
            email = ?,
            contact_number = ?,
            branch_id = ?,
            role = ?
        WHERE user_id = ?
    ");

    $stmt->bind_param(
        "ssssisi",
        $username,
        $fullname,
        $email,
        $contact,
        $branch_id,
        $role,
        $user_id
    );

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'User updated successfully.';

        $current_user_id = $_SESSION['user_id'] ?? 0;
        $action = 'UPDATE';
        $table_name = 'users';
        $record_id = $user_id;
        $description = "Updated user: $username ($fullname)";

        // Only log if the function exists
        if (function_exists('auditLog')) {
            auditLog($conn, $current_user_id, $action, $table_name, $record_id, $description);
        }
    } else {
        $response['message'] = 'Database error: ' . $conn->error;
    }

    $stmt->close();
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);