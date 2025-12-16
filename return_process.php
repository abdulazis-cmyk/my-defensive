<?php
// return_process.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

/*
borrowings.return_status:
  e.g. 'Borrowed', 'Overdue', 'Returned'

fines(
  fine_id INT PK,
  borrow_id INT FK,
  amount DECIMAL(10,2),
  paid_status TINYINT(1),
  payment_date DATE NULL
)
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrow_id   = (int)($_POST['borrow_id'] ?? 0);
    $is_overdue  = (int)($_POST['is_overdue'] ?? 0);
    $fine_amount = (float)($_POST['fine_amount'] ?? 0);

    if ($borrow_id <= 0) {
        header('Location: borrowings.php');
        exit;
    }

    // 1) Mark borrowing as returned
    $sqlUpdate = "UPDATE borrowings
                  SET return_status = 'Returned'
                  WHERE borrow_id = ?";
    $stmt = mysqli_prepare($conn, $sqlUpdate);
    mysqli_stmt_bind_param($stmt, 'i', $borrow_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 2) If overdue and fine > 0, create a fine row
    if ($is_overdue === 1 && $fine_amount > 0) {
        $paid_status  = 0;    // unpaid
        $payment_date = null; // not yet paid

        $sqlFine = "INSERT INTO fines (borrow_id, amount, paid_status, payment_date)
                    VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sqlFine);
        mysqli_stmt_bind_param(
            $stmt,
            'idis',
            $borrow_id,
            $fine_amount,
            $paid_status,
            $payment_date
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header('Location: borrowings.php');
    exit;
} else {
    header('Location: borrowings.php');
    exit;
}
