<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$result = $conn->query("SELECT t.`teacher_id`, t.`full_name`, t.`email`, t.`department`, t.`designation`, COUNT(s.`student_id`) AS student_count
                        FROM `teacher` t
                        LEFT JOIN `student` s ON t.`teacher_id` = s.`teacher_id`
                        GROUP BY t.`teacher_id`, t.`full_name`, t.`email`, t.`department`, t.`designation`
                        ORDER BY t.`full_name` ASC");
$teachers = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Teachers - SMUCT IEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: #0f172a; color: #f8fafc; min-height: 100vh; padding: 30px 20px; }
        .container { max-width: 1050px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; }
        h1 { color: #38bdf8; font-size: 26px; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 8px; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; background: #334155; }
        .btn-primary { background: #0284c7; }
        .btn-danger { background: #dc2626; }
        .card { background: rgba(30, 41, 59, 0.75); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 22px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td { padding: 12px; border-bottom: 1px solid #334155; text-align: left; font-size: 14px; }
        th { color: #38bdf8; background: #1e293b; }
        .actions { display: flex; gap: 8px; }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>All Teachers</h1>
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Teacher ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Students</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($teacher['teacher_id']); ?></td>
                        <td><?php echo htmlspecialchars($teacher['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                        <td><?php echo htmlspecialchars($teacher['department']); ?></td>
                        <td><?php echo htmlspecialchars($teacher['designation']); ?></td>
                        <td><?php echo htmlspecialchars($teacher['student_count']); ?></td>
                        <td>
                            <?php if (currentUserRole() === 'teacher' && (int)$_SESSION['user_id'] === (int)$teacher['teacher_id']): ?>
                                <div class="actions">
                                    <a class="btn btn-primary" href="edit_teacher.php">Update</a>
                                    <a class="btn btn-danger" href="delete_teacher.php" onclick="return confirm('Delete your teacher account?');">Delete</a>
                                </div>
                            <?php else: ?>
                                View only
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
