# EduExam — Online Sınav ve Değerlendirme Platformu

> MBP214 Web Programlama dönem sonu projesi — İlker Efe İpek (20232425024)

PHP 8 + MySQL + Vanilla JavaScript ES6 + Bootstrap 5 + AdminLTE 3 + Chart.js 4 ile geliştirilen, eğitmen ve öğrenci rollerinde tam akışlı online sınav uygulaması.

## Özellikler

- Rol bazlı erişim (eğitmen / öğrenci) — session yönetimi + brute-force lockout (5 deneme / 15 dk)
- Sınav ve soru CRUD (4 şıklı çoktan seçmeli)
- Open Trivia DB API ile hazır soru import (manuel ekleme de desteklenir)
- Süreli sınav çözme — JS geri sayım sayacı (mm:ss) + AJAX otomatik cevap kaydı
- Otomatik puanlama (server-side SQL JOIN) + Chart.js raporlama (4 grafik + 3 KPI kart)
- Öğrenci için puan grafiği (line chart) ve filtrelenebilir geçmiş sınav listesi
- Mobil uyumlu (Bootstrap 5 grid)
- Türkçe arayüz
- WCAG 2.2 AA erişilebilirlik (16/16 sayfa moderate+ violation = 0)

## Kurulum

### Önkoşullar
- XAMPP (Apache + MySQL 8 + PHP 8.0+)
- Modern tarayıcı (Chrome / Firefox / Edge son sürüm)

### Adımlar

1. **Klonla veya kopyala:**
   ```
   <repo veya zip içeriğini>  C:\xampp\htdocs\eduexam
   ```

2. **XAMPP'ı başlat** — Apache ve MySQL servisleri aktif olmalı.

3. **Veritabanını kur:**
   ```
   "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE edu_exam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   "C:\xampp\php\php.exe" data\apply_sql.php data\schema.sql
   "C:\xampp\php\php.exe" data\apply_sql.php data\seed.sql
   ```

   > `apply_sql.php` PDO ile çalışır; MySQL 8 `caching_sha2_password` plugin uyumlu (MariaDB CLI uyumsuzluğunu by-pass eder).

4. **Tarayıcıdan aç:** http://localhost/eduexam/

5. **Test hesapları:**
   - Eğitmen: `egitmen@eduexam.local` / `Egitmen123!`
   - Öğrenci 1: `ogrenci1@eduexam.local` / `Ogrenci123!`
   - Öğrenci 2: `ogrenci2@eduexam.local` / `Ogrenci123!`
   - Öğrenci 3: `ogrenci3@eduexam.local` / `Ogrenci123!`

## Dosya yapısı

```
eduexam/
├── index.php              (anasayfa + rol bazlı yönlendirme)
├── config/                (PDO bağlantısı + sabitler)
├── includes/              (header, footer, auth guard, helpers)
├── auth/                  (register, login, logout)
├── admin/                 (eğitmen sayfaları — AdminLTE 3 tabanlı)
├── user/                  (öğrenci sayfaları — Bootstrap 5)
├── api/                   (AJAX JSON endpoint'leri: save_answer, finish_exam, fetch_trivia, chart_data, csrf_token)
├── assets/
│   ├── css/               (style.css, admin.css, user.css, exam.css, result.css)
│   ├── js/                (app.js, exam-timer.js, exam-navigator.js, ajax.js, charts.js)
│   ├── fonts/             (Inter + Poppins lokal, fonts.css)
│   └── vendor/            (AdminLTE 3, Bootstrap 5, Bootstrap Icons, Font Awesome 6, Chart.js 4)
├── data/                  (schema.sql, seed.sql, exam_sample.json, apply_sql.php)
├── docs/                  (ER diyagramı, flowchart, sunum demo scripti, kritik akışlar)
└── tests/                 (Playwright E2E + PHP unit)
```

Detaylı ER diyagramı: [`docs/ER_diagram.md`](docs/ER_diagram.md) + [`docs/ER_diagram.png`](docs/ER_diagram.png)
Süreç akış şemaları: [`docs/flowchart.md`](docs/flowchart.md) + [`docs/flowchart.png`](docs/flowchart.png)

## Demo akışı (sunum için)

Adım-adım sunum scripti: **[`docs/demo-script.md`](docs/demo-script.md)** (10-15 dk, 6 bölüm).

Tek komutla uçtan uca otomatik kanıt — demo akışının çalıştığını gösterir:

```bash
cd tests
npm install        # ilk kez gerekirse
npx playwright test e2e/faz-10-full-demo.spec.js
```

4 test sırasıyla:
1. Yeni öğrenci kaydı + login
2. Eğitmen sınav oluştur + 3 soru
3. Öğrenci sınava gir + 2 doğru / 1 boş → 67 puan
4. Eğitmen rapor sayfasında öğrenci sonucunu görür

## Test kümesi

```bash
# PHP unit (51 test)
bash tests/php/run_all.sh

# Playwright E2E (Chromium)
cd tests && npx playwright test --project=chromium --workers=1 --reporter=line

# Multi-browser (Firefox + Edge için ek koşum)
cd tests && npx playwright test --project=firefox --workers=1
cd tests && npx playwright test --project=edge --workers=1
```

Beklenen: tüm runlar yeşil, 0 hard fail, 0 skipped.

> `--workers=1` kullanılmasının nedeni: paralel worker'larda paylaşılan MySQL üzerinde brute-force lockout ve session rate-limit izolasyon sorunları flakiness yaratıyor. Serial koşum deterministik sonuç verir.

## Üç kritik akış (sunumda açıklanacak)

[`docs/critical_flows.md`](docs/critical_flows.md) içinde Mermaid sequence diyagramları:

1. **Login + role-based redirect** — `auth/login.php` + `session_regenerate_id` + role guard
2. **AJAX cevap kaydı** — `assets/js/exam-navigator.js` → `api/save_answer.php` upsert
3. **Otomatik puanlama** — `api/finish_exam.php` JOIN-based scoring

## Genel proje kuralları

1. Tüm SQL prepared statement (string concat yok)
2. Her form CSRF token (timing-safe `hash_equals`)
3. Output her zaman `e()` (XSS koruma)
4. Session: httpOnly + SameSite=Lax + secure-if-HTTPS
5. Şifre `password_hash(PASSWORD_BCRYPT)`
6. HTTP security headers (XCTO, XFO, Referrer-Policy, CSP, X-XSS-Protection)
7. API rate limit (save_answer 30 / 10 sn) + brute-force lockout
8. `config/constants.php::APP_ENV` toggle (dev = display_errors, production = log_errors)
9. Türkçe yorum / arayüz, İngilizce identifier
10. Vendor lib'ler lokal (`assets/vendor/`) — CDN bağımlılığı yok, offline çalışır

## Tasarım dili

- **Renkler:** Lacivert `#1F4E79` (primary), Mavi `#2E75B6` (accent), Açık Gri `#F5F7FA` (bg), Beyaz `#FFFFFF`
- **Fontlar:** Inter (gövde), Poppins (başlık) — lokal woff2, system fallback
- **İkonlar:** Bootstrap Icons 1.11.3 + Font Awesome 6
- **Spacing:** 8 px tabanlı (`--space-N` token'ları)
- **Animasyon:** yalnız `transform` + `opacity` (compositor-only), `prefers-reduced-motion` respect

## Lisans

Akademik proje — MBP214 dönem sonu. Üçüncü taraf kütüphaneler kendi lisanslarını korur (Bootstrap MIT, AdminLTE MIT, Chart.js MIT, Font Awesome 6 Free CC-BY-4.0 + SIL, Inter + Poppins OFL).
