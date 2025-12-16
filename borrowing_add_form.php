<?php
// borrowing_add_form.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

// Load members for dropdown
$membersSql = "SELECT member_id, full_name FROM members ORDER BY full_name";
$membersRes = mysqli_query($conn, $membersSql);

// Load books for dropdown
$booksSql = "SELECT book_id, title FROM book ORDER BY title";
$booksRes = mysqli_query($conn, $booksSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Borrowing – LibraryDB</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f5f7fb;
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

        .page {
            padding: 40px 16px;
            display: flex;
            justify-content: center;
        }

        .card {
            width: 520px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, 0.18);
            padding: 26px 32px 26px;
            text-align: center;
        }

        .card h1 {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 3px;
        }

        .card p.sub {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .field {
            text-align: left;
            margin-bottom: 10px;
        }

        .field label {
            display: block;
            font-size: 12px;
            color: #4b5563;
            margin-bottom: 4px;
        }

        .field input,
        .field select {
            width: 100%;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            font-size: 13px;
            outline: none;
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .field input:focus,
        .field select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 1px rgba(99, 102, 241, 0.35);
        }

        .field-row {
            display: flex;
            gap: 10px;
        }

        .field-row .field {
            flex: 1;
            margin-bottom: 0;
        }

        .btn-primary {
            width: 100%;
            border-radius: 9px;
            border: none;
            margin-top: 14px;
            padding: 9px 0;
            font-size: 13px;
            font-weight: 600;
            background: #6366f1;
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 14px 32px rgba(99, 102, 241, 0.55);
            transition: background 0.15s, box-shadow 0.15s, transform 0.03s;
        }

        .btn-primary:hover {
            background: #4f46e5;
            box-shadow: 0 18px 40px rgba(79, 70, 229, 0.65);
        }

        .btn-primary:active {
            transform: translateY(1px);
            box-shadow: 0 10px 24px rgba(79, 70, 229, 0.55);
        }

        .back-link {
            display: inline-block;
            margin-top: 10px;
            font-size: 12px;
            color: #6b7280;
            text-decoration: none;
        }

        .back-link span {
            color: #6366f1;
            font-weight: 500;
        }

        .back-link:hover span {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-title">LibraryDB – Staff Dashboard</div>
    <a href="logout.php">Log out</a>
</div>

<div class="page">
    <div class="card">
        <h1>New borrowing</h1>
        <p class="sub">Create a new loan record</p>

        <form action="borrowing_insert.php" method="post">
            <div class="field">
                <label for="member_id">Member</label>
                <select id="member_id" name="member_id" required>
                    <option value="">Select a member</option>
                    <?php while ($m = mysqli_fetch_assoc($membersRes)): ?>
                        <option value="<?php echo (int)$m['member_id']; ?>">
                            <?php echo htmlspecialchars($m['full_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field">
                <label for="book_id">Book</label>
                <select id="book_id" name="book_id" required>
                    <option value="">Select a book</option>
                    <?php while ($b = mysqli_fetch_assoc($booksRes)): ?>
                        <option value="<?php echo (int)$b['book_id']; ?>">
                            <?php echo htmlspecialchars($b['title']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="borrow_date">Borrow date</label>
                    <input type="date" id="borrow_date" name="borrow_date" required>
                </div>

                <div class="field">
                    <label for="due_date">Due date</label>
                    <input type="date" id="due_date" name="due_date" required>
                </div>
            </div>

            <button type="submit" class="btn-primary">Save borrowing</button>
        </form>

        <a href="borrowings.php" class="back-link">Back to <span>borrowings list</span></a>
    </div>
</div>
</body>
</html>
