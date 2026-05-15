<?php
// EduExam — uygulama sabitleri
// Bu dosya yalnız sabit tanımları içerir.
// Asıl bağlantı/oturum kurulumu eklenir.

declare(strict_types=1);

// Uygulama meta
const APP_NAME = 'EduExam';
const APP_VERSION = '0.1.0';

// Lokal kurulum varsayar — XAMPP htdocs altında.
// Apache DocumentRoot = C:\xampp\htdocs olduğunda erişim http://localhost/eduexam/
const BASE_URL = '/eduexam';

// Saat dilimi (sınav süreleri Türkiye yereline göre)
date_default_timezone_set('Europe/Istanbul');

// Oturum yaşam süresi (saniye) — sınav süresinden uzun tutuluyor
const SESSION_LIFETIME = 7200; // 2 saat

// Sınav süresi tavanı (dakika) — eğitmen formu doğrularken kullanır
const EXAM_MAX_DURATION = 180; // 3 saat

// Brute-force lockout politikası
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCKOUT_WINDOW = 900; // 15 dakika

// Open Trivia DB endpoint
const TRIVIA_API_ENDPOINT = 'https://opentdb.com/api.php';

// Çalışma ortamı — production'a alındığında display_errors otomatik kapanır.
// development default. Demo öncesi production'a çekilir.
const APP_ENV = 'development';
