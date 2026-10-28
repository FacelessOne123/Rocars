<?php
header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/auditLog.php';

try {
    // 1. Collect Data from AJAX
    $si_number       = !empty($_POST['si_number']) ? $_POST['si_number'] : 'N/A';
    $mech_id         = !empty($_POST['mechanic_id']) ? (int)$_POST['mechanic_id'] : null;
    $category        = $_POST['cat_name'] ?? '';
    $quantity        = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $item_name       = $_POST['item_name'] ?? 'Service';
    $customer_name   = $_POST['customer_name'] ?? '';
    $vehicle         = $_POST['vehicle'] ?? '';
    $plate_no        = $_POST['plate_number'] ?? ''; 
    $odometer        = $_POST['odometer'] ?? '';
    $cp_number       = $_POST['cp_number'] ?? '';
    $total_amount    = isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : 0.00;
    $total_cost      = isset($_POST['total_cost']) ? (float)$_POST['total_cost'] : 0.00;
    $gross_profit    = $total_amount - $total_cost;
    $remarks         = $_POST['remarks'] ?? '';
    $discrepancy     = $_POST['discrepancy'] ?? '';
    $front_incentive = isset($_POST['front_incentive']) ? (float)$_POST['front_incentive'] : 0.00;
    $skill_incentive = isset($_POST['skill_incentive']) ? (float)$_POST['skill_incentive'] : 0.00;
    $branch_id       = $_SESSION['branch_id'] ?? 0;
    $payment_method  = !empty($_POST['payment_method']) ? $_POST['payment_method'] : 'Cash';
    $description     = $_POST['description'] ?? '';

    // 2. SQL Query - Using CURDATE() for the 'date' column
    $sql = "INSERT INTO sales 
            (si_number, date, mechanic_id, category, quantity, item_name, customer_name, vehicle, plate_no, odometer, cp_number, total_amount, total_cost, gross_profit, remarks, discrepancy, front_incentive, skill_incentive, branch_id, payment_method, description) 
            VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    // 3. Bind Parameters (20 variables total)
    // Types: s=string, i=int, d=double
    $types = "sisississsdddssddiss"; 
    
    $stmt->bind_param($types, 
        $si_number,       // s
        $mech_id,         // i
        $category,        // s
        $quantity,        // i
        $item_name,       // s
        $customer_name,   // s
        $vehicle,         // s
        $plate_no,        // s
        $odometer,        // s
        $cp_number,       // s
        $total_amount,    // d
        $total_cost,      // d
        $gross_profit,    // d
        $remarks,         // s
        $discrepancy,     // s
        $front_incentive, // d
        $skill_incentive, // d
        $branch_id,       // i
        $payment_method,  // s
        $description      // s
    );

    if($stmt->execute()){
        echo json_encode(['success' => true, 'message' => 'Service Entry Successfully!']);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}