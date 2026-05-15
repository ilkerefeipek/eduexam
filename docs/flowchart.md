# EduExam — Süreç Akışı

Kaynak doküman Bölüm 6 — iki rolün uçtan uca akışı.

## 1. Genel giriş + rol yönlendirme

```mermaid
flowchart TD
    Start([Başlangıç]) --> Login["/auth/login.php"]
    Login --> Verify{Bilgiler doğru mu?}
    Verify -- Hayır --> Lockout{5x yanlış mı?}
    Lockout -- Evet --> Wait["15 dk lockout"]
    Lockout -- Hayır --> Login
    Verify -- Evet --> Regen[session_regenerate_id]
    Regen --> Role{role = admin?}
    Role -- Evet --> AdminDash["/admin/dashboard.php"]
    Role -- Hayır --> UserDash["/user/dashboard.php"]
```

## 2. Öğrenci sınav döngüsü

```mermaid
flowchart TD
    Dash["/user/dashboard.php"] --> Avail["/user/available_exams.php"]
    Avail --> Start["/user/exam_start.php?exam_id=X"]
    Start --> CreateAttempt[(INSERT exam_attempts)]
    CreateAttempt --> Play["/user/exam_play.php?attempt_id=Y"]
    Play --> Timer{Süre bitti mi?}
    Timer -- Hayır --> Click[Şık tıkla]
    Click --> AjaxSave["fetch /api/save_answer.php"]
    AjaxSave --> Play
    Timer -- Evet --> Finish["fetch /api/finish_exam.php"]
    Click -.->|Bitir butonu| Finish
    Finish --> Result["/user/exam_result.php?attempt_id=Y"]
    Result --> History["/user/history.php"]
```

## 3. Eğitmen sınav yönetimi

```mermaid
flowchart TD
    AdminDash["/admin/dashboard.php"] --> List["/admin/exams_list.php"]
    List --> Create["/admin/exam_create.php"]
    List --> Edit["/admin/exam_edit.php?exam_id=X"]
    Create --> QMgr["/admin/question_manager.php?exam_id=X"]
    Edit --> QMgr
    QMgr --> Manual[Manuel soru ekle]
    QMgr --> TriviaAPI["fetch /api/fetch_trivia.php"]
    TriviaAPI --> QMgr
    List --> Results["/admin/results_overview.php"]
    Results --> Stats["/admin/statistics.php"]
```
