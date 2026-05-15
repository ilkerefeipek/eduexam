# EduExam — Sunum Demo Scripti (10-15 dk)

> MBP214 Web Programlama dönem sonu sunumu için adım-adım canlı demo notu.
> Test ortamı: XAMPP local (`http://localhost/eduexam/`). Apache + MySQL açık olmalı.

## Hazırlık (sunum başlamadan)

1. XAMPP Control Panel → Apache + MySQL başlat
2. Tarayıcıda **iki sekme** aç: birinde eğitmen, diğerinde öğrenci girişi olacak
3. DB'yi seed durumuna getir (opsiyonel — sunum öncesi sıfırdan):
 ```bash
 /c/xampp/php/php.exe /c/xampp/htdocs/eduexam/data/apply_sql.php /c/xampp/htdocs/eduexam/data/seed.sql
 ```
4. Bu scripti yanına aç (telefon/tablette okumak için)

## Giriş (1 dk)

> "EduExam, MBP214 dönem sonu projem. PHP 8 + MySQL + Vanilla JS + Bootstrap 5 + AdminLTE 3 + Chart.js. Eğitmen ve öğrenci rollerinde uçtan uca online sınav uygulaması."

Göster: `http://localhost/eduexam/` ana sayfa.

## Bölüm 1 — Auth + role-based redirect (2 dk)

**Anlat:** "Tek bir login formu, ama rol'e göre farklı dashboard. Brute-force lockout var (5 deneme/15 dk)."

1. **Öğrenci girişi** — `ogrenci1@eduexam.local` / `Ogrenci123!`
 - Beklenen: `user/dashboard.php`
2. **Yanlış şifre** — kasıtlı 2-3 deneme yap; flash error gösterilir
3. **Eğitmen girişi (diğer sekmede)** — `egitmen@eduexam.local` / `Egitmen123!`
 - Beklenen: `admin/dashboard.php` (AdminLTE iskeleti)

**Kod referansı (göster):**
- `auth/login.php` — `password_verify` + `session_regenerate_id`
- `includes/auth.php::require_admin()` — role guard
- Mermaid: `docs/critical_flows.md` §1

## Bölüm 2 — Eğitmen sınav oluştur (2 dk)

**Anlat:** "Eğitmen sınav CRUD, soru yönetimi, Open Trivia DB API ile hazır soru import etme."

1. Sidebar → **Sınavlar** → **Yeni Sınav**
2. Bilgileri gir:
 - Başlık: "Demo Sınavı"
 - Kategori: Programlama
 - Süre: 30
 - Geçer notu: 60
 - Aktif
3. Kaydet → liste sayfası, yeni sınav görünür
4. **Soru Yönetimi** → manuel 1 soru ekle, sonra **Trivia'dan Yükle** (5 soru hazır gelir)

**Kod referansı:**
- `admin/exam_create.php` — CSRF + validation + INSERT
- `api/fetch_trivia.php` — cURL + Fisher-Yates shuffle

## Bölüm 3 — Öğrenci sınavı çözer (3 dk)

**Anlat:** "Bu projede en kritik ekran. JS timer + AJAX cevap kaydı + navigator + Bitir modal."

1. Öğrenci sekmesinde sayfayı yenile
2. **Mevcut Sınavlar** → demo sınavı seç → **Başla**
3. Kural ekranı → **Sınavı Başlat**
4. **Şıkları tıkla:**
 - Soru 1: doğru cevap (yeşil renk feedback yok — sade)
 - Soru 2 navigator'dan → doğru cevap
 - Soru 3 → bilerek boş bırak
5. **Timer'a dikkat çek** (mm:ss formatı, sayaç azalıyor)
6. **Sınavı Bitir** → modal → **Onayla**

**Kod referansı (en uzun anlat):**
- `user/exam_play.php` — render
- `assets/js/exam-navigator.js` — soru render + AJAX hooks
- `api/save_answer.php` — `attempt_answers` upsert (ON DUPLICATE KEY UPDATE)
- Mermaid: `docs/critical_flows.md` §2

## Bölüm 4 — Otomatik puanlama + sonuç (2 dk)

**Anlat:** "Sunucu tarafında SQL JOIN ile puanlama, frontend'e yalnız `success: true + score`."

1. **Sonuç sayfası** otomatik açılır
2. Göster: 64px puan kartı + Geçtin/Geçemedin badge + 4 stat tile (doğru, yanlış, boş, süre)
3. **Soruları İncele** → her sorunun doğru cevabı + öğrenci cevabı yan yana
4. **Geçmişim** → bu sınavın history'de listelendiğini göster

**Kod referansı:**
- `api/finish_exam.php` — JOIN-based scoring (attempt_answers × questions)
- Mermaid: `docs/critical_flows.md` §3

## Bölüm 5 — Eğitmen raporu (2 dk)

**Anlat:** "Chart.js 4 dashboard, 4 grafik: dağılım bar / zaman trendi line / geçen-kalan doughnut / en zor 5 soru horizontal bar."

1. Eğitmen sekmesinde sayfayı yenile
2. Sidebar → **Sonuçlar** → öğrencinin demo sonucu görünür
3. Sidebar → **İstatistikler** → demo sınavı seç → 4 grafik render edilir
4. **En zor 5 soru** bar grafiğine dikkat çek

**Kod referansı:**
- `admin/statistics.php` — page
- `assets/js/charts.js` — 4 Chart.js init
- `api/chart_data.php` — JOIN + GROUP BY

## Bölüm 6 — Güvenlik + erişilebilirlik özet (1 dk)

**Anlat (slayt veya hızlı liste):**

- ✓ Tüm SQL prepared statement (zero string concat)
- ✓ Her form CSRF token (timing-safe `hash_equals`)
- ✓ Output her zaman `e()` (XSS koruma)
- ✓ Session: httpOnly + SameSite=Lax + secure-if-HTTPS, `session_regenerate_id` login + logout
- ✓ Brute-force lockout (failed_logins tablosu, IP + email pencere)
- ✓ HTTP security headers: XCTO/XFO/Referrer-Policy/CSP/X-XSS-Protection
- ✓ Logout POST-only + CSRF
- ✓ API rate limit (save_answer 30/10sn)
- ✓ WCAG 2.2 AA erişilebilirlik taraması: 16/16 sayfa moderate+ ihlal = 0
- ✓ Mobil responsive (375×667, 0 yatay scroll)
- ✓ 175 otomatik test yeşil (51 PHP + 124 Playwright E2E)

## Q&A için hazır cevaplar

| Soru | Cevap |
|---|---|
| Neden vanilla JS, React/Vue değil? | Müfredat odağı temel web. ES6 fetch + setInterval bu boyutta yeterli; vendor 200KB Chart.js dışında JS yok. |
| Şifre sıfırlama var mı? | MVP dışı (doc Bölüm 9.3). Mail SMTP gerektirir, bu projede 1 kullanıcı + admin var. |
| Production'a deploy nasıl? | `config/constants.php` `APP_ENV='production'` yap → `display_errors=0` otomatik kapanır + HTTPS uyumlu session cookie. |
| Aynı sınava 2x giriş engeli? | Attempt insert öncesi WHERE check, in_progress varsa redirect (`user/exam_start.php`). |
| Trivia API kapanırsa? | `fetch_trivia.php` 503 yakalar → eğitmen UI'a "manuel ekle" toast. |
| Mobil ne kadar test edildi? | Playwright 375×667 chromium viewport, 4 spec; gerçek cihaz testi MVP dışı. |
| Erişilebilirlik testleri ne kadar? | 16/16 sayfa, WCAG 2.2 AA moderate+ 0. Hatasız sweep'e ulaşmadan önce `statistics.php` select label kritik bulgusu fix'lendi. |

## Süre yönetimi

Toplam: 13 dk
- Giriş + auth: 3 dk
- Eğitmen oluştur: 2 dk
- Öğrenci çöz: 3 dk
- Sonuç: 2 dk
- Rapor: 2 dk
- Güvenlik özet: 1 dk

> **Eğer süre dolarsa:** Bölüm 5 (rapor) ya da Bölüm 6 (güvenlik özet) atlanabilir. Çekirdek: 1+3+4 (auth → çöz → sonuç) — bu 3 bölüm sunumun omurgası, hepsi `critical_flows.md`'de sequence olarak var.

## Otomatik kanıt

Demo akışının kodla çalıştığını kanıtlamak için tek Playwright komutu:

```bash
cd C:/xampp/htdocs/eduexam/tests
npx playwright test e2e/full-demo.spec.js
```

4 test serial sırayla çalışır:
1. Yeni öğrenci kaydı → login → user dashboard
2. Eğitmen sınav oluştur + 3 soru ekle
3. Demo öğrenci sınava gir + 2 doğru / 1 boş → 67 puan
4. Eğitmen rapor sayfasında öğrenci sonucunu görür

Beklenen: `4 passed`.
