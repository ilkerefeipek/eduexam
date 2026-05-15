#!/usr/bin/env bash
# EduExam — tüm PHP unit testlerini tek komut ile koşar.
set -e
PHP="C:/xampp/php/php.exe"
DIR="$(dirname "$0")"
total_pass=0
total_fail=0
for t in "$DIR"/test_*.php; do
  name="$(basename "$t" .php)"
  echo "==> $name"
  out=$("$PHP" "$t" 2>&1)
  echo "$out"
  pass=$(echo "$out" | grep -E "^PASS=" | sed 's/.*PASS=\([0-9]\+\).*/\1/')
  fail=$(echo "$out" | grep -E "FAIL=" | sed 's/.*FAIL=\([0-9]\+\).*/\1/')
  total_pass=$((total_pass + ${pass:-0}))
  total_fail=$((total_fail + ${fail:-0}))
  echo ""
done
echo "===================="
echo "TOTAL PASS=$total_pass FAIL=$total_fail"
exit $([ "$total_fail" -eq 0 ] && echo 0 || echo 1)
