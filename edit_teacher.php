<?php
require_once 'auth.php';
requireTeacher();
require_once 'db.php';

$teacher_id = (int)$_SESSION['user_id'];
$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_teacher'])) {
    $fullName = trim($_POST['full_name']);
    $email = strtolower(trim($_POST['email']));
    $department = trim($_POST['department']);
    $designation = trim($_POST['designation']);
    $password = trim($_POST['password']);

    if (empty($fullName) || empty($email) || empty($department) || empty($designation)) {
        $message = "Please fill in all required fields.";
        $messageType = "danger";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "danger";
    } else {
        $check = $conn->prepare("SELECT `teacher_id` FROM `teacher` WHERE LOWER(`email`) = ? AND `teacher_id` <> ?");
        $check->bind_param("si", $email, $teacher_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This email is already used by another teacher.";
            $messageType = "danger";
        } else if (!empty($password) && strlen($password) < 6) {
            $message = "New password must be at least 6 characters long.";
            $messageType = "danger";
        } else if (!empty($password)) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE `teacher` SET `full_name` = ?, `email` = ?, `department` = ?, `designation` = ?, `password` = ? WHERE `teacher_id` = ?");
            $stmt->bind_param("sssssi", $fullName, $email, $department, $designation, $passwordHash, $teacher_id);
        } else {
            $stmt = $conn->prepare("UPDATE `teacher` SET `full_name` = ?, `email` = ?, `department` = ?, `designation` = ? WHERE `teacher_id` = ?");
            $stmt->bind_param("ssssi", $fullName, $email, $department, $designation, $teacher_id);
        }

        if ($messageType !== "danger") {
            if ($stmt->execute()) {
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;
                $_SESSION['department'] = $department;
                $_SESSION['designation'] = $designation;
                $message = "Teacher profile updated successfully.";
                $messageType = "success";
            } else {
                $message = "Update failed: " . $conn->error;
                $messageType = "danger";
            }
            $stmt->close();
        }

        $check->close();
    }
}

$stmt = $conn->prepare("SELECT `teacher_id`, `full_name`, `email`, `department`, `designation` FROM `teacher` WHERE `teacher_id` = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Teacher - SMUCT IEMS</title>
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
    <h1>Update Teacher</h1>
    <?php if ($message): ?><div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <form method="POST">
        <label>Teacher ID</label>
        <input type="text" value="<?php echo htmlspecialchars($teacher['teacher_id']); ?>" disabled>

        <label>Full Name</label>
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($teacher['full_name']); ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>

        <label>Department</label>
        <select name="department" required>
            <?php foreach (['CSE', 'EEE', 'BBA', 'English', 'FDT'] as $dept): ?>
                <option value="<?php echo $dept; ?>" <?php echo $teacher['department'] === $dept ? 'selected' : ''; ?>><?php echo $dept; ?></option>
            <?php endforeach; ?>
        </select>

        <label>Designation</label>
        <input type="text" name="designation" value="<?php echo htmlspecialchars($teacher['designation']); ?>" required>

        <label>New Password</label>
        <input type="password" name="password" placeholder="Leave blank to keep current password">

        <div class="actions">
            <button class="btn btn-primary" type="submit" name="update_teacher">Save Changes</button>
            <a class="btn" href="dashboard.php">Back</a>
        </div>
    </form>
</div>
</body>
</html>
