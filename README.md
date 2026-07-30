# SMUCT IEMS - Teacher Student Management System

This is a PHP and MySQL based DBMS course project for Shanto-Mariam University of Creative Technology.

## Features

- Teacher registration with auto-generated Teacher ID
- Student registration with selected Teacher ID/advisor
- Teacher and student login
- Role-based dashboard
- Teacher dashboard shows assigned students
- Student dashboard shows assigned teacher/advisor details
- Teacher can remove a student from the assigned list without deleting the student account
- Duplicate email and student ID validation
- Password hashing with PHP `password_hash()`
- Snake case database columns, for example `full_name`, `teacher_id`, `student_id`
- Foreign key relation from `student.teacher_id` to `teacher.teacher_id`
- Profile update and delete options
- Confirm password validation during registration
- Clear warning when student registration is attempted before any teacher exists
- ER diagram included in `ER_DIAGRAM.md`
- GitHub submission guide included in `SUBMISSION_GUIDE_BN.md`

## Technologies

- PHP
- MySQL / MariaDB
- HTML, CSS
- XAMPP

## Database Setup

1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin.
3. Create/import the database using `schema.sql`.
4. Keep the project folder inside `xampp/htdocs`.
5. Visit:

```text
http://localhost/smuct_iems/
```

## Database Name

The project currently uses this database name:

```text
smuct iems
```

If you change the database name, update it in `db.php`.

## Default Flow

1. Register a teacher first.
2. Copy or remember the generated Teacher ID.
3. Register a student and select the assigned teacher.
4. Login as teacher or student from `login.php`.

## ER Diagram

See the database relationship diagram:

```text
ER_DIAGRAM.md
```

## Screenshots

Add project screenshots inside:

```text
docs/screenshots/
```

Recommended screenshot files:

| Page | File |
| --- | --- |
| Home page | `docs/screenshots/home.png` |
| Teacher registration | `docs/screenshots/teacher-registration.png` |
| Student registration | `docs/screenshots/student-registration.png` |
| Login | `docs/screenshots/login.png` |
| Teacher dashboard | `docs/screenshots/teacher-dashboard.png` |

## Submission Guide

For a Bangla setup and GitHub submission checklist, see:

```text
SUBMISSION_GUIDE_BN.md
```

## Existing Database Fix

If you already created the database during lab class, run this once from browser:

```text
http://localhost/smuct_iems/fix_database.php
```

It updates column sizes, unique indexes, and the teacher-student relation.

The migration also renames old lab columns such as `Full Name`, `Teacher_ID`, `Student_ID`, and `Password` to proper snake_case names.
