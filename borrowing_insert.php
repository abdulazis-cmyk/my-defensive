<?php
session_start();
require 'db_connector.php';

// Only staff can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

// Get staff_id from session (this must match staff.staff_id)
$staff_id_session = isset($_SESSION['staff_id']) ? (int)$_SESSION['staff_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id     = (int)($_POST['book_id'] ?? 0);
    $member_id   = (int)($_POST['member_id'] ?? 0);
    $staff_id    = $staff_id_session;                 // from staff table
    $borrow_date = trim($_POST['borrow_date'] ?? '');
    $due_date    = trim($_POST['due_date'] ?? '');

    if ($book_id > 0 && $member_id > 0 && $staff_id > 0 &&
        $borrow_date !== '' && $due_date !== '') {

        $sql = "INSERT INTO borrowings
                    (book_id, member_id, staff_id, borrow_date, due_date, return_status)
                VALUES (?, ?, ?, ?, ?, 0)";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            die('Prepare failed: ' . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'iiiss',
            $book_id,
            $member_id,
            $staff_id,
            $borrow_date,
            $due_date
        );

        if (!mysqli_stmt_execute($stmt)) {
            die('Execute failed: ' . mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        header('Location: borrowings.php');
        exit;
    } else {
        die('Missing or invalid form data');
    }
} else {
    header('Location: borrowing_add_form.php');
    exit;
}
