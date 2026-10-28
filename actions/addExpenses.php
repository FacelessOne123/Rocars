<?php
// Enable error display for debugging (remove after fixing)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Log start for debugging
error_log("addExpenses.php started");

// Check if config.php exists before requiring
$configPath = '../includes/config.php';
if (!file_exists($configPath)) {
    error_log("Config file not found: $configPath");
    echo json_encode(["success" => false, "error" => "Config file not found"]);
    exit;
}
require_once $configPath;

$authPath = '../includes/auth.php';
if (!file_exists($authPath)) {
    error_log("Auth file not found: $authPath");
    echo json_encode(["success" => false, "error" => "Auth file not found"]);
    exit;
}
require_once $authPath;

header('Content-Type: application/json');

// Check if $conn is set
if (!isset($conn)) {
    error_log("DB connection not set");
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

// Get and validate POST values
$branch_id_raw = $_SESSION['branch_id'] ?? $_POST['branch_id'] ?? null;
$branch_id = $branch_id_raw !== null ? (int)$branch_id_raw : null;
$amount = (float)($_POST['amount'] ?? 0);
$details = $_POST['details'] ?? '';
$ca = (float)($_POST['ca'] ?? 0);
$category = $_POST['category'] ?? '';
$classification = $_POST['classification'] ?? '';
$remarks = $_POST['remarks'] ?? '';
$code = $_POST['code'] ?? '';

// Auto-set date and month_name
$date = date("Y-m-d");
$month_name = date("F");

// Basic validation
if ($branch_id === null || $amount <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Branch ID and a positive amount are required."
    ]);
    exit;
}

// Prepare and bind
$stmt = $conn->prepare("
    INSERT INTO expenses
    (branch_id, month_name, `date`, amount, details, ca, category, classification, remarks, code)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

if (!$stmt) {
    error_log("Prepare failed: " . $conn->error);
    echo json_encode([
        "success" => false,
        "error" => "Prepare failed: " . $conn->error
    ]);
    exit;
}

// Bind params
$stmt->bind_param(
    "issdsdssss",
    $branch_id,
    $month_name,
    $date,
    $amount,
    $details,
    $ca,
    $category,
    $classification,
    $remarks,
    $code
);

// Execute
if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "expense_id" => $stmt->insert_id
    ]);
} else {
    error_log("Execute failed: " . $stmt->error);
    echo json_encode([
        "success" => false,
        "error" => "Execute failed: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>