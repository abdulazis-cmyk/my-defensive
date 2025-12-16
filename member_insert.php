<?php
// member_insert.php
session_start();
require 'db_connector.php';

// only staff can create members
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: member_add_form.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$address  = trim($_POST['address'] ?? '');
$phone    = trim($_POST['phone_number'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';  // make sure form has this

if ($fullName === '' || $email === '') {
    header('Location: member_add_form.php?error=' . urlencode('Full name and email are required.'));
    exit;
}

try {
    // 1) Insert member
    $sqlMem = "
        INSERT INTO members (full_name, address, phone_number, email, date_joined)
        VALUES (?, ?, ?, ?, CURDATE())
    ";
    $stmtMem = mysqli_prepare($conn, $sqlMem);
    if (!$stmtMem) {
        throw new Exception('Prepare failed (members): ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmtMem, 'ssss', $fullName, $address, $phone, $email);
    mysqli_stmt_execute($stmtMem);
    $memberId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmtMem);

    // 2) Insert login account if password provided
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sqlUser = "
            INSERT INTO users (username, password_hash, role, staff_id, member_id)
            VALUES (?, ?, 'member', NULL, ?)
        ";
        $stmtUser = mysqli_prepare($conn, $sqlUser);
        if (!$stmtUser) {
            throw new Exception('Prepare failed (users): ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmtUser, 'ssi', $email, $passwordHash, $memberId);
        mysqli_stmt_execute($stmtUser);
        mysqli_stmt_close($stmtUser);
    }

} catch (Exception $e) {
    // you can log this if needed
}

// back to members list
header('Location: members.php');
exit;
