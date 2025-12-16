<?php
// login_process.php
session_start();
require 'db_connector.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$loginType = $_POST['login_type'] ?? 'staff';   // 'staff' or 'member'
$username  = trim($_POST['username'] ?? '');
$password  = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: login.php?tab=' . urlencode($loginType) .
        '&error=' . urlencode('Username and password are required.'));
    exit;
}

// Look up user by username
if ($loginType === 'member') {
    $sql = "SELECT user_id, username, password_hash, role
            FROM users
            WHERE username = ? AND role = 'member'
            LIMIT 1";
} else {
    $sql = "SELECT user_id, username, password_hash, role, staff_id
            FROM users
            WHERE username = ?
            LIMIT 1";
}

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die('Prepare failed: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Wrong credentials
if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: login.php?tab=' . urlencode($loginType) .
        '&error=' . urlencode('Invalid username or password.'));
    exit;
}

// Success: store session
$_SESSION['user_id']  = (int)$user['user_id'];
$_SESSION['username'] = $user['username'];   // same as members.username for members
$_SESSION['role']     = $user['role'];

if ($user['role'] === 'member') {
    header('Location: member_dashboard.php');
} else {
    $_SESSION['staff_id'] = isset($user['staff_id']) ? (int)$user['staff_id'] : 0;
    header('Location: staff_dashboard.php'); // staff dashboard
}
exit;
