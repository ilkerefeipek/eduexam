// @ts-check
const { execSync } = require('child_process');
const fs = require('fs');
const os = require('os');

/**
 * SQL parçası çalıştır (data/apply_sql.php üzerinden, --no-substitute).
 * Test izolasyon için: belirli user'ın attempt'lerini sil, seed'i koruma.
 */
function runSql(sql) {
  const tmp = os.tmpdir() + '/eduexam-cleanup-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8) + '.sql';
  fs.writeFileSync(tmp, sql);
  try {
    execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${tmp}" --no-substitute`, { stdio: 'pipe' });
  } catch (e) {}
  fs.unlinkSync(tmp);
}

/** Bir email'e ait tüm attempt'leri sil (cevaplarıyla CASCADE). */
function resetAttemptsByEmail(email) {
  runSql(`DELETE a FROM exam_attempts a JOIN users u ON u.id = a.user_id WHERE u.email = '${email}';`);
}

module.exports = { runSql, resetAttemptsByEmail };
