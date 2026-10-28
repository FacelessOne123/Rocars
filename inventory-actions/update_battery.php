<?php
session_start();
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log');  

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/auditLog.php'; 

$branchId = $_SESSION['branch_id'] ?? 0;
$userId = $_SESSION['user_id'] ?? 0;
$batteryId = (int)($_POST['battery_id'] ?? 0);

if ($batteryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Battery ID']);
    exit;
}

if ($branchId <= 0 || $userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid session']);
    exit;
}

// Check database connection
if (!isset($conn) || !$conn) {
    error_log("Database connection failed in update_battery.php");
    echo json_encode(['success' => false, 'message' => 'Server error']);
    exit;
}

// Sanitize and prepare fields
$fields = [
    'product_name'         => trim($_POST['product_name'] ?? ''),
    'price'                => (float)($_POST['price'] ?? 0),
    'cost'                 => (float)($_POST['cost'] ?? 0),
    'critical_stock_level' => (int)($_POST['critical'] ?? 0),
    'quantity'             => (int)($_POST['quantity'] ?? 0),
    'brand'                => trim($_POST['brand'] ?? ''),
    'voltage'              => (float)($_POST['voltage'] ?? 0),
    'model_number'         => trim($_POST['model_number'] ?? '')
];

try {
    // Fetch old data for potential auditing (if needed)
    $sqlFetch = "
        SELECT p.product_id, p.product_name, p.price, p.cost, p.critical_stock_level,
               i.quantity, b.brand, b.voltage, b.model_number
        FROM battery_details b
        JOIN products p ON b.product_id = p.product_id
        JOIN inventory i ON p.product_id = i.product_id AND i.branch_id = ?
        WHERE b.battery_id = ? LIMIT 1";
    
    $stmt = $conn->prepare($sqlFetch);
    if (!$stmt) {
        throw new Exception("Fetch Prepare Failed: " . $conn->error);
    }
    
    $stmt->bind_param("ii", $branchId, $batteryId);
    $stmt->execute();
    $oldData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$oldData) {
        throw new Exception("Record not found.");
    }

    $productId = $oldData['product_id'];
    
    // Begin transaction
    $conn->begin_transaction();

    // Update battery_details
    $stmtB = $conn->prepare("UPDATE battery_details SET brand=?, voltage=?, model_number=? WHERE battery_id=?");
    if (!$stmtB) {
        throw new Exception("Battery Update Prepare Failed: " . $conn->error);
    }
    $stmtB->bind_param("sdsi", $fields['brand'], $fields['voltage'], $fields['model_number'], $batteryId);
    $stmtB->execute();
    $stmtB->close();

    // Update products
    $stmtP = $conn->prepare("UPDATE products SET product_name=?, price=?, cost=?, critical_stock_level=? WHERE product_id=?");
    if (!$stmtP) {
        throw new Exception("Products Update Prepare Failed: " . $conn->error);
    }
    $stmtP->bind_param("sdiii", $fields['product_name'], $fields['price'], $fields['cost'], $fields['critical_stock_level'], $productId);
    $stmtP->execute();
    $stmtP->close();

    // Update inventory
    $stmtI = $conn->prepare("UPDATE inventory SET quantity=? WHERE product_id=? AND branch_id=?");
    if (!$stmtI) {
        throw new Exception("Inventory Update Prepare Failed: " . $conn->error);
    }
    $stmtI->bind_param("iii", $fields['quantity'], $productId, $branchId);
    $stmtI->execute();
    $stmtI->close();

    // Commit transaction
    $conn->commit();

    // Optional: Log the update (assuming auditLog.php has a function like logAction)
    if (function_exists('logAction')) {
        logAction($userId, 'Updated battery', $batteryId, $oldData, $fields);
    }

    echo json_encode(['success' => true]);

} catch (Throwable $e) {
    if (isset($conn) && $conn->in_transaction) {
        $conn->rollback();
    }
    error_log("Error in update_battery.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}
?>