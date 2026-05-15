-- EduExam — veritabanı şeması
-- Tüm tablolar InnoDB + utf8mb4_unicode_ci. FK'ler ON DELETE CASCADE.
-- İdempotent: DROP IF EXISTS ile baştan yaratılabilir.

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS attempt_answers;
DROP TABLE IF EXISTS exam_attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS exams;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS failed_logins;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1) users — eğitmen + öğrenci ortak kullanıcı tablosu
-- ============================================================
CREATE TABLE users (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(150) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','user') NOT NULL DEFAULT 'user',
 status TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uniq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2) categories — sınav kategorileri
-- ============================================================
CREATE TABLE categories (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 name VARCHAR(80) NOT NULL,
 slug VARCHAR(80) NOT NULL,
 description TEXT,
 PRIMARY KEY (id),
 UNIQUE KEY uniq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3) exams — eğitmenin oluşturduğu sınavlar
-- ============================================================
CREATE TABLE exams (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 title VARCHAR(180) NOT NULL,
 category_id INT UNSIGNED NOT NULL,
 duration_minutes INT UNSIGNED NOT NULL,
 pass_score INT UNSIGNED NOT NULL DEFAULT 60,
 start_at DATETIME NOT NULL,
 end_at DATETIME NOT NULL,
 status ENUM('draft','active','closed') NOT NULL DEFAULT 'draft',
 created_by INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_exams_status (status),
 KEY idx_exams_category (category_id),
 CONSTRAINT fk_exams_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
 CONSTRAINT fk_exams_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4) questions — sınav soruları (4 şıklı çoktan seçmeli)
-- ============================================================
CREATE TABLE questions (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 exam_id INT UNSIGNED NOT NULL,
 question_text TEXT NOT NULL,
 option_a VARCHAR(255) NOT NULL,
 option_b VARCHAR(255) NOT NULL,
 option_c VARCHAR(255) NOT NULL,
 option_d VARCHAR(255) NOT NULL,
 correct_option ENUM('A','B','C','D') NOT NULL,
 source ENUM('manual','api') NOT NULL DEFAULT 'manual',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_questions_exam (exam_id),
 CONSTRAINT fk_questions_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5) exam_attempts — öğrencinin sınava katılımı
-- ============================================================
CREATE TABLE exam_attempts (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id INT UNSIGNED NOT NULL,
 exam_id INT UNSIGNED NOT NULL,
 started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME DEFAULT NULL,
 score INT UNSIGNED DEFAULT NULL,
 status ENUM('in_progress','completed','timeout') NOT NULL DEFAULT 'in_progress',
 PRIMARY KEY (id),
 KEY idx_attempts_user_exam (user_id, exam_id),
 KEY idx_attempts_status (status),
 CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6) attempt_answers — her sorunun her cevabı
-- UNIQUE (attempt_id, question_id) — AJAX upsert için
-- ============================================================
CREATE TABLE attempt_answers (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 attempt_id INT UNSIGNED NOT NULL,
 question_id INT UNSIGNED NOT NULL,
 selected_option ENUM('A','B','C','D') DEFAULT NULL,
 is_correct TINYINT(1) NOT NULL DEFAULT 0,
 answered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uniq_attempt_question (attempt_id, question_id),
 KEY idx_answers_attempt (attempt_id),
 CONSTRAINT fk_answers_attempt FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
 CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7) failed_logins — brute-force lockout takibi
-- ============================================================
CREATE TABLE failed_logins (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 email VARCHAR(150) NOT NULL,
 ip VARCHAR(45) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_failed_email_time (email, attempted_at),
 KEY idx_failed_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
