<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'], $_SESSION['role']) || !in_array($_SESSION['role'], ['teacher', 'student'], true)) {
    session_unset();
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$email = $_SESSION['email'];
$department = $_SESSION['department'];

$teacher_details = null;
$assigned_students = [];

if ($role === 'teacher') {
    $designation = $_SESSION['designation'];
    
    // Fetch assigned students for this teacher
    $stmt = $conn->prepare("SELECT `student_id`, `full_name`, `email`, `phone`, `department`, `semester` FROM `student` WHERE `teacher_id` = ? ORDER BY `semester` ASC, `full_name` ASC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $assigned_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else if ($role === 'student') {
    $stmt = $conn->prepare("SELECT `full_name`, `email`, `phone`, `department`, `semester`, `teacher_id` FROM `student` WHERE `student_id` = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $student_details = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student_details) {
        session_unset();
        header("Location: login.php");
        exit();
    }

    $full_name = $student_details['full_name'];
    $email = $student_details['email'];
    $department = $student_details['department'];
    $phone = $student_details['phone'];
    $semester = $student_details['semester'];
    $teacher_id = $student_details['teacher_id'];

    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;
    $_SESSION['phone'] = $phone;
    $_SESSION['department'] = $department;
    $_SESSION['semester'] = $semester;
    $_SESSION['teacher_id'] = $teacher_id;

    // Fetch assigned teacher details
    if ($teacher_id !== null) {
        $stmt = $conn->prepare("SELECT `teacher_id`, `full_name`, `email`, `department`, `designation` FROM `teacher` WHERE `teacher_id` = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $teacher_details = $res->fetch_assoc();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SMUCT IEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body {
            background: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            padding: 30px 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 20px 30px;
            border-radius: 16px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 24px; color: #38bdf8; }
        .header .user-info { font-size: 14px; color: #94a3b8; }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-back {
            padding: 10px 18px;
            background: #334155;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-back:hover { background: #475569; }
        .btn-logout {
            padding: 10px 18px;
            background: #ef4444;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-logout:hover { background: #dc2626; }
        .card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .card h2 { font-size: 20px; color: #38bdf8; margin-bottom: 15px; border-bottom: 1px solid #334155; padding-bottom: 10px; }
        .profile-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .profile-item label { display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        .profile-item p { font-size: 16px; font-weight: 600; color: #f8fafc; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #334155; font-size: 14px; }
        th { background: #1e293b; color: #38bdf8; font-weight: 600; }
        tr:hover { background: rgba(51, 65, 85, 0.4); }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-teacher { background: rgba(14, 165, 233, 0.2); color: #38bdf8; border: 1px solid #38bdf8; }
        .badge-student { background: rgba(168, 85, 247, 0.2); color: #c084fc; border: 1px solid #c084fc; }
        .actions-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; }
        .btn-action {
            display: inline-block;
            padding: 10px 14px;
            background: #0284c7;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-secondary { background: #334155; }
        .btn-danger { background: #dc2626; }
        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h1>Dashboard</h1>
            <p class="user-info">Welcome back, <strong><?php echo htmlspecialchars($full_name); ?></strong> 
               <span class="badge badge-<?php echo $role; ?>"><?php echo ucfirst($role); ?></span>
            </p>
        </div>
        <div class="header-actions">
            <a href="index.php" class="btn-back">Back to Home</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <?php if (!empty($_SESSION['delete_teacher_error'])): ?>
        <div class="alert"><?php echo htmlspecialchars($_SESSION['delete_teacher_error']); unset($_SESSION['delete_teacher_error']); ?></div>
    <?php endif; ?>

    <div class="actions-bar">
        <a class="btn-action" href="all_students.php">Show Students</a>
        <a class="btn-action btn-secondary" href="all_teachers.php">Show Teachers</a>
        <?php if ($role === 'teacher'): ?>
            <a class="btn-action" href="edit_teacher.php">Update My Teacher Profile</a>
            <a class="btn-action btn-danger" href="delete_teacher.php" onclick="return confirm('Delete your teacher account?');">Delete My Teacher Account</a>
        <?php else: ?>
            <a class="btn-action" href="edit_student.php">Update My Student Profile</a>
        <?php endif; ?>
    </div>

    <!-- My Profile Card -->
    <div class="card">
        <h2>My Profile</h2>
        <div class="profile-grid">
            <div class="profile-item">
                <label><?php echo $role === 'teacher' ? 'Teacher ID' : 'Student ID'; ?></label>
                <p><?php echo htmlspecialchars($user_id); ?></p>
            </div>
            <div class="profile-item">
                <label>Full Name</label>
                <p><?php echo htmlspecialchars($full_name); ?></p>
            </div>
            <div class="profile-item">
                <label>Email</label>
                <p><?php echo htmlspecialchars($email); ?></p>
            </div>
            <div class="profile-item">
                <label>Department</label>
                <p><?php echo htmlspecialchars($department); ?></p>
            </div>
            <?php if ($role === 'teacher'): ?>
                <div class="profile-item">
                    <label>Designation</label>
                    <p><?php echo htmlspecialchars($designation); ?></p>
                </div>
            <?php else: ?>
                <div class="profile-item">
                    <label>Phone</label>
                    <p><?php echo htmlspecialchars($phone); ?></p>
                </div>
                <div class="profile-item">
                    <label>Semester</label>
                    <p><?php echo htmlspecialchars($semester); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Role-Specific Content -->
    <?php if ($role === 'teacher'): ?>
        <div class="card">
            <h2>Assigned Students List (<?php echo count($assigned_students); ?>)</h2>
            <?php if (count($assigned_students) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assigned_students as $st): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($st['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($st['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($st['email']); ?></td>
                                <td><?php echo htmlspecialchars($st['phone']); ?></td>
                                <td><?php echo htmlspecialchars($st['department']); ?></td>
                                <td>Semester <?php echo htmlspecialchars($st['semester']); ?></td>
                                <td>
                                    <a class="btn-action" href="edit_student.php?id=<?php echo urlencode($st['student_id']); ?>">Update</a>
                                    <a class="btn-action btn-danger" href="delete_student.php?id=<?php echo urlencode($st['student_id']); ?>" onclick="return confirm('Remove this student from your assigned list? The student account will not be deleted.');">Delete from List</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #94a3b8; font-size: 14px;">No students have registered under your Teacher ID yet.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <h2>My Assigned Teacher / Advisor Details</h2>
            <?php if ($teacher_details): ?>
                <div class="profile-grid">
                    <div class="profile-item">
                        <label>Teacher ID</label>
                        <p><?php echo htmlspecialchars($teacher_details['teacher_id']); ?></p>
                    </div>
                    <div class="profile-item">
                        <label>Teacher Name</label>
                        <p><?php echo htmlspecialchars($teacher_details['full_name']); ?></p>
                    </div>
                    <div class="profile-item">
                        <label>Email</label>
                        <p><?php echo htmlspecialchars($teacher_details['email']); ?></p>
                    </div>
                    <div class="profile-item">
                        <label>Designation</label>
                        <p><?php echo htmlspecialchars($teacher_details['designation']); ?></p>
                    </div>
                    <div class="profile-item">
                        <label>Department</label>
                        <p><?php echo htmlspecialchars($teacher_details['department']); ?></p>
                    </div>
                </div>
            <?php else: ?>
                <p style="color: #fbbf24; font-size: 14px;">No teacher is assigned right now. Please update your profile and select an advisor.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
