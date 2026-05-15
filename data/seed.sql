-- EduExam — fiktif veri
-- Şifreler: eğitmen=Egitmen123! ; tüm öğrenciler=Ogrenci123!
-- Hash'ler password_hash(PASSWORD_BCRYPT) ile apply_sql.php tarafından üretilir.

START TRANSACTION;

-- Temizlik — idempotent re-seed (yeniden seed gerekirse)
DELETE FROM attempt_answers;
DELETE FROM exam_attempts;
DELETE FROM questions;
DELETE FROM exams;
DELETE FROM categories;
DELETE FROM failed_logins;
DELETE FROM users;
ALTER TABLE users           AUTO_INCREMENT = 1;
ALTER TABLE categories      AUTO_INCREMENT = 1;
ALTER TABLE exams           AUTO_INCREMENT = 1;
ALTER TABLE questions       AUTO_INCREMENT = 1;
ALTER TABLE exam_attempts   AUTO_INCREMENT = 1;
ALTER TABLE attempt_answers AUTO_INCREMENT = 1;

-- ============================================================
-- USERS — 1 admin + 3 öğrenci
-- ============================================================
INSERT INTO users (full_name, email, password_hash, role, status) VALUES
('Mustafa Volkan Güngör', 'egitmen@eduexam.local',  '__ADMIN_HASH__', 'admin', 1),
('Ahmet Demir',           'ogrenci1@eduexam.local', '__USER_HASH__',  'user',  1),
('Ayşe Yılmaz',           'ogrenci2@eduexam.local', '__USER_HASH__',  'user',  1),
('Mehmet Kaya',           'ogrenci3@eduexam.local', '__USER_HASH__',  'user',  1);

-- ============================================================
-- CATEGORIES — 5 kategori
-- ============================================================
INSERT INTO categories (name, slug, description) VALUES
('Programlama',   'programlama',   'Yazılım geliştirme ve programlama dilleri'),
('Genel Kültür',  'genel-kultur',  'Tarih, coğrafya, kültür ve sanat'),
('Matematik',     'matematik',     'Temel ve ileri matematik'),
('Bilim',         'bilim',         'Fizik, kimya, biyoloji ve doğa bilimleri'),
('Spor',          'spor',          'Spor dalları, kurallar ve sporcular');

-- ============================================================
-- EXAMS — 2 sınav (biri taslak, biri aktif)
-- ============================================================
INSERT INTO exams (title, category_id, duration_minutes, pass_score, start_at, end_at, status, created_by) VALUES
('JavaScript Temelleri Quiz',  1, 30, 60, '2026-05-10 09:00:00', '2026-06-30 23:59:59', 'active', 1),
('Genel Kültür Sınavı',         2, 20, 50, '2026-06-01 10:00:00', '2026-07-15 23:59:59', 'draft',  1);

-- ============================================================
-- QUESTIONS — JS Quiz (10 soru)
-- ============================================================
INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, source) VALUES
(1, 'JavaScript''te değişken tanımlamak için kullanılmayan anahtar sözcük hangisidir?', 'var', 'let', 'const', 'define', 'D', 'manual'),
(1, '"==" ve "===" operatörleri arasındaki temel fark nedir?', 'Hiç fark yok', 'Tip kontrolü', 'Sıralama', 'Atama', 'B', 'manual'),
(1, 'Aşağıdakilerden hangisi bir JavaScript veri tipi DEĞİLDİR?', 'string', 'integer', 'boolean', 'undefined', 'B', 'manual'),
(1, 'Bir diziye eleman EKLEMEK için kullanılan method hangisidir?', 'push()', 'pop()', 'shift()', 'slice()', 'A', 'manual'),
(1, '"typeof null" ifadesinin sonucu nedir?', '"null"', '"undefined"', '"object"', '"boolean"', 'C', 'manual'),
(1, 'Fonksiyon ifadesi (function expression) ile fonksiyon bildirimi (function declaration) arasındaki fark hangi kavramla açıklanır?', 'Closure', 'Hoisting', 'Currying', 'Recursion', 'B', 'manual'),
(1, 'Aşağıdaki ifadelerden hangisi DOĞRUDUR?', 'JS senkron çalışır', 'JS tek thread''lidir', 'JS çoklu thread çalışır', 'JS yalnız sunucu tarafıdır', 'B', 'manual'),
(1, 'fetch() API''si hangi tür sonuç döndürür?', 'Array', 'Promise', 'String', 'Object', 'B', 'manual'),
(1, 'Arrow fonksiyonlarda "this" davranışı nasıldır?', 'Global''e bağlıdır', 'Tanımlandığı scope''a bağlıdır', 'Yoktur', 'Çağıran kişiye bağlıdır', 'B', 'manual'),
(1, 'JSON.parse() ne işe yarar?', 'JSON string''i nesneye çevirir', 'Nesneyi string''e çevirir', 'JSON dosyası okur', 'JSON sunucuya gönderir', 'A', 'manual');

-- ============================================================
-- QUESTIONS — Genel Kültür Sınavı (10 soru)
-- ============================================================
INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, source) VALUES
(2, 'Türkiye Cumhuriyeti hangi yıl ilan edilmiştir?', '1920', '1923', '1938', '1950', 'B', 'manual'),
(2, 'Ankara hangi bölgede yer alır?', 'Marmara', 'Ege', 'İç Anadolu', 'Karadeniz', 'C', 'manual'),
(2, '"Çalıkuşu" romanının yazarı kimdir?', 'Halit Ziya Uşaklıgil', 'Reşat Nuri Güntekin', 'Yakup Kadri Karaosmanoğlu', 'Sabahattin Ali', 'B', 'manual'),
(2, 'Mona Lisa tablosu hangi müzede sergilenmektedir?', 'Uffizi', 'Louvre', 'Prado', 'British Museum', 'B', 'manual'),
(2, 'Dünyanın en uzun nehri hangisidir?', 'Amazon', 'Nil', 'Mississippi', 'Yangtze', 'B', 'manual'),
(2, 'Periyodik tablonun ilk elementi nedir?', 'Helyum', 'Oksijen', 'Hidrojen', 'Karbon', 'C', 'manual'),
(2, 'Olimpiyat halkalarının sayısı kaçtır?', '4', '5', '6', '7', 'B', 'manual'),
(2, '"Güneş Tutulması" hangi olay sırasında gerçekleşir?', 'Ay Dünya ile Güneş arasına girer', 'Dünya Ay ile Güneş arasına girer', 'Güneş kaybolur', 'Ay söner', 'A', 'manual'),
(2, 'En küçük gezegen hangisidir?', 'Mars', 'Merkür', 'Venüs', 'Plüton', 'B', 'manual'),
(2, 'Telefon kim tarafından icat edilmiştir?', 'Edison', 'Bell', 'Tesla', 'Marconi', 'B', 'manual');

-- ============================================================
-- EXAM_ATTEMPTS — 2 tamamlanmış attempt (Ahmet ve Ayşe JS Quiz)
-- ============================================================
INSERT INTO exam_attempts (user_id, exam_id, started_at, finished_at, score, status) VALUES
(2, 1, '2026-05-11 14:00:00', '2026-05-11 14:18:00', 70, 'completed'),
(3, 1, '2026-05-11 15:30:00', '2026-05-11 15:55:00', 50, 'completed');

-- ============================================================
-- ATTEMPT_ANSWERS — Ahmet (7 doğru, 2 yanlış, 1 boş)
-- ============================================================
INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct) VALUES
(1, 1,  'D', 1),
(1, 2,  'B', 1),
(1, 3,  'B', 1),
(1, 4,  'A', 1),
(1, 5,  'B', 0),
(1, 6,  'B', 1),
(1, 7,  'B', 1),
(1, 8,  'B', 1),
(1, 9,  'A', 0),
(1, 10, NULL, 0);

-- ATTEMPT_ANSWERS — Ayşe (5 doğru, 4 yanlış, 1 boş)
INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct) VALUES
(2, 1,  'D', 1),
(2, 2,  'B', 1),
(2, 3,  'A', 0),
(2, 4,  'A', 1),
(2, 5,  'B', 0),
(2, 6,  'A', 0),
(2, 7,  'B', 1),
(2, 8,  'C', 0),
(2, 9,  'B', 1),
(2, 10, NULL, 0);

COMMIT;
