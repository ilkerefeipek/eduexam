# EduExam — Sunum İçin 3 Kritik Akış

Bu üç akış, sınıf sunumunda **kodla birlikte** açıklanacak. Her biri için sequence diyagramı + ilgili dosya/fonksiyon referansları aşağıdadır. Detaylı implementasyon, 4 ve 6'da yapılır.

## 1) Login + role-based redirect

```mermaid
sequenceDiagram
 participant U as Kullanıcı (tarayıcı)
 participant L as auth/login.php
 participant S as PHP Session
 participant D as MySQL
 U->>L: POST email + password + CSRF
 L->>L: csrf_verify()
 L->>D: SELECT * FROM users WHERE email=?
 D-->>L: user satırı (veya null)
 L->>L: password_verify($pwd, $hash)
 L->>D: INSERT failed_logins (yanlışsa)
 L->>S: session_regenerate_id(true)
 L->>S: $_SESSION['user'] = [id, full_name, email, role]
 L-->>U: 302 → admin/dashboard.php veya user/dashboard.php
```

**Anahtar dosya/fonksiyonlar:**
- `auth/login.php` — handler
- `includes/auth.php::require_login()` — koruma
- `data/schema.sql` (users tablosu)

## 2) AJAX cevap kaydı (sınav anı)

```mermaid
sequenceDiagram
 participant U as Öğrenci
 participant E as user/exam_play.php
 participant A as assets/js/ajax.js::saveAnswer
 participant S as api/save_answer.php
 participant D as MySQL
 U->>E: Şık radio tıklaması
 E->>A: change event
 A->>A: debounce 300ms
 A->>S: POST attempt_id, question_id, option, CSRF
 S->>S: require_login() + CSRF verify
 S->>D: SELECT exam_attempts WHERE id=? AND user_id=? AND status='in_progress'
 D-->>S: attempt satırı (yetki onayı)
 S->>D: INSERT... ON DUPLICATE KEY UPDATE attempt_answers
 D-->>S: ok
 S-->>A: JSON {success: true}
 A-->>U: navigator butonu mavi (cevaplandı)
```

**Anahtar dosya/fonksiyonlar:**
- `assets/js/ajax.js::saveAnswer()`
- `api/save_answer.php`
- `attempt_answers(attempt_id, question_id)` UNIQUE — upsert için

### Gerçek implementasyon dosyaları
- **`user/exam_play.php`** — server-side render: attempt validate, sorular fetch, kalan süre hesaplama, `window.EDUEXAM_STATE` JSON embed
- **`assets/js/ajax.js::saveAnswer(questionId, selectedOption)`** — fetch POST, JSON gövde, CSRF embed, `EduexamAjax` namespace
- **`assets/js/exam-navigator.js`** — şık `change` event → `debouncedSave(qid, opt)` (300ms) → 1 retry; navigator button `is-answered` toggle
- **`api/save_answer.php`** — CSRF + ownership + status + süre kontrol, `attempt_answers` upsert (`ON DUPLICATE KEY UPDATE`)
- **`attempt_answers(attempt_id, question_id)` UNIQUE** — upsert için

## 3) Otomatik puanlama

```mermaid
sequenceDiagram
 participant U as Öğrenci (veya timer)
 participant F as api/finish_exam.php
 participant D as MySQL
 participant R as user/exam_result.php
 U->>F: POST attempt_id + CSRF
 F->>F: require_login() + CSRF verify
 F->>D: SELECT exam_attempts owner check
 F->>D: SELECT q.id, q.correct_option, a.selected_option FROM questions q LEFT JOIN attempt_answers a ON a.question_id=q.id AND a.attempt_id=? WHERE q.exam_id=?
 D-->>F: tüm sorular + öğrenci cevapları
 F->>F: foreach: correct_count, wrong_count, empty_count
 F->>F: score = (correct/total)*100
 F->>D: UPDATE exam_attempts SET status='completed', finished_at=NOW(), score=?
 F->>D: UPDATE attempt_answers SET is_correct = (selected_option = correct_option)
 F-->>U: JSON {success, score, correct, wrong, empty, passed}
 U-->>R: redirect (JS) exam_result.php?attempt_id=Y
```

**Anahtar dosya/fonksiyonlar:**
- `api/finish_exam.php` — scoring engine
- `user/exam_result.php` — sonuç render
- SQL JOIN puanlamanın kalbi; `LEFT JOIN` boş cevapları yakalar

### Gerçek implementasyon dosyaları
- **Finish trigger**: `assets/js/exam-navigator.js::finishBtn click` (kullanıcı) veya `assets/js/exam-timer.js::autoFinish` (süre bitince)
- **`assets/js/ajax.js::finishExam()`** — POST `/api/finish_exam.php`
- **`api/finish_exam.php`** transaction içinde:
 1. `UPDATE attempt_answers SET is_correct = (selected_option = correct_option)` (JOIN questions)
 2. `SELECT total / correct / wrong` tally
 3. `score = round((correct / total) * 100)`
 4. `UPDATE exam_attempts SET status="completed", finished_at=NOW(), score=?`
- **`user/exam_result.php`** — JS yanıt sonrası `window.location.href` ile redirect (`exam-navigator.js` veya `exam-timer.js`)
