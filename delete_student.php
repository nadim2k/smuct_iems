<?php
require_once 'auth.php';
requireTeacher();
require_once 'db.php';

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($student_id > 0) {
    $stmt = $conn->prepare("UPDATE `student` SET `teacher_id` = NULL WHERE `student_id` = ? AND `teacher_id` = ?");
    $stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

header("Location: dashboard.php");
exit();
?>
