<?php
// return_confirm.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

/*
ERD:

borrowings
- borrow_id (PK)
- book_id (FK -> book.book_id)
- member_id (FK -> members.member_id)
- staff_id (FK -> staff.staff_id)
- borrow_date (date)
- due_date (date)
- return_status (tinyint(1)) 0 = Borrowed, 1 = Returned

fines
- fine_id (PK)
- borrow_id (FK -> borrowings.borrow_id)
- amount (decimal(10,2))
- paid_status (tinyint(1)) 0 = Unpaid, 1 = Paid
- payment_date (date, nullable)

book
- book_id
- title

members
- member_id
- full_name
*/

$borrow_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($borrow_id <= 0) {
    header('Location: borrowings.php');
    exit;
}

// Load borrowing + book + member
$sql = "
    SELECT
        br.borrow_id,
        br.book_id,
        br.member_id,
        br.borrow_date,
        br.due_date,
        br.return_status,
        b.title      AS book_title,
        m.full_name  AS member_name
    FROM borrowings AS br
    JOIN book     AS b ON br.book_id   = b.book_id
    JOIN members  AS m ON br.member_id = m.member_id
    WHERE br.borrow_id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die('Prepare failed: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, 'i', $borrow_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$borrow = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$borrow) {
    header('Location: borrowings.php');
    exit;
}

// Calculate overdue + fine amount (for display / insert)
$today      = new DateTime();
$dueDate    = new DateTime($borrow['due_date']);
$isOverdue  = $today > $dueDate;
$daysLate   = $isOverdue ? $dueDate->diff($today)->days : 0;
$finePerDay = 10; // adjust if your ERD uses different rule
$fineAmount = $isOverdue ? $daysLate * $finePerDay : 0;

// Handle POST confirm
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    mysqli_begin_transaction($conn);

    try {
        // 1) Mark borrowing as returned
        $sqlUpdateBorrow = "
            UPDATE borrowings
            SET return_status = 1
            WHERE borrow_id = ?
        ";
        $stmtUpd = mysqli_prepare($conn, $sqlUpdateBorrow);
        if (!$stmtUpd) {
            throw new Exception('Prepare failed (borrowings): ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmtUpd, 'i', $borrow_id);
        if (!mysqli_stmt_execute($stmtUpd)) {
            throw new Exception('Update failed (borrowings): ' . mysqli_error($conn));
        }
        mysqli_stmt_close($stmtUpd);

        // 2) If overdue, create a fine (unpaid)
        if ($isOverdue && $fineAmount > 0) {
            $sqlFine = "
                INSERT INTO fines (borrow_id, amount, paid_status, payment_date)
                VALUES (?, ?, 0, NULL)
            ";
            $stmtFine = mysqli_prepare($conn, $sqlFine);
            if (!$stmtFine) {
                throw new Exception('Prepare failed (fines): ' . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmtFine, 'id', $borrow_id, $fineAmount);
            if (!mysqli_stmt_execute($stmtFine)) {
                throw new Exception('Insert failed (fines): ' . mysqli_error($conn));
            }
            mysqli_stmt_close($stmtFine);
        }

        mysqli_commit($conn);

        // After confirm, go back to borrowings list
        header('Location: borrowings.php');
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm return – LibraryDB</title>
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f3f4f6;
        }
        .topbar {
            height: 56px;
            background: #111827;
            color: #f9fafb;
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
            width: 520px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, 0.18);
            padding: 26px 32px 26px;
            text-align: center;
        }
        h1 {
            margin: 0 0 4px;
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }
        .sub {
            margin: 0 0 18px;
            font-size: 12px;
            color: #6b7280;
        }
        .summary {
            text-align: left;
            font-size: 13px;
            color: #374151;
            margin-bottom: 14px;
        }
        .summary-row {
            margin-bottom: 4px;
        }
        .summary-row strong {
            font-weight: 600;
        }
        .overdue {
            font-size: 12px;
            margin-top: 8px;
            padding: 6px 10px;
            border-radius: 999px;
            display: inline-block;
        }
        .overdue-yes {
            background: #fef2f2;
            color: #b91c1c;
        }
        .overdue-no {
            background: #ecfdf3;
            color: #15803d;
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
            margin-top: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 12px;
            text-align: left;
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
        <h1>Return this book?</h1>
        <p class="sub">Confirm the return and create a fine if overdue.</p>

        <div class="summary">
            <div class="summary-row"><strong>Borrow ID:</strong> #<?php echo (int)$borrow['borrow_id']; ?></div>
            <div class="summary-row"><strong>Book:</strong> <?php echo htmlspecialchars($borrow['book_title']); ?></div>
            <div class="summary-row"><strong>Member:</strong> <?php echo htmlspecialchars($borrow['member_name']); ?></div>
            <div class="summary-row"><strong>Borrow date:</strong> <?php echo htmlspecialchars($borrow['borrow_date']); ?></div>
            <div class="summary-row"><strong>Due date:</strong> <?php echo htmlspecialchars($borrow['due_date']); ?></div>
            <?php if ($isOverdue): ?>
                <div class="summary-row"><strong>Days overdue:</strong> <?php echo (int)$daysLate; ?></div>
                <div class="summary-row"><strong>Fine amount:</strong> <?php echo number_format($fineAmount, 2); ?></div>
            <?php else: ?>
                <div class="summary-row"><strong>Fine amount:</strong> 0.00</div>
            <?php endif; ?>
        </div>

        <div class="overdue <?php echo $isOverdue ? 'overdue-yes' : 'overdue-no'; ?>">
            <?php echo $isOverdue ? 'This borrowing is overdue. A fine will be created.' : 'This borrowing is not overdue.'; ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="actions">
                <button type="button" class="btn-secondary"
                        onclick="window.location.href='borrowings.php'">
                    Cancel
                </button>
                <button type="submit" class="btn-primary">
                    Confirm return<?php echo $isOverdue ? ' &amp; create fine' : ''; ?>
                </button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
