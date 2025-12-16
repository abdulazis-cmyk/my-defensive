<?php
// member_dashboard.php
session_start();
require 'db_connector.php';

// 1) Guard: only members can access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'member') {
    header('Location: login.php?tab=member');
    exit;
}

$username = $_SESSION['username'] ?? '';
if ($username === '') {
    header('Location: login.php?tab=member&error=' . urlencode('Member session missing.'));
    exit;
}

/*
Database tables used:

members
- member_id (PK)
- username
- full_name
- address
- phone_number
- email
- date_joined

borrowings
- borrow_id (PK)
- book_id
- member_id
- staff_id
- borrow_date
- due_date
- return_status (0/1)

book
- book_id (PK)
- title

fines
- fine_id (PK)
- borrow_id
- amount
- paid_status (0/1)
- payment_date
*/

// 2) Load member by USERNAME (must match users.username set at login)
$sqlMember = "
    SELECT member_id, username, full_name, address, phone_number, email, date_joined
    FROM members
    WHERE username = ?
    LIMIT 1
";
$stmtMem = mysqli_prepare($conn, $sqlMember);
if (!$stmtMem) {
    die('Prepare failed (member): ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtMem, 's', $username);
mysqli_stmt_execute($stmtMem);
$resMem  = mysqli_stmt_get_result($stmtMem);
$member  = mysqli_fetch_assoc($resMem);
mysqli_stmt_close($stmtMem);

if (!$member) {
    header('Location: login.php?tab=member&error=' . urlencode('Member record not found for username: ' . $username));
    exit;
}

$memberId   = (int)$member['member_id'];
$memberName = $member['full_name'] !== '' ? $member['full_name'] : $member['username'];

// 3) Borrowings for this member
$sqlBorrow = "
    SELECT
        br.borrow_id,
        b.title AS book_title,
        DATE_FORMAT(br.borrow_date, '%Y-%m-%d') AS borrow_date,
        DATE_FORMAT(br.due_date,   '%Y-%m-%d') AS due_date,
        br.return_status,
        CASE
            WHEN br.return_status = 1 THEN 'Returned'
            WHEN br.return_status = 0 AND br.due_date < CURDATE() THEN 'Overdue'
            ELSE 'Borrowed'
        END AS status_label
    FROM borrowings AS br
    JOIN book       AS b ON br.book_id = b.book_id
    WHERE br.member_id = ?
    ORDER BY br.borrow_date DESC
";
$stmtBor = mysqli_prepare($conn, $sqlBorrow);
if (!$stmtBor) {
    die('Prepare failed (borrowings): ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtBor, 'i', $memberId);
mysqli_stmt_execute($stmtBor);
$borrowings = mysqli_stmt_get_result($stmtBor);
mysqli_stmt_close($stmtBor);

// 4) Fines for this member
$sqlFines = "
    SELECT
        f.fine_id,
        f.amount,
        f.paid_status,
        DATE_FORMAT(f.payment_date, '%Y-%m-%d') AS payment_date
    FROM fines AS f
    JOIN borrowings AS br ON f.borrow_id = br.borrow_id
    WHERE br.member_id = ?
    ORDER BY f.fine_id DESC
";
$stmtFine = mysqli_prepare($conn, $sqlFines);
if (!$stmtFine) {
    die('Prepare failed (fines): ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtFine, 'i', $memberId);
mysqli_stmt_execute($stmtFine);
$fines = mysqli_stmt_get_result($stmtFine);
mysqli_stmt_close($stmtFine);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member dashboard – LibraryDB</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont,
                         "Segoe UI", sans-serif;
        }
       body {
            min-height: 100vh;
            /* BACKGROUND IMAGE – change filename if needed */
            background: #f5f7fb url('eto.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .topbar {
            height: 56px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            box-shadow: 0 1px 4px rgba(15,23,42,0.08);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 18px;
            color: #111827;
        }
        .brand-icon {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            background: linear-gradient(135deg,#22c55e,#6366f1);
        }
        .topbar a {
            font-size: 13px;
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }
        .topbar a:hover { text-decoration: underline; }

        .page {
            display: flex;
            justify-content: center;
            padding: 32px 16px;
        }
        .card {
            width: 980px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 26px;
            box-shadow: 0 24px 70px rgba(15,23,42,0.18);
            padding: 28px 32px 30px;
        }
        .card-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 4px;
        }
        .card-header p {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 18px;
        }
        .layout {
            display: grid;
            grid-template-columns: 1.1fr 1.3fr;
            gap: 32px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 10px;
        }
        .profile-row {
            font-size: 14px;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .profile-row strong { font-weight: 600; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        thead { background: #f9fafb; }
        th, td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }
        th {
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
        }
        tbody tr:hover { background: #f3f4ff; }
        .pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            color: #ffffff;
        }
        .pill-borrowed { background: #2563eb; }
        .pill-overdue  { background: #dc2626; }
        .pill-returned { background: #16a34a; }
        .pill-unpaid   { background: #f97316; }
        .pill-paid     { background: #16a34a; }
        .fines-section { margin-top: 26px; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">
        <div class="brand-icon"></div>
        <span>LibraryDB</span>
    </div>
    <a href="logout.php">Log out</a>
</div>

<div class="page">
    <div class="card">
        <div class="card-header">
            <h1>Welcome, <?php echo htmlspecialchars($memberName); ?></h1>
            <p>Your library account overview</p>
        </div>

        <div class="layout">
            <!-- Profile column -->
            <div>
                <div class="section-title">Profile</div>
                <div class="profile-row">
                    <strong>Username:</strong>
                    <?php echo ' ' . htmlspecialchars($member['username']); ?>
                </div>
                <div class="profile-row">
                    <strong>Full name:</strong>
                    <?php echo ' ' . htmlspecialchars($member['full_name']); ?>
                </div>
                <div class="profile-row">
                    <strong>Email:</strong>
                    <?php echo ' ' . htmlspecialchars($member['email']); ?>
                </div>
                <div class="profile-row">
                    <strong>Phone number:</strong>
                    <?php echo ' ' . htmlspecialchars($member['phone_number']); ?>
                </div>
                <div class="profile-row" style="border-bottom:none;">
                    <strong>Address:</strong>
                    <?php echo ' ' . htmlspecialchars($member['address']); ?>
                </div>
            </div>

            <!-- Borrowings column -->
            <div>
                <div class="section-title">Current borrowings</div>
                <?php if (mysqli_num_rows($borrowings) > 0): ?>
                    <table>
                        <thead>
                        <tr>
                            <th>Book title</th>
                            <th>Borrow date</th>
                            <th>Due date</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = mysqli_fetch_assoc($borrowings)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['book_title']); ?></td>
                                <td><?php echo htmlspecialchars($row['borrow_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                                <td>
                                    <?php
                                    $label = $row['status_label'];
                                    $class = 'pill-borrowed';
                                    if ($label === 'Overdue') {
                                        $class = 'pill-overdue';
                                    } elseif ($label === 'Returned') {
                                        $class = 'pill-returned';
                                    }
                                    ?>
                                    <span class="pill <?php echo $class; ?>">
                                        <?php echo htmlspecialchars($label); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="font-size:13px;color:#6b7280;">You have no borrowings yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fines section -->
        <div class="fines-section">
            <div class="section-title">Fines</div>
            <?php if (mysqli_num_rows($fines) > 0): ?>
                <table>
                    <thead>
                    <tr>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment date</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($f = mysqli_fetch_assoc($fines)): ?>
                        <tr>
                            <td><?php echo number_format($f['amount'], 2); ?></td>
                            <td>
                                <?php if ((int)$f['paid_status'] === 1): ?>
                                    <span class="pill pill-paid">Paid</span>
                                <?php else: ?>
                                    <span class="pill pill-unpaid">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($f['payment_date'] ?? ''); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="font-size:13px;color:#6b7280;">You have no fines.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
