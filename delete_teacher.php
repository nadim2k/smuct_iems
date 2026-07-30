<?php
require_once 'auth.php';
requireTeacher();
require_once 'db.php';

$teacher_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM `student` WHERE `teacher_id` = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ((int)$row['total'] > 0) {
    $_SESSION['delete_teacher_error'] = "You cannot delete this teacher account while students are assigned to it.";
    header("Location: dashboard.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM `teacher` WHERE `teacher_id` = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$stmt->close();

session_unset();
session_destroy();
header("Location: login.php");
exit();
?>
