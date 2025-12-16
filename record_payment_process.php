<?php
// record_payment.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

/*
ERD: fines + borrowings + members

fines
- fine_id (PK, int)
- borrow_id (FK -> borrowings.borrow_id)
- amount (decimal(10,2))
- paid_status (tinyint(1))  -- 0 = Unpaid, 1 = Paid in full, 2 = Partially paid
- payment_date (date, nullable)
- amount_paid (decimal(10,2), nullable)

borrowings
- borrow_id (PK, int)
- member_id (FK -> members.member_id)
- ...

members
- member_id (PK, int)
- full_name (varchar)
*/

$fineId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($fineId <= 0) {
    header('Location: fines.php');
    exit;
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amountPaid = isset($_POST['amount_paid']) ? (float)$_POST['amount_paid'] : 0;
    $paymentDate = $_POST['payment_date'] ?? '';
    $paymentStatus = $_POST['payment_status'] ?? 'full';

    // Basic validation
    if ($amountPaid <= 0 || $paymentDate === '') {
        $error = 'Please enter a valid payment amount and date.';
    } else {
        // Load original fine amount to decide status
        $sqlFine = "SELECT amount FROM fines WHERE fine_id = ?";
        $stmtFine = mysqli_prepare($conn, $sqlFine);
        if (!$stmtFine) {
            die('Prepare failed: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmtFine, 'i', $fineId);
        mysqli_stmt_execute($stmtFine);
        $resultFine = mysqli_stmt_get_result($stmtFine);
        $fineRow = mysqli_fetch_assoc($resultFine);
        mysqli_stmt_close($stmtFine);

        if (!$fineRow) {
            // Fine not found
            header('Location: fines.php');
            exit;
        }

        $fineAmount = (float)$fineRow['amount'];

        // Determine paid_status based on dropdown + amounts
        // payment_status select: "full" or "partial"
        if ($paymentStatus === 'full' || $amountPaid >= $fineAmount) {
            $paidStatus = 1; // Paid in full
            $amountPaidFinal = $fineAmount; // cap at full
        } else {
            $paidStatus = 2; // Partially paid
            $amountPaidFinal = $amountPaid;
        }

        $sqlUpdate = "
            UPDATE fines
            SET amount_paid = ?,
                payment_date = ?,
                paid_status  = ?
            WHERE fine_id = ?
        ";
        $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
        if (!$stmtUpdate) {
            die('Prepare failed: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param(
            $stmtUpdate,
            'dsii',
            $amountPaidFinal,
            $paymentDate,
            $paidStatus,
            $fineId
        );
        mysqli_stmt_execute($stmtUpdate);
        mysqli_stmt_close($stmtUpdate);

        // After saving, go back to fines list
        header('Location: fines.php');
        exit;
    }
}

// Load fine + member info for display (GET or after error)
$sql = "
    SELECT 
        f.fine_id,
        f.amount,
        f.amount_paid,
        f.payment_date,
        f.paid_status,
        b.borrow_id,
        m.full_name
    FROM fines AS f
    JOIN borrowings AS b ON f.borrow_id = b.borrow_id
    JOIN members   AS m ON b.member_id = m.member_id
    WHERE f.fine_id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die('Prepare failed: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, 'i', $fineId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$fine = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$fine) {
    header('Location: fines.php');
    exit;
}

// Defaults for form fields
$fineAmount   = $fine['amount'];
$currentPaid  = $fine['amount_paid'] ?? 0;
$today        = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Record fine payment</title>
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f3f4f6;
        }
        .topbar {
            height: 56px;
            background: #111827;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            font-size: 14px;
        }
        .topbar a {
            color: #e5e7eb;
            text-decoration: none;
            font-size: 13px;
        }
        .page {
            min-height: calc(100vh - 56px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }
        .card {
            width: 480px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, 0.18);
            padding: 26px 32px 26px;
        }
        h1 {
            margin: 0 0 4px;
            font-size: 18px;
            font-weight: 700;
            text-align: center;
            color: #111827;
        }
        .sub {
            margin: 0 0 18px;
            font-size: 12px;
            text-align: center;
            color: #6b7280;
        }
        .meta {
            font-size: 12px;
            margin-bottom: 16px;
            color: #4b5563;
        }
        .meta strong {
            font-weight: 600;
        }
        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 4px;
        }
        input[type="text"],
        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px 10px;
            font-size: 13px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            outline: none;
            box-sizing: border-box;
        }
        input[readonly] {
            background: #f9fafb;
            color: #6b7280;
        }
        .field {
            margin-bottom: 12px;
        }
        .hint {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .actions {
            margin-top: 18px;
            display: flex;
            gap: 10px;
        }
        .btn-primary,
        .btn-secondary {
            flex: 1;
            padding: 10px 0;
            border-radius: 999px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: linear-gradient(90deg, #6366f1, #8b5cf6);
            color: #f9fafb;
        }
        .btn-secondary {
            background: transparent;
            color: #4b5563;
        }
        .error {
            margin-bottom: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 12px;
        }
        .back-link {
            margin-top: 10px;
            text-align: center;
            font-size: 11px;
        }
        .back-link a {
            color: #6b7280;
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="topbar">
    <div>LibraryDB – Staff Dashboard</div>
    <a href="logout.php">Log out</a>
</div>

<div class="page">
    <div class="card">
        <h1>Record fine payment</h1>
        <p class="sub">Update member fine status</p>

        <div class="meta">
            <div><strong>Member:</strong> <?php echo htmlspecialchars($fine['full_name']); ?></div>
            <div><strong>Borrow ID:</strong> #<?php echo (int)$fine['borrow_id']; ?></div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="field">
                <label>Fine amount</label>
                <input type="text" value="<?php echo number_format($fineAmount, 2); ?>" readonly>
            </div>

            <div class="field">
                <label>Amount paid</label>
                <input type="number" step="0.01" name="amount_paid"
                       value="<?php echo $currentPaid > 0 ? htmlspecialchars($currentPaid) : htmlspecialchars($fineAmount); ?>">
                <div class="hint">Enter the amount received from the member.</div>
            </div>

            <div class="field">
                <label>Payment date</label>
                <input type="date" name="payment_date" value="<?php echo htmlspecialchars($today); ?>">
            </div>

            <div class="field">
                <label>Payment status</label>
                <select name="payment_status">
                    <option value="full" <?php echo ($fine['paid_status'] == 1 ? 'selected' : ''); ?>>Paid in full</option>
                    <option value="partial" <?php echo ($fine['paid_status'] == 2 ? 'selected' : ''); ?>>Partially paid</option>
                </select>
            </div>

            <div class="actions">
                <button type="button" class="btn-secondary"
                        onclick="window.location.href='fines.php'">
                    Back to fines list
                </button>
                <button type="submit" class="btn-primary">
                    Save payment
                </button>
            </div>
        </form>

        <div class="back-link">
            <a href="fines.php">Back to fines list</a>
        </div>
    </div>
</div>
</body>
</html>
