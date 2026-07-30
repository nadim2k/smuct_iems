<?php
require_once 'db.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_teacher'])) {
    $fullName    = trim($_POST['full_name']);
    $email       = strtolower(trim($_POST['email']));
    $department  = trim($_POST['department']);
    $designation = trim($_POST['designation']);
    $password    = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if (empty($fullName) || empty($email) || empty($department) || empty($designation) || empty($password) || empty($confirmPassword)) {
        $message = "Please fill in all required fields.";
        $messageType = "danger";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "danger";
    } else if (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
        $messageType = "danger";
    } else if ($password !== $confirmPassword) {
        $message = "Password and confirm password do not match.";
        $messageType = "danger";
    } else {
        // SECURITY CHECK 1: Unique Email Check in Teacher Table
        $checkTeacherEmail = $conn->prepare("SELECT `teacher_id` FROM `teacher` WHERE LOWER(`email`) = ?");
        $checkTeacherEmail->bind_param("s", $email);
        $checkTeacherEmail->execute();
        $checkTeacherEmail->store_result();

        // SECURITY CHECK 2: Unique Email Check in Student Table
        $checkStudentEmail = $conn->prepare("SELECT `student_id` FROM `student` WHERE LOWER(`email`) = ?");
        $checkStudentEmail->bind_param("s", $email);
        $checkStudentEmail->execute();
        $checkStudentEmail->store_result();

        if ($checkTeacherEmail->num_rows > 0) {
            $message = "Security Alert: The email address <strong>" . htmlspecialchars($email) . "</strong> is already registered to a Teacher account!";
            $messageType = "danger";
        } else if ($checkStudentEmail->num_rows > 0) {
            $message = "Security Alert: The email address <strong>" . htmlspecialchars($email) . "</strong> is already registered to a Student account!";
            $messageType = "danger";
        } else {
            // Proceed to Insert Teacher
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO `teacher` (`full_name`, `email`, `department`, `designation`, `password`) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $fullName, $email, $department, $designation, $passwordHash);

            if ($stmt->execute()) {
                $new_teacher_id = $conn->insert_id;
                $message = "<i class='fa-solid fa-circle-check'></i> Teacher Account Created Successfully! Your assigned <strong>Teacher ID</strong> is: <span style='font-size: 18px; color: #38bdf8;'>#" . $new_teacher_id . "</span>";
                $messageType = "success";
            } else {
                $message = "Error registering teacher: " . $conn->error;
                $messageType = "danger";
            }
            $stmt->close();
        }

        $checkTeacherEmail->close();
        $checkStudentEmail->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration - SMUCT IEMS</title>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #090d16;
            --primary: #38bdf8;
            --primary-glow: rgba(56, 189, 248, 0.4);
            --accent-purple: #818cf8;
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
            padding: 30px 20px;
            position: relative;
            overflow-x: hidden;
        }

        .ambient-orb-1 {
            position: absolute;
            top: -100px;
            left: -100px;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.15) 0%, rgba(0, 0, 0, 0) 70%);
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
            max-width: 500px;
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
        .btn-back:hover { color: var(--primary); }

        .card-header { text-align: center; margin-bottom: 28px; }
        .logo-badge-img {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 0 20px rgba(56, 189, 248, 0.4);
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

        .form-group { margin-bottom: 20px; }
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
            color: var(--primary);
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
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.2s ease;
            box-shadow: 0 4px 15px rgba(2, 132, 199, 0.3);
            margin-top: 10px;
        }
        .btn-submit:hover { opacity: 0.95; transform: translateY(-2px); }
        .btn-submit:disabled {
            cursor: not-allowed;
            opacity: 0.55;
            transform: none;
        }

        .footer-link { text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted); }
        .footer-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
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
        <h2>Teacher Registration</h2>
        <p>Register as a verified faculty advisor</p>
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" autocomplete="off" data-clear-autofill="true">
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-user icon-left"></i>
                <input type="text" id="full_name" name="full_name" placeholder="Dr. John Doe" autocomplete="off" required>
            </div>
        </div>

        <div class="form-group">
            <label for="email">University Email</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-envelope icon-left"></i>
                <input type="email" id="email" name="email" placeholder="john.doe@smuct.edu.bd" autocomplete="off" required>
            </div>
        </div>

        <div class="form-group">
            <label for="department">Department</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-building-columns icon-left"></i>
                <select id="department" name="department" required>
                    <option value="">Select Department</option>
                    <option value="CSE">Computer Science & Engineering (CSE)</option>
                    <option value="EEE">Electrical & Electronic Engineering (EEE)</option>
                    <option value="BBA">Business Administration (BBA)</option>
                    <option value="English">Department of English</option>
                    <option value="FDT">Fashion Design & Technology (FDT)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="designation">Designation</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-id-badge icon-left"></i>
                <input type="text" id="designation" name="designation" placeholder="e.g. Associate Professor, Lecturer" autocomplete="off" required>
            </div>
        </div>

        <div class="form-group">
            <label for="password">Security Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock icon-left"></i>
                <input type="password" id="password" name="password" placeholder="Minimum 6 characters" autocomplete="new-password" required>
                <i class="fa-solid fa-eye toggle-password" id="togglePassword" onclick="togglePasswordVisibility('password', this)"></i>
            </div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock icon-left"></i>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye toggle-password" onclick="togglePasswordVisibility('confirm_password', this)"></i>
            </div>
        </div>

        <button type="submit" name="register_teacher" class="btn-submit">
            Register as Teacher <i class="fa-solid fa-user-plus"></i>
        </button>
    </form>

    <div class="footer-link">
        Are you a student? <a href="student_register.php">Register as Student</a><br>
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
