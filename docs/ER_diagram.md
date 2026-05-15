# EduExam — Veritabanı ER Diyagramı

`edu_exam` veritabanı 7 tablodan oluşur (6 ana + 1 brute-force log).

```mermaid
erDiagram
    users ||--o{ exams : "creates"
    users ||--o{ exam_attempts : "takes"
    categories ||--o{ exams : "groups"
    exams ||--o{ questions : "contains"
    exams ||--o{ exam_attempts : "is_attempted"
    exam_attempts ||--o{ attempt_answers : "records"
    questions ||--o{ attempt_answers : "answered_in"

    users {
        int id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        enum role "admin|user"
        tinyint status
        datetime created_at
    }
    categories {
        int id PK
        varchar name
        varchar slug UK
        text description
    }
    exams {
        int id PK
        varchar title
        int category_id FK
        int duration_minutes
        int pass_score
        datetime start_at
        datetime end_at
        enum status "draft|active|closed"
        int created_by FK
    }
    questions {
        int id PK
        int exam_id FK
        text question_text
        varchar option_a
        varchar option_b
        varchar option_c
        varchar option_d
        enum correct_option "A|B|C|D"
        enum source "manual|api"
    }
    exam_attempts {
        int id PK
        int user_id FK
        int exam_id FK
        datetime started_at
        datetime finished_at
        int score
        enum status "in_progress|completed|timeout"
    }
    attempt_answers {
        int id PK
        int attempt_id FK
        int question_id FK
        enum selected_option "A|B|C|D|NULL"
        tinyint is_correct
    }
    failed_logins {
        int id PK
        varchar email
        varchar ip
        datetime attempted_at
    }
```

## İlişki notları
- Tüm FK'ler `ON DELETE CASCADE`.
- `attempt_answers(attempt_id, question_id)` üzerinde UNIQUE — AJAX upsert için.
- `failed_logins` ilişkisel değil, brute-force lockout takip dizini (`email`, `attempted_at` indexli).
- `categories ↔ exams` n:1 — bir kategori birden fazla sınava ev sahipliği yapar.
