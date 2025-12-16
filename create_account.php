<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create account – LibraryDB</title>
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
            width: 520px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.12);
            padding: 28px 30px 24px;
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

        .options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .option {
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            padding: 14px 14px 16px;
            background: #f9fafb;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease, transform 0.12s ease;
            text-align: left;
        }

        .option-title {
            font-size: 15px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 3px;
        }

        .option-desc {
            font-size: 12px;
            color: #6b7280;
        }

        .option:hover {
            background: #eef2ff;
            border-color: #6366f1;
            box-shadow: 0 10px 26px rgba(79, 70, 229, 0.22);
            transform: translateY(-1px);
        }

        .option button {
            all: unset;
            display: block;
            width: 100%;
            height: 100%;
            cursor: inherit;
        }

        .bottom-text {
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

        @media (max-width: 600px) {
            .card {
                width: 100%;
                margin: 0 16px;
                padding: 22px 18px 20px;
            }
            .options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>Create account</h1>
    <p class="subtitle">Choose what you want to create</p>

    <div class="options">
        <div class="option" onclick="location.href='staff_register.php'">
            <button type="button">
                <div class="option-title">Staff account</div>
                <div class="option-desc">For librarians and administrators who manage the system.</div>
            </button>
        </div>

        <div class="option" onclick="location.href='member_register.php'">
            <button type="button">
                <div class="option-title">Member account</div>
                <div class="option-desc">For library patrons who borrow books.</div>
            </button>
        </div>
    </div>

    <p class="bottom-text">
        Already have an account?
        <a href="login.php">Back to sign in</a>
    </p>
</div>
</body>
</html>
