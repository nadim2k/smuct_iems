<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$role = currentUserRole();

if ($role === 'teacher') {
    $stmt = $conn->prepare("SELECT s.`student_id`, s.`full_name`, s.`email`, s.`phone`, s.`department`, s.`semester`, s.`teacher_id`, t.`full_name` AS teacher_name
                            FROM `student` s
                            LEFT JOIN `teacher` t ON s.`teacher_id` = t.`teacher_id`
                            WHERE s.`teacher_id` = ?
                            ORDER BY s.`semester` ASC, s.`full_name` ASC");
    $stmt->bind_param("i", $_SESSION['user_id']);
} else {
    $stmt = $conn->prepare("SELECT s.`student_id`, s.`full_name`, s.`email`, s.`phone`, s.`department`, s.`semester`, s.`teacher_id`, t.`full_name` AS teacher_name
                            FROM `student` s
                            LEFT JOIN `teacher` t ON s.`teacher_id` = t.`teacher_id`
                            WHERE s.`student_id` = ?
                            ORDER BY s.`full_name` ASC");
    $stmt->bind_param("i", $_SESSION['user_id']);
}

$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Students - SMUCT IEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: #0f172a; color: #f8fafc; min-height: 100vh; padding: 30px 20px; }
        .container { max-width: 1100px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; }
        h1 { color: #38bdf8; font-size: 26px; }
        a { color: inherit; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; background: #334155; }
        .btn-primary { background: #0284c7; }
        .btn-danger { background: #dc2626; }
        .card { background: rgba(30, 41, 59, 0.75); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 22px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 820px; }
        th, td { padding: 12px; border-bottom: 1px solid #334155; text-align: left; font-size: 14px; }
        th { color: #38bdf8; background: #1e293b; }
        .actions { display: flex; gap: 8px; }
        .muted { color: #94a3b8; }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1><?php echo $role === 'teacher' ? 'My Assigned Students' : 'My Student Profile'; ?></h1>
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </div>

    <div class="card">
        <?php if (count($students) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Semester</th>
                        <th>Teacher</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            <td><?php echo htmlspecialchars($student['department']); ?></td>
                            <td><?php echo htmlspecialchars($student['semester']); ?></td>
                            <td><?php echo htmlspecialchars($student['teacher_name'] ?? 'Not Found'); ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-primary" href="edit_student.php?id=<?php echo urlencode($student['student_id']); ?>">Update</a>
                                    <?php if ($role === 'teacher'): ?>
                                        <a class="btn btn-danger" href="delete_student.php?id=<?php echo urlencode($student['student_id']); ?>" onclick="return confirm('Remove this student from your assigned list? The student account will not be deleted.');">Delete from List</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">No student record found.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
