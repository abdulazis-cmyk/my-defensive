<?php
// member_update.php
session_start();
require 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id    = (int)($_POST['member_id'] ?? 0);
    $full_name    = trim($_POST['full_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $date_joined  = trim($_POST['date_joined'] ?? '');

    if ($member_id > 0 && $full_name !== '' && $email !== '' &&
        $phone_number !== '' && $address !== '' && $date_joined !== '') {

        $sql = "
            UPDATE members
            SET full_name = ?, address = ?, phone_number = ?, email = ?, date_joined = ?
            WHERE member_id = ?
        ";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'sssssi',
                $full_name,
                $address,
                $phone_number,
                $email,
                $date_joined,
                $member_id
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

header('Location: members.php');
exit;
