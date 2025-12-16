<?php
// member_delete.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($member_id > 0) {

    // Optional: you may also want to delete related users row if you link them.
    // Example if username is unique for that member:
    // $sqlUser = "DELETE FROM users WHERE role = 'member' AND username = (SELECT email FROM members WHERE member_id = ?)";
    // (would require subquery support / or separate query)

    $sql = "DELETE FROM members WHERE member_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $member_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header('Location: members.php');
exit;
