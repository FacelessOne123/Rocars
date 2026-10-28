<?php

require_once 'includes/config.php';
require_once 'includes/auth.php';

$branchId = $_SESSION['branch_id'] ?? null;
if ($branchId === null) {
    echo "<table><tr><td colspan='10' style='color: red; text-align: center;'>Security Error: User branch ID not found.</td></tr></table>";
    exit;
}

function refValues($arr) { 
    if (empty($arr)) return [];
    $refs = []; 
    foreach($arr as $key => $value) $refs[$key] = &$arr[$key]; 
    return $refs; 
}

$limit = 30;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

if ($fromDate !== '') {
    $fromDate = date('Y-m-d', strtotime($fromDate));
}
if ($toDate !== '') {
    $toDate = date('Y-m-d', strtotime($toDate));
}

$whereClauses = [];
$params = [];
$types = "";

// Enforce branch_id always
$whereClauses[] = "e.branch_id = ?";
$params[] = $branchId;
$types .= "i";

if (!empty($fromDate)) {
    $whereClauses[] = "`e`.`date` >= ?";
    $params[] = $fromDate;
    $types .= "s";
}

if (!empty($toDate)) {
    $whereClauses[] = "`e`.`date` <= ?";
    $params[] = $toDate;
    $types .= "s";
}

if ($search !== '') {
    $whereClauses[] = "(e.amount LIKE ? OR e.details LIKE ? OR e.ca LIKE ? 
    OR e.category LIKE ? OR e.classification LIKE ? OR e.remarks LIKE ? OR e.code LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like, $like]);
    $types .= "sssssss";
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$countQuery = "SELECT COUNT(*) FROM expenses e $whereSQL";
$stmtTotal = $conn->prepare($countQuery);

if (!empty($types)) {
    call_user_func_array([$stmtTotal, 'bind_param'], refValues(array_merge([$types], $params)));
}

$stmtTotal->execute();
$stmtTotal->bind_result($totalRows);
$stmtTotal->fetch();
$stmtTotal->close();

$totalPages = ceil($totalRows / $limit);

$sql = "SELECT e.*, b.branch_name
        FROM expenses e
        LEFT JOIN branches b ON e.branch_id = b.branch_id
        $whereSQL
        ORDER BY e.date DESC
        LIMIT ?, ?";

$params2 = array_merge($params, [$offset, $limit]);
$types2 = $types . "ii";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo "<table><tr><td colspan='10' style='color: red; text-align: center;'>SQL Prepare Error: " . $conn->error . "</td></tr></table>";
    exit;
}

call_user_func_array([$stmt, 'bind_param'], refValues(array_merge([$types2], $params2)));
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses</title>
    <link rel="stylesheet" href="assets/css/expenses.css">
</head>
<body>
    <div class="table-wrapper">
    <table>
        <tr>
            <th>Date</th>
            <th>Amount</th>
            <th>Details</th>
            <th>CA</th>
            <th>Receipt Status</th>
            <th>Classification</th>
            <th>Remarks</th>
            <th>Code</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows === 0): ?>
        <tr>
            <td colspan="10" style="text-align:center; padding:40px;">
                    <img 
                        src="images/noExpenses.png" 
                        alt="No Expenses found"
                        style="max-width:30%; height:auto; max-height:300px; display:block; margin:0 auto;"
                    >
                </td>
        </tr>
        <?php endif; ?>

        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['date']) ?></td>
            <td>₱<?= number_format(htmlspecialchars($row['amount']), 2) ?></td>
            <td><?= htmlspecialchars($row['details']) ?></td>
            <td>₱<?= number_format(htmlspecialchars($row['ca']), 2) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= htmlspecialchars($row['classification']) ?></td>
            <td><?= htmlspecialchars($row['remarks']) ?></td>
            <td><?= htmlspecialchars($row['code']) ?></td>
            <td>
                <button class="editBtn" data-id="<?= $row['expense_id'] ?>">✏️</button>
                <button class="delete-btn" data-id="<?= $row['expense_id'] ?>">🗑️</button>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
        </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <button class="page-btn" data-page="<?= $page - 1 ?>">Prev</button>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <button class="page-btn <?= $i == $page ? 'active' : '' ?>" data-page="<?= $i ?>"><?= $i ?></button>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <button class="page-btn" data-page="<?= $page + 1 ?>">Next</button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php $stmt->close(); ?>
</body>
</html>