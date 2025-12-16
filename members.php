<?php
// members.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

/*
ERD: members
- member_id (PK, int)
- full_name (varchar)
- address (varchar)
- phone_number (varchar)
- email (varchar)
- date_joined (date)
*/

$sql = "
    SELECT member_id, full_name, address, phone_number, email, date_joined
    FROM members
    ORDER BY member_id ASC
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
    <title>Members – LibraryDB</title>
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
            background: #f5f7fb url('members.jpg') no-repeat center center fixed;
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
        .actions {
            display: flex;
            gap: 8px;
        }
        .action-link {
            font-size: 12px;
            color: #6366f1;
            text-decoration: none;
            font-weight: 500;
        }
        .action-link:hover {
            text-decoration: underline;
        }
        .action-delete {
            color: #dc2626;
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
                    <h1>Members</h1>
                    <p>Manage registered library members</p>
                </div>
                <!-- Add new member button removed as requested -->
            </div>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <table>
                    <thead>
                    <tr>
                        <th style="width:8%;">ID</th>
                        <th style="width:22%;">Name</th>
                        <th style="width:26%;">Address</th>
                        <th style="width:16%;">Phone</th>
                        <th style="width:18%;">Email</th>
                        <th style="width:10%;">Joined</th>
                        <th style="width:10%;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>#<?php echo (int)$row['member_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['address']); ?></td>
                            <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['date_joined']); ?></td>
                            <td>
                                <div class="actions">
                                    <a class="action-link"
                                       href="member_edit_form.php?id=<?php echo (int)$row['member_id']; ?>">
                                        Edit
                                    </a>
                                    <a class="action-link action-delete"
                                       href="member_delete.php?id=<?php echo (int)$row['member_id']; ?>"
                                       onclick="return confirm('Delete this member?');">
                                        Remove
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty">No members recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
