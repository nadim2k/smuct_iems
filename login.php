<?php
session_start();
require_once 'db.php';

// Redirect only when the session has a complete, known login state.
if (isset($_SESSION['user_id'], $_SESSION['role']) && in_array($_SESSION['role'], ['teacher', 'student'], true)) {
    header("Location: dashboard.php");
    exit();
}

// Clear stale sessions from older/incomplete login attempts to avoid redirect loops.
if (isset($_SESSION['user_id']) || isset($_SESSION['role'])) {
    session_unset();
}

$message = "";
$messageType = "";

function verifyUserPassword($plainPassword, $storedPassword)
{
    if (password_get_info($storedPassword)['algoName'] !== 'unknown') {
        return password_verify($plainPassword, $storedPassword);
    }

    // Backward compatibility for old lab data that was saved as plain text.
    return hash_equals($storedPassword, $plainPassword);
}

function upgradeLegacyPassword($conn, $table, $idColumn, $idValue, $plainPassword)
{
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE `$table` SET `password` = ? WHERE `$idColumn` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $hash, $idValue);
    $stmt->execute();
    $stmt->close();
}

function findVerifiedUser($result, $plainPassword)
{
    if (!$result) {
        return null;
    }

    while ($row = $result->fetch_assoc()) {
        if (verifyUserPassword($plainPassword, $row['password'])) {
            return $row;
        }
    }

    return null;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $role     = trim($_POST['role']);
    $login_identifier = $_POST['login_identifier'] ?? $_POST['user_id'] ?? '';
    $user_id  = strtolower(trim($login_identifier)); // Can be name, email, teacher_id, or student_id
    $password = trim($_POST['password']);

    if (empty($role) || empty($user_id) || empty($password)) {
        $message = "Please fill in all fields.";
        $messageType = "danger";
    } else {
        if ($role === 'teacher') {
            // Check Teacher Table safely
            $sql = "SELECT `teacher_id`, `full_name`, `email`, `department`, `designation`, `password` 
                    FROM `teacher` 
                    WHERE `teacher_id` = ? OR LOWER(`email`) = ? OR LOWER(`full_name`) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $user_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            $teacher = findVerifiedUser($result, $password);

            if ($teacher) {
                $_SESSION['user_id']     = $teacher['teacher_id'];
                $_SESSION['full_name']   = $teacher['full_name'];
                $_SESSION['email']       = $teacher['email'];
                $_SESSION['department']  = $teacher['department'];
                $_SESSION['designation'] = $teacher['designation'];
                $_SESSION['role']        = 'teacher';

                if (password_get_info($teacher['password'])['algoName'] === 'unknown') {
                    upgradeLegacyPassword($conn, 'teacher', 'teacher_id', $teacher['teacher_id'], $password);
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Authentication Failed: Invalid Teacher Credentials or Password.";
                $messageType = "danger";
            }
            $stmt->close();
        } else if ($role === 'student') {
            // Check Student Table safely
            $sql = "SELECT `student_id`, `full_name`, `email`, `phone`, `department`, `semester`, `teacher_id`, `password` 
                    FROM `student` 
                    WHERE `student_id` = ? OR LOWER(`email`) = ? OR LOWER(`full_name`) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $user_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            $student = findVerifiedUser($result, $password);

            if ($student) {
                $_SESSION['user_id']     = $student['student_id'];
                $_SESSION['full_name']   = $student['full_name'];
                $_SESSION['email']       = $student['email'];
                $_SESSION['phone']       = $student['phone'];
                $_SESSION['department']  = $student['department'];
                $_SESSION['semester']    = $student['semester'];
                $_SESSION['teacher_id']  = $student['teacher_id'];
                $_SESSION['role']        = 'student';

                if (password_get_info($student['password'])['algoName'] === 'unknown') {
                    upgradeLegacyPassword($conn, 'student', 'student_id', $student['student_id'], $password);
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Authentication Failed: Invalid Student Credentials or Password.";
                $messageType = "danger";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SMUCT IEMS</title>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #090d16;
            --primary: #34d399;
            --primary-glow: rgba(52, 211, 153, 0.4);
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
            padding: 30px 20px;
            position: relative;
            overflow-x: hidden;
        }

        .ambient-orb-1 {
            position: absolute;
            bottom: -100px;
            left: -100px;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(52, 211, 153, 0.15) 0%, rgba(0, 0, 0, 0) 70%);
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
            max-width: 450px;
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
            box-shadow: 0 0 20px rgba(52, 211, 153, 0.4);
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
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.2);
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.2s ease;
            box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
            margin-top: 10px;
        }
        .btn-submit:hover { opacity: 0.95; transform: translateY(-2px); }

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
        <h2>Portal Login</h2>
        <p>Enter your credentials to access dashboard</p>
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" autocomplete="off" data-clear-autofill="true">
        <div class="form-group">
            <label for="role">Login Account Type</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-user-gear icon-left"></i>
                <select id="role" name="role" required>
                    <option value="student">Student Account</option>
                    <option value="teacher">Teacher / Faculty Account</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="login_identifier">Username or Email</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-id-card icon-left"></i>
                <input type="text" id="login_identifier" name="login_identifier" autocomplete="off" required>
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-key icon-left"></i>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye toggle-password" id="togglePassword" onclick="togglePasswordVisibility('password', this)"></i>
            </div>
        </div>

        <button type="submit" name="login" class="btn-submit">
            Login to Dashboard <i class="fa-solid fa-right-to-bracket"></i>
        </button>
    </form>

    <div class="footer-link">
        Don't have an account yet?<br>
        <a href="teacher_register.php">Teacher Sign Up</a> | <a href="student_register.php">Student Sign Up</a>
    </div>
</div>

<script>
    window.addEventListener('pageshow', function () {
        const form = document.querySelector('[data-clear-autofill="true"]');
        if (!form) return;

        [0, 100, 300, 700].forEach(function (delay) {
            setTimeout(function () {
                form.querySelectorAll('input').forEach(function (input) {
                    input.value = '';
                });
            }, delay);
        });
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
