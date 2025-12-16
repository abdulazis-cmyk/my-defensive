<?php
// member_edit_form.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($member_id <= 0) {
    header('Location: members.php');
    exit;
}

/*
ERD: members(member_id, full_name, address, phone_number, email, date_joined)
*/

$sql = "
    SELECT member_id, full_name, address, phone_number, email, date_joined
    FROM members
    WHERE member_id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die('Prepare failed: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, 'i', $member_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$member = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$member) {
    header('Location: members.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Member – LibraryDB</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body { min-height: 100vh; background: #f5f7fb; }
        .topbar {
            background: #ffffff; padding: 12px 28px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 1px 4px rgba(15,23,42,0.08);
        }
        .topbar-title { font-size: 16px; font-weight: 600; color: #111827; }
        .topbar a { font-size: 13px; color: #6366f1; text-decoration: none; font-weight: 500; }
        .topbar a:hover { text-decoration: underline; }

        .page { padding: 40px 16px; display: flex; justify-content: center; }
        .card {
            width: 520px; max-width: 100%; background: #ffffff; border-radius: 22px;
            box-shadow: 0 22px 60px rgba(15,23,42,0.18);
            padding: 26px 32px 26px; text-align: center;
        }
        .card h1 { font-size: 20px; font-weight: 700; color: #111827; margin-bottom: 3px; }
        .card p.sub { font-size: 12px; color: #6b7280; margin-bottom: 20px; }

        .field { text-align: left; margin-bottom: 10px; }
        .field label { display: block; font-size: 12px; color: #4b5563; margin-bottom: 4px; }
        .field input {
            width: 100%; border-radius: 8px; border: 1px solid #e5e7eb;
            padding: 8px 10px; font-size: 13px; outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .field input:focus {
            border-color: #6366f1; box-shadow: 0 0 0 1px rgba(99,102,241,0.35);
        }

        .btn-primary {
            width: 100%; border-radius: 9px; border: none; margin-top: 14px;
            padding: 9px 0; font-size: 13px; font-weight: 600;
            background: #6366f1; color: #ffffff; cursor: pointer;
            box-shadow: 0 14px 32px rgba(99,102,241,0.55);
            transition: background 0.15s, box-shadow 0.15s, transform 0.03s;
        }
        .btn-primary:hover {
            background: #4f46e5; box-shadow: 0 18px 40px rgba(79,70,229,0.65);
        }
        .btn-primary:active {
            transform: translateY(1px); box-shadow: 0 10px 24px rgba(79,70,229,0.55);
        }
        .back-link {
            display: inline-block; margin-top: 10px; font-size: 12px;
            color: #6b7280; text-decoration: none;
        }
        .back-link span { color: #6366f1; font-weight: 500; }
        .back-link:hover span { text-decoration: underline; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-title">LibraryDB – Staff Dashboard</div>
    <a href="logout.php">Log out</a>
</div>

<div class="page">
    <div class="card">
        <h1>Edit member</h1>
        <p class="sub">Update details for this library member</p>

        <form action="member_update.php" method="post">
            <input type="hidden" name="member_id" value="<?php echo (int)$member['member_id']; ?>">

            <div class="field">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?php echo htmlspecialchars($member['full_name']); ?>" required>
            </div>

            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email"
                       value="<?php echo htmlspecialchars($member['email']); ?>" required>
            </div>

            <div class="field">
                <label for="phone_number">Contact number</label>
                <input type="text" id="phone_number" name="phone_number"
                       value="<?php echo htmlspecialchars($member['phone_number']); ?>" required>
            </div>

            <div class="field">
                <label for="address">Address</label>
                <input type="text" id="address" name="address"
                       value="<?php echo htmlspecialchars($member['address']); ?>" required>
            </div>

            <div class="field">
                <label for="date_joined">Date joined</label>
                <input type="date" id="date_joined" name="date_joined"
                       value="<?php echo htmlspecialchars($member['date_joined']); ?>" required>
            </div>

            <button type="submit" class="btn-primary">Save changes</button>
        </form>

        <a href="members.php" class="back-link">Back to <span>members list</span></a>
    </div>
</div>
</body>
</html>
