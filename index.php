<?php
// index.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome – LibraryDB</title>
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
            /* Background image */
            background: #e5edf7ff url('library (2).jpg') no-repeat center center fixed;
            background-size: cover;

            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            width: 420px;
            max-width: 100%;
            background: rgba(255,255,255,0.96); /* slightly transparent over image */
            border-radius: 26px;
            box-shadow: 0 24px 70px rgba(15,23,42,0.35);
            padding: 28px 32px 30px;
            text-align: center;
        }
        .logo-mark {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            margin: 0 auto 10px;
            background: linear-gradient(135deg,#22c55e,#6366f1);
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 6px;
        }
        p {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 20px;
        }
        .btn-login {
            display: inline-block;
            padding: 10px 26px;
            border-radius: 999px;
            border: 0;
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-login:hover {
            filter: brightness(1.05);
        }
    </style>
</head>
<body>
<div class="card">
    <div class="logo-mark"></div>
    <h1>Welcome to LibraryDB</h1>
    <p>Manage books, members, borrowings, and fines in one place.</p>
    <a href="login.php" class="btn-login">Login</a>
</div>
</body>
</html>
