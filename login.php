<?php
// login.php
session_start();
$error   = $_GET['error']   ?? '';
$success = $_GET['success'] ?? '';
$tab     = $_GET['tab']     ?? 'staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign In – LibraryDB</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body {
            min-height: 100vh;
            /* Background image – change filename if needed */
            background: #e5edf7 url('logins.jpg') no-repeat center center fixed;
            background-size: cover;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card {
            width: 380px;
            background: rgba(255,255,255,0.96);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(15,23,42,.22);
            padding: 24px 30px 28px;
        }
        .card-top-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }
        h1 {
            font-size: 22px;
            font-weight: 800;
            color: #111827;
        }
        .back-link {
            font-size: 11px;
            color: #4f46e5;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .subtitle {
            text-align: center;
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 14px;
        }
        .tabs {
            display: flex;
            margin-bottom: 16px;
            background: #eef2ff;
            border-radius: 999px;
            padding: 3px;
        }
        .tab {
            flex: 1;
            text-align: center;
            font-size: 12px;
            padding: 6px 0;
            cursor: pointer;
            border-radius: 999px;
            text-decoration: none;
        }
        .tab-active {
            background: #4f46e5;
            color: #fff;
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(79,70,229,.5);
        }
        .tab-inactive {
            color: #4b5563;
        }
        .error {
            background: #fee2e2;
            color: #b91c1c;
            font-size: 11px;
            padding: 6px 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            text-align: center;
        }
        .success {
            background: #dcfce7;
            color: #166534;
            font-size: 11px;
            padding: 6px 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            text-align: center;
        }
        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 4px;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 8px 10px;
            border-radius: 9px;
            border: 1px solid #d1d5db;
            font-size: 13px;
            margin-bottom: 10px;
        }
        input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 1px #4f46e5;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            color: #6b7280;
            margin-bottom: 12px;
        }
        .btn-primary {
            width: 100%;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 9px 0;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary:hover {
            background: #4338ca;
        }
        .bottom {
            margin-top: 10px;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
        .bottom a {
            color: #4f46e5;
            text-decoration: none;
            font-weight: 500;
        }
        .bottom a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="card-top-row">
        <h1>Sign In</h1>
        <!-- New back-to-index link -->
        <a href="index.php" class="back-link">← Back</a>
    </div>
    <div class="subtitle">Sign in to LibraryDB as staff or member.</div>

    <?php if ($error !== ''): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="tabs">
        <a href="?tab=staff"
           class="tab <?php echo $tab === 'staff' ? 'tab-active' : 'tab-inactive'; ?>">
            Staff login
        </a>
        <a href="?tab=member"
           class="tab <?php echo $tab === 'member' ? 'tab-active' : 'tab-inactive'; ?>">
            Member login
        </a>
    </div>

    <form action="login_process.php" method="post">
        <input type="hidden" name="login_type"
               value="<?php echo $tab === 'member' ? 'member' : 'staff'; ?>">

        <label for="username">Email / Username</label>
        <input type="text" id="username" name="username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <div class="row">
            <span>
                <input type="checkbox" id="remember">
                <label for="remember" style="display:inline;font-weight:400;">Remember me</label>
            </span>
            <a href="#" style="font-size:11px; text-decoration:none; color:#4f46e5;">
                Forgot password?
            </a>
        </div>

        <button type="submit" class="btn-primary">Sign In</button>
    </form>

    <div class="bottom">
        Don't have an account? <a href="member_register.php">Create one</a>
    </div>
</div>
</body>
</html>
