<?php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $author_name  = trim($_POST['author_name'] ?? '');
    $genre_name   = trim($_POST['genre_name'] ?? '');
    $year         = trim($_POST['publication_year'] ?? '');
    $isb          = trim($_POST['isb'] ?? '');

    if ($title === '' || $author_name === '' || $genre_name === '' || $year === '' || $isb === '') {
        $error = 'Please fill in all fields.';
    } else {

        // 1) Find or create author
        $author_id = null;

        $sqlAuthor = "SELECT author_id FROM author WHERE author_name = ? LIMIT 1";
        $stmtA = mysqli_prepare($conn, $sqlAuthor);
        if ($stmtA) {
            mysqli_stmt_bind_param($stmtA, "s", $author_name);
            mysqli_stmt_execute($stmtA);
            $resA = mysqli_stmt_get_result($stmtA);
            if ($rowA = mysqli_fetch_assoc($resA)) {
                $author_id = (int)$rowA['author_id'];
            }
        }

        if ($author_id === null) {
            $insertAuthor = "INSERT INTO author (author_name) VALUES (?)";
            $stmtIA = mysqli_prepare($conn, $insertAuthor);
            if ($stmtIA) {
                mysqli_stmt_bind_param($stmtIA, "s", $author_name);
                if (mysqli_stmt_execute($stmtIA)) {
                    $author_id = mysqli_insert_id($conn);
                }
            }
        }

        // 2) Find or create genre
        $genre_id = null;

        $sqlGenre = "SELECT genre_id FROM genres WHERE genre_name = ? LIMIT 1";
        $stmtG = mysqli_prepare($conn, $sqlGenre);
        if ($stmtG) {
            mysqli_stmt_bind_param($stmtG, "s", $genre_name);
            mysqli_stmt_execute($stmtG);
            $resG = mysqli_stmt_get_result($stmtG);
            if ($rowG = mysqli_fetch_assoc($resG)) {
                $genre_id = (int)$rowG['genre_id'];
            }
        }

        if ($genre_id === null) {
            $insertGenre = "INSERT INTO genres (genre_name) VALUES (?)";
            $stmtIG = mysqli_prepare($conn, $insertGenre);
            if ($stmtIG) {
                mysqli_stmt_bind_param($stmtIG, "s", $genre_name);
                if (mysqli_stmt_execute($stmtIG)) {
                    $genre_id = mysqli_insert_id($conn);
                }
            }
        }

        if ($author_id && $genre_id) {
            // 3) Insert into book
            $sqlBook = "INSERT INTO book (title, author_id, genre_id, publication_year, isb)
                        VALUES (?, ?, ?, ?, ?)";
            $stmtB = mysqli_prepare($conn, $sqlBook);
            if ($stmtB) {
                mysqli_stmt_bind_param($stmtB, "siiis", $title, $author_id, $genre_id, $year, $isb);
                if (mysqli_stmt_execute($stmtB)) {
                    header('Location: books.php?success=' . urlencode('Book added successfully.'));
                    exit;
                }
            }
            // show real MySQL error so we know what is wrong
            $error = 'MySQL error (book insert): ' . mysqli_error($conn);
        } else {
            $error = 'MySQL error (author/genre insert): ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Book – LibraryDB</title>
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
            padding: 28px;
            display: flex;
            justify-content: center;
        }

        .card {
            width: 520px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.10);
            padding: 26px 26px 24px;
        }

        .card h1 {
            font-size: 20px;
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

        input[type="text"] {
            width: 100%;
            padding: 9px 11px;
            font-size: 13px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            background: #ffffff;
        }

        input[type="text"]:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 1px rgba(99, 102, 241, 0.25);
        }

        .field {
            margin-bottom: 14px;
        }

        .row-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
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
            margin-top: 16px;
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
<div class="topbar">
    <div class="topbar-title">LibraryDB – Staff Dashboard</div>
    <a href="logout.php">Log out</a>
</div>

<div class="page">
    <div class="card">
        <h1>Add new book</h1>
        <p class="subtitle">Enter details for a new library book</p>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post" action="book_add.php">
            <div class="field">
                <label for="title">Title</label>
                <input type="text" id="title" name="title"
                       value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
            </div>

            <div class="field">
                <label for="author_name">Author</label>
                <input type="text" id="author_name" name="author_name"
                       value="<?php echo isset($author_name) ? htmlspecialchars($author_name) : ''; ?>" required>
            </div>

            <div class="field">
                <label for="genre_name">Genre</label>
                <input type="text" id="genre_name" name="genre_name"
                       value="<?php echo isset($genre_name) ? htmlspecialchars($genre_name) : ''; ?>" required>
            </div>

            <div class="row-two">
                <div class="field">
                    <label for="publication_year">Publication year</label>
                    <input type="text" id="publication_year" name="publication_year"
                           value="<?php echo isset($year) ? htmlspecialchars($year) : ''; ?>" required>
                </div>

                <div class="field">
                    <label for="isb">ISB</label>
                    <input type="text" id="isb" name="isb"
                           value="<?php echo isset($isb) ? htmlspecialchars($isb) : ''; ?>" required>
                </div>
            </div>

            <button type="submit" class="btn-primary">Save book</button>
        </form>

        <p class="bottom-text">
            <a href="books.php">Back to books list</a>
        </p>
    </div>
</div>
</body>
</html>
