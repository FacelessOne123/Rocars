<?php

session_start();


header('Content-Type: application/json');



require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/auditLog.php';

$user_id   = $_SESSION['user_id'] ?? 0;
$branch_id = $_SESSION['branch_id'] ?? 0;

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error','msg'=>'Invalid request method']);
    exit;
}

$expense_id    = isset($_POST['expense_id']) ? (int)$_POST['expense_id'] : 0;
$date          = $_POST['date'] ?? '';
$amount        = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.00; // Keep as float for 'd' binding
$ca            = isset($_POST['ca']) ? (float)$_POST['ca'] : 0.00;
$category      = $_POST['category'] ?? '';
$classification= $_POST['classification'] ?? '';
$remarks       = $_POST['remarks'] ?? '';
$code          = $_POST['code'] ?? '';

if(!$expense_id){
    echo json_encode(['status'=>'error','msg'=>'Expense ID missing']);
    exit;
}

// Fetch original
$stmt = $conn->prepare("SELECT * FROM expenses WHERE expense_id=? AND branch_id=?");
$stmt->bind_param("ii", $expense_id, $branch_id);
$stmt->execute();
$result = $stmt->get_result();
$old = $result->fetch_assoc();
$stmt->close();

if(!$old){
    echo json_encode(['status'=>'error','msg'=>'Expense not found']);
    exit;
}

// Update
$stmt = $conn->prepare("
    UPDATE expenses 
    SET date=?, amount=?, ca=?, category=?, classification=?, remarks=?, code=? 
    WHERE expense_id=? AND branch_id=?
");

$stmt->bind_param(
    "sddssssii",
    $date,
    $amount,
    $ca,
    $category,
    $classification,
    $remarks,
    $code,
    $expense_id,
    $branch_id
);

if($stmt->execute()){

    $changes = [];

    if($old['date'] != $date) $changes[] = "Date '{$old['date']}' → '$date'";
    if((float)$old['amount'] != $amount) $changes[] = "Amount {$old['amount']} → $amount";
    if((float)$old['ca'] != $ca) $changes[] = "CA {$old['ca']} → $ca";
    if($old['category'] != $category) $changes[] = "Category '{$old['category']}' → '$category'";
    if($old['classification'] != $classification) $changes[] = "Classification '{$old['classification']}' → '$classification'";
    if($old['remarks'] != $remarks) $changes[] = "Remarks '{$old['remarks']}' → '$remarks'";
    if($old['code'] != $code) $changes[] = "Code '{$old['code']}' → '$code'";

    if(!empty($changes)){
        $logMessage = "Updated expense ID $expense_id: " . implode(', ', $changes);
        auditLog($conn, $user_id, 'UPDATE', 'expenses', $expense_id, $logMessage);
    }

    echo json_encode(['status'=>'success','changes'=>$changes]);
} else {
    echo json_encode(['status'=>'error','msg'=>$conn->error]);
}
$stmt->close();