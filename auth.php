<?php
session_start();

function requireLogin()
{
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: login.php");
        exit();
    }
}

function requireTeacher()
{
    requireLogin();

    if ($_SESSION['role'] !== 'teacher') {
        header("Location: dashboard.php");
        exit();
    }
}

function currentUserRole()
{
    return $_SESSION['role'] ?? null;
}
?>
