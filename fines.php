<?php
// fines.php  (staff view)
session_start();
require 'db_connector.php';

// Require staff login
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff') {
    header('Location: login.php?tab=staff');
    exit;
}

// Handle record payment action
if (isset($_GET['action'], $_GET['fine_id']) && $_GET['action'] === 'pay') {
    $fineId = (int)$_GET['fine_id'];

    $sqlPay = "
        UPDATE fines
        SET paid_status = 1,
            payment_date = CURDATE()
        WHERE fine_id = ?
        LIMIT 1
    ";
    $stmtPay = mysqli_prepare($conn, $sqlPay);
    if ($stmtPay) {
        mysqli_stmt_bind_param($stmtPay, 'i', $fineId);
        mysqli_stmt_execute($stmtPay);
        mysqli_stmt_close($stmtPay);
    }

    // Redirect to avoid resubmission
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : 'unpaid';
    header('Location: fines.php?status=' . urlencode($statusFilter));
    exit;
}

// Filtering: unpaid by default
$status = $_GET['status'] ?? 'unpaid'; // 'unpaid' or 'all'
$whereClause = "WHERE 1=1";

if ($status === 'unpaid') {
    $whereClause .= " AND f.paid_status = 0";
}

// Load fines with member name
$sqlFines = "
    SELECT
        f.fine_id,
        f.borrow_id,
        f.amount,
        f.paid_status,
        DATE_FORMAT(f.payment_date, '%Y-%m-%d') AS payment_date,
        m.full_name AS member_name
    FROM fines AS f
    JOIN borrowings AS br ON f.borrow_id = br.borrow_id
    JOIN members    AS m  ON br.member_id = m.member_id
    $whereClause
    ORDER BY f.fine_id DESC
";
$result = mysqli_query($conn, $sqlFines);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fines – LibraryDB Staff Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            min-height: 100vh;
            /* BACKGROUND IMAGE – change filename if needed */
            background: #f5f7fb url('fines.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .topbar {
            height: 56px; background: #ffffff;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px; box-shadow: 0 1px 4px rgba(15,23,42,0.08);
        }
        .brand {
            display: flex; align-items: center; gap: 8px;
            font-weight: 700; font-size: 18px; color: #111827;
        }
        .brand-icon {
            width: 16px; height: 16px; border-radius: 4px;
            background: linear-gradient(135deg, #22c55e, #6366f1);
        }
        .topbar a { font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 500; }
        .topbar a:hover { text-decoration: underline; }

        .page { display: flex; justify-content: center; padding: 24px 16px; }
        .card {
            width: 980px; max-width: 100%; background: #ffffff;
            border-radius: 26px; box-shadow: 0 24px 70px rgba(15,23,42,0.18);
            padding: 22px 28px 26px;
        }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 12px;
        }
        .card-header-left h1 {
            font-size: 20px; font-weight: 800; color: #111827;
        }
        .card-header-left p {
            font-size: 13px; color: #6b7280;
        }
        .btn-small {
            padding: 7px 12px; border-radius: 999px; border: 0;
            background: #e5e7eb; font-size: 12px; cursor: pointer;
        }
        .btn-small-primary {
            background: #6366f1; color: #fff; font-weight: 500;
        }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead { background: #f9fafb; }
        th, td {
            padding: 8px 10px; border-bottom: 1px solid #e5e7eb; text-align: left;
        }
        th { font-size: 12px; font-weight: 600; color: #4b5563; }
        tbody tr:hover { background: #f3f4ff; }
        .pill {
            display: inline-block; padding: 3px 9px; border-radius: 999px;
            font-size: 11px; font-weight: 600; color: #ffffff;
        }
        .pill-unpaid { background: #f97316; }
        .pill-paid   { background: #16a34a; }
        .action-link {
            font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 500;
        }
        .action-link:hover { text-decoration: underline; }
        .toolbar {
            display: flex; gap: 8px; align-items: center;
        }
        .select-filter {
            border-radius: 999px; border: 1px solid #d1d5db;
            font-size: 12px; padding: 6px 9px; background: #fff;
        }
        .back-button {
            position: absolute; left: 24px; top: 72px;
            padding: 7px 12px; border-radius: 999px; border: 0;
            background: #e5e7eb; font-size: 12px; cursor: pointer;
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">
        <div class="brand-icon"></div>
        <span>LibraryDB – Staff Dashboard</span>
    </div>
    <a href="logout.php">Log out</a>
</div>

<button class="back-button" onclick="window.location.href='staff_dashboard.php'">
    ← Back to dashboard
</button>

<div class="page">
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <h1>Fines</h1>
                <p>Review unpaid and cleared fines</p>
            </div>
            <div class="toolbar">
                <button class="btn-small" onclick="location.reload()">Refresh</button>
                <form method="get">
                    <select name="status" class="select-filter" onchange="this.form.submit()">
                        <option value="unpaid" <?php echo $status === 'unpaid' ? 'selected' : ''; ?>>
                            Status: Unpaid only
                        </option>
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>
                            Status: All
                        </option>
                    </select>
                </form>
            </div>
        </div>

        <table>
            <thead>
            <tr>
                <th>Fine ID</th>
                <th>Borrow ID</th>
                <th>Member name</th>
                <th>Amount</th>
                <th>Payment date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>#<?php echo htmlspecialchars($row['fine_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['borrow_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                        <td><?php echo number_format($row['amount'], 2); ?></td>
                        <td><?php echo $row['payment_date'] ?: '—'; ?></td>
                        <td>
                            <?php if ((int)$row['paid_status'] === 1): ?>
                                <span class="pill pill-paid">Paid</span>
                            <?php else: ?>
                                <span class="pill pill-unpaid">Unpaid</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$row['paid_status'] === 0): ?>
                                <!-- When status=unpaid, the row will disappear after marking paid -->
                                <a class="action-link"
                                   href="fines.php?action=pay&fine_id=<?php echo (int)$row['fine_id']; ?>&status=<?php echo urlencode($status); ?>"
                                   onclick="return confirm('Mark this fine as paid?');">
                                    Record payment
                                </a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="font-size:13px;color:#6b7280;">No fines found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
