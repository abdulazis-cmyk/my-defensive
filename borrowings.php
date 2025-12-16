<?php
// borrowings.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

/*
ERD tables:

borrowings
  - borrow_id (PK)
  - book_id (FK -> book.book_id)
  - member_id (FK -> members.member_id)
  - staff_id (FK -> staff.staff_id)
  - borrow_date (date)
  - due_date (date)
  - return_status (tinyint(1)) 0 = Borrowed, 1 = Returned

book
  - book_id
  - title

members
  - member_id
  - full_name
*/

// status filter
$statusFilter = $_GET['status'] ?? 'all';

// base WHERE to hide returned by default
// only show active borrowings when "all" is selected
$whereParts = [];

if ($statusFilter === 'borrowed') {
    $whereParts[] = 'br.return_status = 0';
} elseif ($statusFilter === 'returned') {
    $whereParts[] = 'br.return_status = 1';
} elseif ($statusFilter === 'overdue') {
    $whereParts[] = 'br.return_status = 0 AND br.due_date < CURDATE()';
} else {
    // status = all → show only not yet returned
    $whereParts[] = 'br.return_status = 0';
}

$where = '';
if (!empty($whereParts)) {
    $where = 'WHERE ' . implode(' AND ', $whereParts);
}

// main query using ERD relations
$sql = "
    SELECT
        br.borrow_id,
        b.title                         AS book_title,
        m.full_name                     AS member_name,
        DATE_FORMAT(br.borrow_date,'%Y-%m-%d') AS borrow_date,
        DATE_FORMAT(br.due_date,'%Y-%m-%d')   AS due_date,
        br.return_status,
        CASE
            WHEN br.return_status = 1 THEN 'Returned'
            WHEN br.return_status = 0 AND br.due_date < CURDATE() THEN 'Overdue'
            ELSE 'Borrowed'
        END AS status_label
    FROM borrowings AS br
    JOIN book     AS b ON br.book_id   = b.book_id
    JOIN members  AS m ON br.member_id = m.member_id
    $where
    ORDER BY br.borrow_date DESC, br.borrow_id DESC
";

$result = mysqli_query($conn, $sql);
if (!$result) {
    die('Query error: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrowings &amp; Returns – LibraryDB</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        body {
            min-height: 100vh;
            /* BACKGROUND IMAGE – change filename if needed */
            background: #f5f7fb url('borrowings.jpg') no-repeat center center fixed;
            background-size: cover;
        }

        .topbar {
            background: #ffffff;
            padding: 12px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }

        .topbar-title {
            font-size: 16px;
            font-weight: 600;
            color: #111827;
        }

        .topbar a {
            font-size: 13px;
            color: #6366f1;
            text-decoration: none;
            font-weight: 500;
        }

        .topbar a:hover {
            text-decoration: underline;
        }

        .layout {
            display: flex;
            align-items: flex-start;
            padding: 28px;
            gap: 18px;
        }

        .back-column {
            width: 170px;
            display: flex;
            justify-content: flex-start;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 8px 14px;
            background: #eef2ff;
            color: #4f46e5;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.25);
            transition: background 0.15s ease, box-shadow 0.15s ease, transform 0.03s;
        }

        .btn-back:hover {
            background: #e0e7ff;
            box-shadow: 0 9px 22px rgba(79, 70, 229, 0.35);
        }

        .btn-back:active {
            transform: translateY(1px);
        }

        .btn-back-icon {
            font-size: 14px;
            line-height: 1;
        }

        .page {
            flex: 1;
            display: flex;
            justify-content: center;
        }

        .card {
            width: 1150px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.10);
            padding: 22px 24px 24px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
        }

        .card-header-left h1 {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }

        .card-header-left p {
            font-size: 12px;
            color: #6b7280;
            margin-top: 2px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-primary {
            border: none;
            border-radius: 8px;
            padding: 8px 13px;
            background: #6366f1;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(99, 102, 241, 0.55);
            transition: background 0.15s ease, box-shadow 0.15s ease, transform 0.03s;
        }

        .btn-primary:hover {
            background: #4f46e5;
            box-shadow: 0 14px 32px rgba(79, 70, 229, 0.65);
        }

        .btn-primary:active {
            transform: translateY(1px);
        }

        .filter-select {
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            padding: 7px 9px;
            font-size: 12px;
            color: #4b5563;
            background: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-top: 6px;
        }

        thead {
            background: #f9fafb;
        }

        th, td {
            padding: 9px 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            font-weight: 600;
            color: #4b5563;
            font-size: 12px;
        }

        tbody tr:hover {
            background: #f3f4ff;
        }

        .status-pill {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-borrowed {
            background: #eef2ff;
            color: #4f46e5;
        }

        .status-returned {
            background: #ecfdf3;
            color: #15803d;
        }

        .status-overdue {
            background: #fef2f2;
            color: #b91c1c;
        }

        .action-link {
            font-size: 12px;
            color: #6366f1;
            text-decoration: none;
        }

        .action-link:hover {
            text-decoration: underline;
        }

        .empty {
            font-size: 13px;
            color: #6b7280;
            padding: 16px 2px 4px;
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-title">LibraryDB – Staff Dashboard</div>
    <a href="logout.php">Log out</a>
</div>

<div class="layout">
    <div class="back-column">
        <button class="btn-back" type="button" onclick="location.href='staff_dashboard.php'">
            <span class="btn-back-icon">&#8592;</span>
            <span>Back to dashboard</span>
        </button>
    </div>

    <div class="page">
        <div class="card">
            <div class="card-header">
                <div class="card-header-left">
                    <h1>Borrowings &amp; Returns</h1>
                    <p>Track loaned books and their status</p>
                </div>
                <div class="header-actions">
                    <button class="btn-primary" type="button"
                            onclick="location.href='borrowing_add_form.php'">
                        New borrowing
                    </button>
                    <form method="get">
                        <select name="status" class="filter-select" onchange="this.form.submit()">
                            <option value="all"      <?php if ($statusFilter==='all')      echo 'selected'; ?>>Status: All (active)</option>
                            <option value="borrowed" <?php if ($statusFilter==='borrowed') echo 'selected'; ?>>Borrowed</option>
                            <option value="returned" <?php if ($statusFilter==='returned') echo 'selected'; ?>>Returned</option>
                            <option value="overdue"  <?php if ($statusFilter==='overdue')  echo 'selected'; ?>>Overdue</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <table>
                    <thead>
                    <tr>
                        <th style="width:10%;">Borrow ID</th>
                        <th style="width:28%;">Book title</th>
                        <th style="width:22%;">Member name</th>
                        <th style="width:15%;">Borrow date</th>
                        <th style="width:15%;">Due date</th>
                        <th style="width:10%;">Status</th>
                        <th style="width:10%;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>#<?php echo (int)$row['borrow_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['book_title']); ?></td>
                            <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['borrow_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                            <td>
                                <?php
                                $label = $row['status_label'];
                                $class = 'status-borrowed';
                                if ($label === 'Returned') {
                                    $class = 'status-returned';
                                } elseif ($label === 'Overdue') {
                                    $class = 'status-overdue';
                                }
                                ?>
                                <span class="status-pill <?php echo $class; ?>">
                                    <?php echo htmlspecialchars($label); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int)$row['return_status'] === 0): ?>
                                    <a class="action-link"
                                       href="return_confirm.php?id=<?php echo (int)$row['borrow_id']; ?>">
                                        Return
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty">No borrowings recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
