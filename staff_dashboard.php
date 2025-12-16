<?php
// staff_dashboard.php
session_start();
require 'db_connector.php';

// Require staff login
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff') {
    header('Location: login.php?tab=staff');
    exit;
}

$staffUsername = $_SESSION['username'] ?? '';
$today = date('Y-m-d');

// 1) Books due today (not returned)
$sqlDueToday = "
    SELECT COUNT(*) AS cnt
    FROM borrowings
    WHERE due_date = ?
      AND return_status = 0
";
$stmtDue = mysqli_prepare($conn, $sqlDueToday);
mysqli_stmt_bind_param($stmtDue, 's', $today);
mysqli_stmt_execute($stmtDue);
$resDue = mysqli_stmt_get_result($stmtDue);
$rowDue = mysqli_fetch_assoc($resDue);
$booksDueToday = (int)($rowDue['cnt'] ?? 0);
mysqli_stmt_close($stmtDue);

// 2) Overdue books (due date before today and not returned)
$sqlOverdue = "
    SELECT COUNT(*) AS cnt
    FROM borrowings
    WHERE due_date < ?
      AND return_status = 0
";
$stmtOver = mysqli_prepare($conn, $sqlOverdue);
mysqli_stmt_bind_param($stmtOver, 's', $today);
mysqli_stmt_execute($stmtOver);
$resOver = mysqli_stmt_get_result($stmtOver);
$rowOver = mysqli_fetch_assoc($resOver);
$booksOverdue = (int)($rowOver['cnt'] ?? 0);
mysqli_stmt_close($stmtOver);

// 3) New members joined today
$sqlNewMembers = "
    SELECT COUNT(*) AS cnt
    FROM members
    WHERE date_joined = ?
";
$stmtMem = mysqli_prepare($conn, $sqlNewMembers);
mysqli_stmt_bind_param($stmtMem, 's', $today);
mysqli_stmt_execute($stmtMem);
$resMem = mysqli_stmt_get_result($stmtMem);
$rowMem = mysqli_fetch_assoc($resMem);
$newMembersToday = (int)($rowMem['cnt'] ?? 0);
mysqli_stmt_close($stmtMem);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LibraryDB – Staff Dashboard</title>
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
            background: #f5f7fb url('staff.jpg') no-repeat center center fixed;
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
            padding: 26px 32px 30px;
        }
        .header-title {
            font-size: 20px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 4px;
        }
        .header-sub {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 20px;
        }
        .layout {
            display: grid;
            grid-template-columns: 1.1fr 1.1fr;
            gap: 28px;
        }
        .menu-column { display: flex; flex-direction: column; gap: 10px; }
        .menu-tile {
            background: #f9fafb;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(15,23,42,0.08);
            cursor: pointer;
            transition: transform 0.08s ease, box-shadow 0.08s ease,
                        background 0.08s ease;
        }
        .menu-tile:hover {
            background: #eef2ff;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(79,70,229,0.18);
        }
        .tile-title {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 2px;
        }
        .tile-sub {
            font-size: 12px;
            color: #6b7280;
        }

        .today-card {
            background: #f9fafb;
            border-radius: 14px;
            padding: 14px 18px 14px;
            box-shadow: 0 1px 3px rgba(15,23,42,0.08);
        }
        .today-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .today-title {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }
        .today-date {
            font-size: 12px;
            color: #6b7280;
        }
        .today-list {
            list-style: none;
            font-size: 13px;
            color: #374151;
        }
        .today-list li {
            padding: 5px 0;
        }
        .pill-count {
            display: inline-block;
            min-width: 20px;
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            color: #ffffff;
            margin-right: 6px;
        }
        .pill-blue { background: #2563eb; }
        .pill-red  { background: #dc2626; }
        .pill-green{ background: #16a34a; }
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

<div class="page">
    <div class="card">
        <div class="header-title">
            Welcome, <?php echo htmlspecialchars($staffUsername); ?>!
        </div>
        <div class="header-sub">
            Staff control panel · user: <?php echo htmlspecialchars($staffUsername); ?>
        </div>

        <div class="layout">
            <!-- Left: main menu tiles -->
            <div class="menu-column">
                <div class="menu-tile" onclick="window.location.href='books.php'">
                    <div class="tile-title">Books</div>
                    <div class="tile-sub">Add, edit, or remove books</div>
                </div>

                <div class="menu-tile" onclick="window.location.href='members.php'">
                    <div class="tile-title">Members</div>
                    <div class="tile-sub">View and manage library members</div>
                </div>

                <div class="menu-tile" onclick="window.location.href='borrowings.php'">
                    <div class="tile-title">Borrowings &amp; Returns</div>
                    <div class="tile-sub">Track loaned books and their status</div>
                </div>

                <div class="menu-tile" onclick="window.location.href='fines.php'">
                    <div class="tile-title">Fines</div>
                    <div class="tile-sub">Review unpaid and cleared fines</div>
                </div>
            </div>

            <!-- Right: Today summary panel -->
            <div>
                <div class="today-card">
                    <div class="today-header">
                        <div class="today-title">Today</div>
                        <div class="today-date">
                            <?php echo htmlspecialchars($today); ?>
                        </div>
                    </div>
                    <ul class="today-list">
                        <li>
                            <span class="pill-count pill-blue">
                                <?php echo $booksDueToday; ?>
                            </span>
                            book(s) due today
                        </li>
                        <li>
                            <span class="pill-count pill-red">
                                <?php echo $booksOverdue; ?>
                            </span>
                            overdue book(s) to review
                        </li>
                        <li>
                            <span class="pill-count pill-green">
                                <?php echo $newMembersToday; ?>
                            </span>
                            new member(s) joined
                        </li>
                    </ul>
                </div>
            </div>
        </div> <!-- /layout -->
    </div>
</div>
</body>
</html>
