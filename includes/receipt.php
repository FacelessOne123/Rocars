<?php
header('Content-Type: application/json');
// ---------------------------
// Enable JSON-safe error reporting
// ---------------------------
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

ob_start();

require_once 'config.php';
require_once 'auth.php';






function sendResponse(bool $success, array $data = [], string $error = null) {
    if (ob_get_level() > 0) ob_end_clean();
    echo json_encode(['success' => $success, 'data' => $data, 'error' => $error]);
    exit;
}


set_error_handler(function($severity, $message, $file, $line) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'data' => [],
        'error' => "PHP Error: $message in $file on line $line"
    ]);
    exit;
});

set_exception_handler(function($e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'data' => [],
        'error' => "Exception: " . $e->getMessage()
    ]);
    exit;
});




try {
    // Validate request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER["CONTENT_TYPE"]) || strpos($_SERVER["CONTENT_TYPE"], 'application/json') === false) {
        sendResponse(false, [], "Invalid request method or content type.");
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['cart']) || !is_array($data['cart'])) {
        sendResponse(false, [], "Cart data is empty or invalid.");
    }
    if (empty($data['mechanic_id']) || empty($data['si_number'])) {
        sendResponse(false, [], "Mechanic ID and SI Number are required.");
    }

    // Sanitize input
    $si_number = trim($data['si_number']);
    $mechanic_id = (int)$data['mechanic_id'];
    $customer_name = trim($data['customer'] ?? '');
    $vehicle = trim($data['vehicle'] ?? '');
    $plate_no = trim($data['plate'] ?? '');
    $odometer = trim($data['odometer'] ?? '');
    $cp_number = trim($data['phone'] ?? '');
    $remarks = trim($data['remarks'] ?? '');
    $discrepancy = trim($data['discrepancy'] ?? '');
    $front_incentive = (float)($data['frontline'] ?? 0);
    $skill_incentive = (float)($data['skilled'] ?? 0);
    $branch_id = isset($data['branch_id']) ? (int)$data['branch_id'] : ($_SESSION['branch_id'] ?? null);

    $payment_method = $data['paymentMethod'] ?? 'Cash';

    $cart_total = (float)$data['cart_total'];
    $total_cost = (float)$data['total_cost'];
    $gross_profit = $cart_total - $total_cost;
    $cart = $data['cart'];

    // Start transaction
    $conn->begin_transaction();

    $insertSql = "INSERT INTO sales (
        si_number, date, mechanic_id, category, quantity, item_name, customer_name,
        vehicle, plate_no, odometer, cp_number, total_amount, total_cost, gross_profit,
        remarks, discrepancy, front_incentive, skill_incentive, branch_id, payment_method
    ) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($insertSql);
    if (!$stmt) throw new Exception("Statement preparation failed: " . $conn->error);

    foreach ($cart as $item) {
        $category = $item['type'] ?? '';
        $item_name = $item['name'] ?? '';
        $quantity = (int)($item['quantity'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $cost = (float)($item['cost'] ?? 0);
        $total_amount = $price * $quantity;
        $total_cost_item = $cost * $quantity;
        $gross_profit_item = $total_amount - $total_cost_item;

   $stmt->bind_param(
    "sisissssssdddssddis",
    $si_number,
    $mechanic_id,
    $category,
    $quantity,
    $item_name,
    $customer_name,
    $vehicle,
    $plate_no,
    $odometer,
    $cp_number,
    $total_amount,
    $total_cost_item,
    $gross_profit_item,
    $remarks,
    $discrepancy,
    $front_incentive,
    $skill_incentive,
    $branch_id,
    $payment_method
);
        if (!$stmt->execute()) {
            throw new Exception("Failed to insert item '{$item_name}': " . $stmt->error);
        }
    }

    $stmt->close();
    $conn->commit();

    sendResponse(true, ['message' => 'Sale processed successfully', 'si_number' => $si_number]);

} catch (Exception $e) {
    if (isset($conn) && $conn instanceof mysqli) $conn->rollback();
    error_log("Sale processing error: " . $e->getMessage());
    sendResponse(false, [], "Sale processing failed: " . $e->getMessage());
}
?>
