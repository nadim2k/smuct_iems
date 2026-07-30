# ER Diagram

```mermaid
erDiagram
    TEACHER ||--o{ STUDENT : advises

    TEACHER {
        int teacher_id PK
        varchar full_name
        varchar email UK
        varchar department
        varchar designation
        varchar password
    }

    STUDENT {
        int student_id PK
        varchar full_name
        varchar email UK
        varchar phone
        varchar department
        tinyint semester
        int teacher_id FK "nullable"
        varchar password
    }
```

## Relationship

One teacher can advise many students. Every student selects one registered teacher during registration. If a teacher removes a student from the assigned list, only `student.teacher_id` becomes `NULL`; the student account remains active and the student can still log in.

```text
teacher.teacher_id  ->  student.teacher_id
```
