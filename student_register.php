<?php
require_once 'db.php';

$message = "";
$messageType = "";

// Fetch all registered teachers for dropdown selection
$teachers_result = $conn->query("SELECT `teacher_id`, `full_name`, `department`, `designation` FROM `teacher` ORDER BY `full_name` ASC");
$hasTeachers = $teachers_result && $teachers_result->num_rows > 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_student'])) {
    $student_id = trim($_POST['student_id']);
    $fullName   = trim($_POST['full_name']);
    $email      = strtolower(trim($_POST['email']));
    $phone      = trim($_POST['phone']);
    $department = trim($_POST['department']);
    $semester   = trim($_POST['semester']);
    $teacher_id = trim($_POST['teacher_id']);
    $password   = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if (!$hasTeachers) {
        $message = "No teacher account found. Please register a teacher first before student registration.";
        $messageType = "danger";
    } else if (empty($student_id) || empty($fullName) || empty($email) || empty($phone) || empty($department) || empty($semester) || empty($teacher_id) || empty($password) || empty($confirmPassword)) {
        $message = "Please fill in all fields.";
        $messageType = "danger";
    } else if (!ctype_digit($student_id)) {
        $message = "Student ID must be numeric.";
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
    } else if (!ctype_digit($teacher_id)) {
        $message = "Please select a valid teacher.";
        $messageType = "danger";
    } else if (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
        $messageType = "danger";
    } else if ($password !== $confirmPassword) {
        $message = "Password and confirm password do not match.";
        $messageType = "danger";
    } else {
        $student_id = (int)$student_id;
        $semester = (int)$semester;
        $teacher_id = (int)$teacher_id;

        // SECURITY CHECK 1: Check if Student ID already exists
        $checkStudentID = $conn->prepare("SELECT `student_id` FROM `student` WHERE `student_id` = ?");
        $checkStudentID->bind_param("i", $student_id);
        $checkStudentID->execute();
        $checkStudentID->store_result();

        // SECURITY CHECK 2: Check if Email already exists in Student Table
        $checkStudentEmail = $conn->prepare("SELECT `student_id` FROM `student` WHERE LOWER(`email`) = ?");
        $checkStudentEmail->bind_param("s", $email);
        $checkStudentEmail->execute();
        $checkStudentEmail->store_result();

        // SECURITY CHECK 3: Check if Email already exists in Teacher Table
        $checkTeacherEmail = $conn->prepare("SELECT `teacher_id` FROM `teacher` WHERE LOWER(`email`) = ?");
        $checkTeacherEmail->bind_param("s", $email);
        $checkTeacherEmail->execute();
        $checkTeacherEmail->store_result();

        // SECURITY CHECK 4: Check if selected Teacher ID exists
        $checkTeacherID = $conn->prepare("SELECT `teacher_id` FROM `teacher` WHERE `teacher_id` = ?");
        $checkTeacherID->bind_param("i", $teacher_id);
        $checkTeacherID->execute();
        $checkTeacherID->store_result();

        if ($checkStudentID->num_rows > 0) {
            $message = "Security Alert: Student ID <strong>" . htmlspecialchars($student_id) . "</strong> is already registered!";
            $messageType = "danger";
        } else if ($checkStudentEmail->num_rows > 0) {
            $message = "Security Alert: Email <strong>" . htmlspecialchars($email) . "</strong> is already registered to another Student!";
            $messageType = "danger";
        } else if ($checkTeacherEmail->num_rows > 0) {
            $message = "Security Alert: Email <strong>" . htmlspecialchars($email) . "</strong> is already registered to a Teacher!";
            $messageType = "danger";
        } else if ($checkTeacherID->num_rows === 0) {
            $message = "Selected teacher was not found. Please choose a registered teacher.";
            $messageType = "danger";
        } else {
            // Proceed with Student Insertion
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO `student` (`student_id`, `full_name`, `email`, `phone`, `department`, `semester`, `teacher_id`, `password`) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issssiis", $student_id, $fullName, $email, $phone, $department, $semester, $teacher_id, $passwordHash);

            if ($stmt->execute()) {
                $message = "<i class='fa-solid fa-circle-check'></i> Student Registration Completed Successfully! You can now log in.";
                $messageType = "success";
            } else {
                $message = "Error registering student: " . $conn->error;
                $messageType = "danger";
            }
            $stmt->close();
        }

        $checkStudentID->close();
        $checkStudentEmail->close();
        $checkTeacherEmail->close();
        $checkTeacherID->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - SMUCT IEMS</title>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #090d16;
            --primary: #818cf8;
            --primary-glow: rgba(129, 140, 248, 0.4);
            --accent-cyan: #38bdf8;
            --glass-bg: rgba(15, 23, 42, 0.75);
            --glass-border: rgba(255, 255, 255, 0.12);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }

        .ambient-orb-1 {
            position: absolute;
            top: -100px;
            right: -100px;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(129, 140, 248, 0.15) 0%, rgba(0, 0, 0, 0) 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .card {
            position: relative;
            z-index: 10;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 580px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 24px;
            transition: color 0.2s ease;
        }
        .btn-back:hover { color: var(--accent-cyan); }

        .card-header { text-align: center; margin-bottom: 28px; }
        .logo-badge-img {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 0 20px rgba(129, 140, 248, 0.4);
            border: 2px solid var(--primary);
            margin: 0 auto 16px auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-badge-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .card-header h2 { font-size: 26px; font-weight: 800; color: #fff; margin-bottom: 6px; }
        .card-header p { font-size: 14px; color: var(--text-muted); }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            line-height: 1.5;
        }
        .alert-success { background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.4); color: #4ade80; }
        .alert-danger { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .full-width { grid-column: span 2; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }

        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px; }
        
        .input-wrapper {
            position: relative;
        }
        .input-wrapper i.icon-left {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 15px;
        }
        .input-wrapper i.toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
        }
        .input-wrapper i.toggle-password:hover {
            color: var(--accent-cyan);
        }

        input, select {
            width: 100%;
            padding: 13px 42px 13px 42px;
            border-radius: 12px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: all 0.2s ease;
        }
        select { padding-right: 14px; }
        input:focus, select:focus {
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.2s ease;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
            margin-top: 10px;
        }
        .btn-submit:hover { opacity: 0.95; transform: translateY(-2px); }
        .btn-submit:disabled {
            cursor: not-allowed;
            opacity: 0.55;
            transform: none;
        }

        .footer-link { text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted); }
        .footer-link a { color: var(--accent-cyan); text-decoration: none; font-weight: 600; }
        .footer-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="ambient-orb-1"></div>

<div class="card">
    <a href="index.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>

    <div class="card-header">
        <div class="logo-badge-img">
            <img src="logo.png" alt="SMUCT Logo">
        </div>
        <h2>Student Registration</h2>
        <p>Enroll with your designated faculty mentor</p>
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (!$hasTeachers): ?>
        <div class="alert alert-danger">
            Please register a teacher first before student registration.
            <a href="teacher_register.php" style="color: #38bdf8; font-weight: 700;">Register Teacher</a>
        </div>
    <?php endif; ?>

    <form action="" method="POST" autocomplete="off" data-clear-autofill="true">
        <div class="form-grid">
            <div class="form-group">
                <label for="student_id">Student ID</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-id-card icon-left"></i>
                    <input type="number" id="student_id" name="student_id" placeholder="201001001" autocomplete="off" required>
                </div>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user icon-left"></i>
                    <input type="text" id="full_name" name="full_name" placeholder="Rahim Ahmed" autocomplete="off" required>
                </div>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="email">Student Email</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-envelope icon-left"></i>
                    <input type="email" id="email" name="email" placeholder="rahim@gmail.com" autocomplete="off" required>
                </div>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-phone icon-left"></i>
                    <input type="text" id="phone" name="phone" placeholder="01712345678" autocomplete="off" required>
                </div>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="department">Department</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-building-columns icon-left"></i>
                    <select id="department" name="department" required>
                        <option value="">Select Department</option>
                        <option value="CSE">CSE</option>
                        <option value="EEE">EEE</option>
                        <option value="BBA">BBA</option>
                        <option value="English">English</option>
                        <option value="FDT">FDT</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="semester">Semester (Numeric)</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-layer-group icon-left"></i>
                    <input type="number" id="semester" name="semester" placeholder="1 to 12" min="1" max="12" autocomplete="off" required>
                </div>
            </div>
        </div>

        <div class="form-group full-width">
            <label for="teacher_id">Assigned Teacher / Advisor</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-chalkboard-user icon-left"></i>
                <select id="teacher_id" name="teacher_id" required <?php echo !$hasTeachers ? 'disabled' : ''; ?>>
                    <option value="">-- Select Teacher --</option>
                    <?php 
                    if ($teachers_result && $teachers_result->num_rows > 0) {
                        while ($t = $teachers_result->fetch_assoc()) {
                            echo "<option value='" . $t['teacher_id'] . "'>" 
                                 . htmlspecialchars($t['full_name']) . " (" . htmlspecialchars($t['designation']) . " - " . htmlspecialchars($t['department']) . ")" 
                                 . "</option>";
                        }
                    } else {
                        echo "<option value='' disabled>No teacher registered yet! Register teacher first.</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <div class="form-group full-width">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock icon-left"></i>
                <input type="password" id="password" name="password" placeholder="Minimum 6 characters" autocomplete="new-password" required>
                <i class="fa-solid fa-eye toggle-password" id="togglePassword" onclick="togglePasswordVisibility('password', this)"></i>
            </div>
        </div>

        <div class="form-group full-width">
            <label for="confirm_password">Confirm Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock icon-left"></i>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye toggle-password" onclick="togglePasswordVisibility('confirm_password', this)"></i>
            </div>
        </div>

        <button type="submit" name="register_student" class="btn-submit" <?php echo !$hasTeachers ? 'disabled' : ''; ?>>
            Register as Student <i class="fa-solid fa-user-plus"></i>
        </button>
    </form>

    <div class="footer-link">
        Are you a teacher? <a href="teacher_register.php">Register as Teacher</a><br>
        Already registered? <a href="login.php">Login here</a>
    </div>
</div>

<script>
    window.addEventListener('pageshow', function () {
        const form = document.querySelector('[data-clear-autofill="true"]');
        if (!form) return;

        setTimeout(function () {
            form.querySelectorAll('input').forEach(function (input) {
                input.value = '';
            });
            form.querySelectorAll('select').forEach(function (select) {
                select.selectedIndex = 0;
            });
        }, 100);
    });

    function togglePasswordVisibility(inputId, icon) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>

</body>
</html>
