<?php
session_start();
require 'db_connector.php';

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($full_name === '' || $username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        // Simple duplicate check in users table
        $checkSql  = "SELECT user_id FROM users WHERE username = ? LIMIT 1";
        $checkStmt = mysqli_prepare($conn, $checkSql);
        if ($checkStmt) {
            mysqli_stmt_bind_param($checkStmt, "s", $username);
            mysqli_stmt_execute($checkStmt);
            $checkRes = mysqli_stmt_get_result($checkStmt);
            if (mysqli_fetch_assoc($checkRes)) {
                $error = 'That username is already taken.';
            }
        }

        if (!isset($error)) {
            // 1) Insert into staff table
            $staffSql  = "INSERT INTO staff (full_name, position, hire_date)
                          VALUES (?, 'Librarian', CURDATE())";
            $staffStmt = mysqli_prepare($conn, $staffSql);
            if ($staffStmt) {
                mysqli_stmt_bind_param($staffStmt, "s", $full_name);
                if (mysqli_stmt_execute($staffStmt)) {
                    $staff_id = mysqli_insert_id($conn);

                    // 2) Insert into users table linked to staff
                    $hash    = password_hash($password, PASSWORD_DEFAULT);
                    $userSql = "INSERT INTO users (username, password_hash, role, staff_id)
                                VALUES (?, ?, 'staff', ?)";
                    $userStmt = mysqli_prepare($conn, $userSql);
                    if ($userStmt) {
                        mysqli_stmt_bind_param($userStmt, "ssi", $username, $hash, $staff_id);
                        if (mysqli_stmt_execute($userStmt)) {
                            // Success: go back to login with success message
                            header('Location: login.php?success=' . urlencode('Account successfully registered.'));
                            exit;
                        }
                    }
                }
            }
            $error = 'Server error while creating staff account.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Staff Account</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f7fb;
        }

        .card {
            width: 420px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.12);
            padding: 30px 32px 26px;
            text-align: left;
        }

        .card h1 {
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 6px;
            color: #111827;
        }

        .card p.subtitle {
            font-size: 13px;
            color: #6b7280;
            text-align: center;
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 9px 11px;
            font-size: 13px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            background: #ffffff;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 1px rgba(99, 102, 241, 0.25);
        }

        .field {
            margin-bottom: 14px;
        }

        .btn-primary {
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 10px 0;
            background: #6366f1;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, box-shadow 0.15s ease;
            margin-top: 4px;
        }

        .btn-primary:hover {
            background: #4f46e5;
            box-shadow: 0 10px 22px rgba(79, 70, 229, 0.35);
        }

        .bottom-text {
            margin-top: 18px;
            font-size: 12px;
            text-align: center;
            color: #6b7280;
        }

        .bottom-text a {
            color: #6366f1;
            font-weight: 500;
            text-decoration: none;
        }

        .bottom-text a:hover {
            text-decoration: underline;
        }

        .error {
            margin-bottom: 12px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 12px;
        }
    </style>
</head>
<body>
<div class="card">
    <h1>Create staff account</h1>
    <p class="subtitle">Enter details for a new staff user</p>

    <?php if (!empty($error)): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="staff_register.php">
        <div class="field">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name"
                   value="<?php echo isset($full_name) ? htmlspecialchars($full_name) : ''; ?>" required>
        </div>

        <div class="field">
            <label for="username">Email / Username</label>
            <input type="text" id="username" name="username"
                   value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn-primary">Create staff account</button>
    </form>

    <p class="bottom-text">
        <a href="create_account.php">Back to account type</a>
    </p>
</div>
</body>
</html>
