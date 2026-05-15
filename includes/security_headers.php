<?php
// EduExam — HTTP security header'ları
// clickjacking + MIME sniff + referrer leak + temel CSP koruması.
// auth.php'den include edilir, böylece her korumalı sayfada otomatik aktif.
// Public sayfalar (login/register) için de auth.php require edildiğinden çalışır.

if (!headers_sent()) {
 header('X-Content-Type-Options: nosniff');
 header('X-Frame-Options: SAMEORIGIN');
 header('Referrer-Policy: strict-origin-when-cross-origin');
 header('X-XSS-Protection: 1; mode=block');
 // Yumuşak CSP — AdminLTE/Bootstrap inline JS/CSS hâlâ çalışsın.
 // Sıkı sürüm (no unsafe-inline) değerlendirilir.
 header(
 "Content-Security-Policy: ".
 "default-src 'self'; ".
 "script-src 'self' 'unsafe-inline'; ".
 "style-src 'self' 'unsafe-inline'; ".
 "img-src 'self' data:; ".
 "font-src 'self' data:; ".
 "connect-src 'self'; ".
 "frame-ancestors 'self'"
 );
}
