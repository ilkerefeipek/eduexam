// EduExam — geri sayım sayacı + auto-finish
'use strict';

(function () {
 const state = window.EDUEXAM_STATE;
 if (!state || !window.EduexamAjax) return;

 const { finishExam, toast } = window.EduexamAjax;
 const display = document.getElementById('exam-timer-display');
 const wrapper = document.getElementById('exam-timer');

 let remaining = parseInt(state.remaining_seconds, 10) || 0;
 let warningFiredFive = false;
 let warningFiredOne = false;
 let autoFinishing = false;
 let intervalId = null;

 function fmt(sec) {
 sec = Math.max(0, sec);
 const m = Math.floor(sec / 60);
 const s = sec % 60;
 return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
 }

 function applyClasses() {
 wrapper.classList.toggle('is-warning', remaining <= 300 && remaining > 60);
 wrapper.classList.toggle('is-critical', remaining <= 60);
 }

 async function autoFinish() {
 if (autoFinishing) return;
 autoFinishing = true;
 clearInterval(intervalId);
 toast('Süre doldu. Sınav bitiriliyor...', 'warning');
 const r = await finishExam();
 if (r.success || r.status === 409) {
 window.location.href = state.base_url + '/user/exam_result.php?attempt_id=' + state.attempt_id;
 } else {
 toast('Sınav otomatik bitirilemedi. Sayfayı yenile.', 'error');
 }
 }

 function tick() {
 remaining--;
 display.textContent = fmt(remaining);
 applyClasses();

 if (!warningFiredFive && remaining <= 300 && remaining > 60) {
 warningFiredFive = true;
 toast('Sınav bitmesine 5 dakika kaldı.', 'warning');
 }
 if (!warningFiredOne && remaining <= 60 && remaining > 0) {
 warningFiredOne = true;
 toast('Son 1 dakika!', 'error');
 }
 if (remaining <= 0) {
 autoFinish();
 }
 }

 display.textContent = fmt(remaining);
 applyClasses();
 intervalId = setInterval(tick, 1000);

 document.addEventListener('visibilitychange', () => {
 if (document.visibilityState === 'visible' && remaining <= 0 && !autoFinishing) {
 autoFinish();
 }
 });
})();
