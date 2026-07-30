<?php
require_once 'db.php';

echo "Migrating database columns and enforcing constraints...\n";

function runQuery($conn, $sql, $successMessage)
{
    try {
        $result = $conn->query($sql);
    } catch (mysqli_sql_exception $e) {
        echo "[NOTE] " . $e->getMessage() . "\n";
        return false;
    }

    if ($result) {
        echo "[SUCCESS] " . $successMessage . "\n";
        return true;
    } else {
        echo "[NOTE] " . $conn->error . "\n";
        return false;
    }
}

function columnExists($conn, $table, $column)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total
                            FROM INFORMATION_SCHEMA.COLUMNS
                            WHERE TABLE_SCHEMA = DATABASE()
                              AND TABLE_NAME = ?
                              AND COLUMN_NAME = ?");
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)$row['total'] > 0;
}

function renameColumnIfNeeded($conn, $table, $oldColumn, $newColumn, $definition)
{
    if (columnExists($conn, $table, $oldColumn) && !columnExists($conn, $table, $newColumn)) {
        runQuery($conn, "ALTER TABLE `$table` CHANGE `$oldColumn` `$newColumn` $definition", "$table.$oldColumn renamed to $newColumn.");
    }
}

function dropForeignKeyIfExists($conn, $table, $constraint)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total
                            FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                            WHERE TABLE_SCHEMA = DATABASE()
                              AND TABLE_NAME = ?
                              AND CONSTRAINT_NAME = ?
                              AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    $stmt->bind_param("ss", $table, $constraint);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ((int)$row['total'] > 0) {
        runQuery($conn, "ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`", "$constraint foreign key dropped before migration.");
    }
}

function indexExists($conn, $table, $index)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total
                            FROM INFORMATION_SCHEMA.STATISTICS
                            WHERE TABLE_SCHEMA = DATABASE()
                              AND TABLE_NAME = ?
                              AND INDEX_NAME = ?");
    $stmt->bind_param("ss", $table, $index);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)$row['total'] > 0;
}

function foreignKeyExists($conn, $table, $constraint)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total
                            FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                            WHERE TABLE_SCHEMA = DATABASE()
                              AND TABLE_NAME = ?
                              AND CONSTRAINT_NAME = ?
                              AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    $stmt->bind_param("ss", $table, $constraint);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)$row['total'] > 0;
}

function addIndexIfNeeded($conn, $table, $index, $sql)
{
    if (indexExists($conn, $table, $index)) {
        echo "[SKIP] $table.$index already exists.\n";
        return;
    }

    runQuery($conn, $sql, "$table.$index index added.");
}

function addForeignKeyIfNeeded($conn, $table, $constraint, $sql)
{
    if (foreignKeyExists($conn, $table, $constraint)) {
        echo "[SKIP] $table.$constraint already exists.\n";
        return;
    }

    runQuery($conn, $sql, "$table.$constraint foreign key added.");
}

function hashPlainPasswords($conn, $table, $idColumn)
{
    try {
        $result = $conn->query("SELECT `$idColumn`, `password` FROM `$table`");
    } catch (mysqli_sql_exception $e) {
        echo "[NOTE] " . $e->getMessage() . "\n";
        return;
    }
    if (!$result) {
        echo "[NOTE] " . $conn->error . "\n";
        return;
    }

    $updated = 0;
    while ($row = $result->fetch_assoc()) {
        if (password_get_info($row['password'])['algoName'] === 'unknown') {
            $hash = password_hash($row['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE `$table` SET `password` = ? WHERE `$idColumn` = ?");
            $stmt->bind_param("si", $hash, $row[$idColumn]);
            $stmt->execute();
            $stmt->close();
            $updated++;
        }
    }

    echo "[SUCCESS] $updated plain text password(s) hashed in $table.\n";
}

dropForeignKeyIfExists($conn, 'student', 'student_teacher_fk');

renameColumnIfNeeded($conn, 'teacher', 'Teacher_ID', 'teacher_id', 'int(20) NOT NULL AUTO_INCREMENT');
renameColumnIfNeeded($conn, 'teacher', 'Full Name', 'full_name', 'varchar(100) NOT NULL');
renameColumnIfNeeded($conn, 'teacher', 'Department', 'department', 'varchar(20) NOT NULL');
renameColumnIfNeeded($conn, 'teacher', 'Designation', 'designation', 'varchar(40) NOT NULL');
renameColumnIfNeeded($conn, 'teacher', 'Password', 'password', 'varchar(255) NOT NULL');

renameColumnIfNeeded($conn, 'student', 'Student_ID', 'student_id', 'int(10) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Full Name', 'full_name', 'varchar(100) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Email', 'email', 'varchar(100) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Phone', 'phone', 'varchar(15) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Department', 'department', 'varchar(20) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Semester', 'semester', 'tinyint(2) NOT NULL');
renameColumnIfNeeded($conn, 'student', 'Teacher_ID', 'teacher_id', 'int(20) DEFAULT NULL');
renameColumnIfNeeded($conn, 'student', 'Password', 'password', 'varchar(255) NOT NULL');

runQuery($conn, "ALTER TABLE `teacher` MODIFY `teacher_id` int(20) NOT NULL AUTO_INCREMENT", "teacher.teacher_id set as auto increment.");
runQuery($conn, "ALTER TABLE `teacher` MODIFY `full_name` varchar(100) NOT NULL", "teacher.full_name length updated.");
runQuery($conn, "ALTER TABLE `teacher` MODIFY `email` varchar(100) NOT NULL", "teacher.email length updated.");
runQuery($conn, "ALTER TABLE `teacher` MODIFY `password` varchar(255) NOT NULL", "teacher.password supports hashed passwords.");

runQuery($conn, "ALTER TABLE `student` MODIFY `full_name` varchar(100) NOT NULL", "student.full_name length updated.");
runQuery($conn, "ALTER TABLE `student` MODIFY `semester` tinyint(2) NOT NULL", "student.semester updated.");
runQuery($conn, "ALTER TABLE `student` MODIFY `teacher_id` int(20) DEFAULT NULL", "student.teacher_id allows unassigned students.");
runQuery($conn, "ALTER TABLE `student` MODIFY `password` varchar(255) NOT NULL", "student.password supports hashed passwords.");

runQuery($conn, "DELETE t1 FROM `teacher` t1
                 INNER JOIN `teacher` t2
                 ON LOWER(t1.`email`) = LOWER(t2.`email`) AND t1.`teacher_id` > t2.`teacher_id`", "Duplicate teacher emails removed.");

runQuery($conn, "DELETE s1 FROM `student` s1
                 INNER JOIN `student` s2
                 ON LOWER(s1.`email`) = LOWER(s2.`email`) AND s1.`student_id` > s2.`student_id`", "Duplicate student emails removed.");

addIndexIfNeeded($conn, 'teacher', 'unique_teacher_email', "ALTER TABLE `teacher` ADD UNIQUE INDEX `unique_teacher_email` (`email`)");
addIndexIfNeeded($conn, 'student', 'unique_student_email', "ALTER TABLE `student` ADD UNIQUE INDEX `unique_student_email` (`email`)");
addIndexIfNeeded($conn, 'student', 'teacher_id', "ALTER TABLE `student` ADD INDEX `teacher_id` (`teacher_id`)");
addForeignKeyIfNeeded($conn, 'student', 'student_teacher_fk', "ALTER TABLE `student` ADD CONSTRAINT `student_teacher_fk` FOREIGN KEY (`teacher_id`) REFERENCES `teacher` (`teacher_id`) ON DELETE SET NULL ON UPDATE CASCADE");

hashPlainPasswords($conn, 'teacher', 'teacher_id');
hashPlainPasswords($conn, 'student', 'student_id');

echo "Database migration complete!\n";
?>
