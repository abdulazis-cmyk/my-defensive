<?php
// member_register.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create member account - LibraryDB</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            min-height: 100vh;
            /* BACKGROUND IMAGE – change filename if needed */
            background: #f5f7fb url('account.jpg') no-repeat center center fixed;
            background-size: cover;
               display: flex; align-items: center; justify-content: center; }
        .card {
            width: 420px; max-width: 100%; background: #ffffff;
            border-radius: 26px; box-shadow: 0 24px 70px rgba(15,23,42,0.18);
            padding: 28px 32px 30px;
        }
        h1 { font-size: 22px; font-weight: 800; color: #111827; margin-bottom: 4px; text-align: center; }
        p  { font-size: 13px; color: #6b7280; margin-bottom: 18px; text-align: center; }
        .field { margin-bottom: 10px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #4b5563; margin-bottom: 4px; }
        input {
            width: 100%; padding: 9px 11px; border-radius: 9px;
            border: 1px solid #d1d5db; font-size: 13px;
        }
        input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 1px #6366f1; }
        .btn {
            margin-top: 8px; width: 100%; padding: 10px 12px;
            border-radius: 999px; border: 0;
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            color: #fff; font-weight: 600; font-size: 14px; cursor: pointer;
        }
        .bottom-link { margin-top: 10px; font-size: 12px; text-align: center; color: #6b7280; }
        .bottom-link a { color: #2563eb; text-decoration: none; font-weight: 500; }
        .bottom-link a:hover { text-decoration: underline; }
        .msg { font-size: 12px; margin-bottom: 8px; text-align: center; }
        .msg.error { color: #b91c1c; }
        .msg.success { color: #15803d; }
    </style>
</head>
<body>
<div class="card">
    <h1>Create member account</h1>
    <p>For library patrons who borrow books.</p>

    <?php if (!empty($_GET['error'])): ?>
        <div class="msg error"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php elseif (!empty($_GET['success'])): ?>
        <div class="msg success"><?php echo htmlspecialchars($_GET['success']); ?></div>
    <?php endif; ?>

    <form action="member_register_process.php" method="post">
        <div class="field">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" required>
        </div>

        <div class="field">
            <label for="address">Address</label>
            <input type="text" id="address" name="address">
        </div>

        <div class="field">
            <label for="phone_number">Phone number</label>
            <input type="text" id="phone_number" name="phone_number">
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email">
        </div>

        <div class="field">
            <label for="username">Username</label>
            <!-- IMPORTANT: name="username" -->
            <input type="text" id="username" name="username" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="field">
            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn">Create account</button>
    </form>

    <div class="bottom-link">
        Already have an account? <a href="login.php?tab=member">Back to sign in</a>
    </div>
</div>
</body>
</html>
