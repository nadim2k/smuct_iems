<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$role = currentUserRole();
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)$_SESSION['user_id'];
$message = "";
$messageType = "";

if ($role === 'student') {
    $student_id = (int)$_SESSION['user_id'];
}

function canAccessStudent($conn, $student_id)
{
    if (currentUserRole() === 'student') {
        return (int)$_SESSION['user_id'] === (int)$student_id;
    }

    $stmt = $conn->prepare("SELECT `student_id` FROM `student` WHERE `student_id` = ? AND `teacher_id` = ?");
    $stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->store_result();
    $allowed = $stmt->num_rows === 1;
    $stmt->close();

    return $allowed;
}

if (!canAccessStudent($conn, $student_id)) {
    header("Location: all_students.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_student'])) {
    $fullName = trim($_POST['full_name']);
    $email = strtolower(trim($_POST['email']));
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);
    $semester = trim($_POST['semester']);
    $teacher_id = $role === 'teacher' ? (int)$_SESSION['user_id'] : (int)$_POST['teacher_id'];

    if (empty($fullName) || empty($email) || empty($phone) || empty($department) || empty($semester) || empty($teacher_id)) {
        $message = "Please fill in all fields.";
        $messageType = "danger";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "danger";
    } else if (!preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) {
        $message = "Please enter a valid phone number.";
        $messageType = "danger";
    } else if (!ctype_digit($semester) || (int)$semester < 1 || (int)$semester > 12) {
        $message = "Semester must be between 1 and 12.";
        $messageType = "danger";
    } else {
        $semester = (int)$semester;
        $stmt = $conn->prepare("UPDATE `student` SET `full_name` = ?, `email` = ?, `phone` = ?, `department` = ?, `semester` = ?, `teacher_id` = ? WHERE `student_id` = ?");
        $stmt->bind_param("ssssiii", $fullName, $email, $phone, $department, $semester, $teacher_id, $student_id);

        if ($stmt->execute()) {
            $message = "Student profile updated successfully.";
            $messageType = "success";

            if ($role === 'student') {
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;
                $_SESSION['phone'] = $phone;
                $_SESSION['department'] = $department;
                $_SESSION['semester'] = $semester;
                $_SESSION['teacher_id'] = $teacher_id;
            }
        } else {
            $message = "Update failed: " . $conn->error;
            $messageType = "danger";
        }
        $stmt->close();
    }
}

$teachers = $conn->query("SELECT `teacher_id`, `full_name`, `department`, `designation` FROM `teacher` ORDER BY `full_name` ASC");
$stmt = $conn->prepare("SELECT `student_id`, `full_name`, `email`, `phone`, `department`, `semester`, `teacher_id` FROM `student` WHERE `student_id` = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Student - SMUCT IEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: #0f172a; color: #f8fafc; min-height: 100vh; padding: 30px 20px; }
        .card { max-width: 620px; margin: 0 auto; background: rgba(30, 41, 59, 0.75); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 26px; }
        h1 { color: #38bdf8; margin-bottom: 20px; font-size: 24px; }
        label { display: block; margin: 14px 0 8px; color: #cbd5e1; font-weight: 600; font-size: 14px; }
        input, select { width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #fff; }
        .actions { display: flex; gap: 10px; margin-top: 20px; }
        .btn { border: 0; padding: 12px 16px; border-radius: 8px; color: #fff; text-decoration: none; font-weight: 700; cursor: pointer; background: #334155; }
        .btn-primary { background: #0284c7; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 14px; }
        .success { background: rgba(34,197,94,.15); color: #4ade80; }
        .danger { background: rgba(239,68,68,.15); color: #f87171; }
    </style>
</head>
<body>
<div class="card">
    <h1>Update Student</h1>
    <?php if ($message): ?><div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <form method="POST">
        <label>Student ID</label>
        <input type="text" value="<?php echo htmlspecialchars($student['student_id']); ?>" disabled>

        <label>Full Name</label>
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" required>

        <label>Department</label>
        <select name="department" required>
            <?php foreach (['CSE', 'EEE', 'BBA', 'English', 'FDT'] as $dept): ?>
                <option value="<?php echo $dept; ?>" <?php echo $student['department'] === $dept ? 'selected' : ''; ?>><?php echo $dept; ?></option>
            <?php endforeach; ?>
        </select>

        <label>Semester</label>
        <input type="number" name="semester" min="1" max="12" value="<?php echo htmlspecialchars($student['semester']); ?>" required>

        <label>Teacher / Advisor</label>
        <select name="teacher_id" <?php echo $role === 'teacher' ? 'disabled' : ''; ?> required>
            <?php while ($teacher = $teachers->fetch_assoc()): ?>
                <option value="<?php echo $teacher['teacher_id']; ?>" <?php echo (int)$student['teacher_id'] === (int)$teacher['teacher_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($teacher['full_name'] . ' - ' . $teacher['designation'] . ' (' . $teacher['department'] . ')'); ?>
                </option>
            <?php endwhile; ?>
        </select>
        <?php if ($role === 'teacher'): ?>
            <input type="hidden" name="teacher_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
        <?php endif; ?>

        <div class="actions">
            <button class="btn btn-primary" type="submit" name="update_student">Save Changes</button>
            <a class="btn" href="all_students.php">Back</a>
        </div>
    </form>
</div>
</body>
</html>
