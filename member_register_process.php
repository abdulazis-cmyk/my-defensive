<?php
// member_register_process.php
session_start();
require 'db_connector.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: member_register.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$address  = trim($_POST['address'] ?? '');
$phone    = trim($_POST['phone_number'] ?? '');
$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');      // from form
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

if ($fullName === '' || $username === '' || $password === '') {
    header('Location: member_register.php?error=' . urlencode('Full name, username, and password are required.'));
    exit;
}
if ($password !== $confirm) {
    header('Location: member_register.php?error=' . urlencode('Passwords do not match.'));
    exit;
}

// OPTIONAL: check if username already exists in users
$sqlCheck = "SELECT user_id FROM users WHERE username = ? LIMIT 1";
$stmtChk  = mysqli_prepare($conn, $sqlCheck);
mysqli_stmt_bind_param($stmtChk, 's', $username);
mysqli_stmt_execute($stmtChk);
$resChk = mysqli_stmt_get_result($stmtChk);
if (mysqli_fetch_assoc($resChk)) {
    mysqli_stmt_close($stmtChk);
    header('Location: member_register.php?error=' . urlencode('Username is already taken.'));
    exit;
}
mysqli_stmt_close($stmtChk);

// 1) Insert into members INCLUDING username
$sqlMem = "
    INSERT INTO members (username, full_name, address, phone_number, email, date_joined)
    VALUES (?, ?, ?, ?, ?, CURDATE())
";
$stmtMem = mysqli_prepare($conn, $sqlMem);
if (!$stmtMem) {
    die('Prepare failed (members): ' . mysqli_error($conn));
}
mysqli_stmt_bind_param(
    $stmtMem,
    'sssss',
    $username,
    $fullName,
    $address,
    $phone,
    $email
);
mysqli_stmt_execute($stmtMem);
mysqli_stmt_close($stmtMem);

// 2) Create login account in users with SAME username
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sqlUser = "
    INSERT INTO users (username, password_hash, role)
    VALUES (?, ?, 'member')
";
$stmtUser = mysqli_prepare($conn, $sqlUser);
if (!$stmtUser) {
    die('Prepare failed (users): ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtUser, 'ss', $username, $passwordHash);
mysqli_stmt_execute($stmtUser);
mysqli_stmt_close($stmtUser);

// Redirect back to login page, member tab
header('Location: login.php?tab=member&success=' . urlencode('Account created. Please log in.'));
exit;
