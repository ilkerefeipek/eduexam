// EduExam — AJAX fetch wrappers
// Global namespace: window.EduexamAjax
'use strict';

(function () {
 const state = window.EDUEXAM_STATE || {};
 const baseUrl = state.base_url || '';
 const csrf = state.csrf || '';

 async function saveAnswer(questionId, selectedOption) {
 const resp = await fetch(`${baseUrl}/api/save_answer.php`, {
 method: 'POST',
 headers: { 'Content-Type': 'application/json' },
 credentials: 'same-origin',
 body: JSON.stringify({
 attempt_id: state.attempt_id,
 question_id: questionId,
 selected_option: selectedOption,
 csrf: csrf,
 }),
 });
 let body = {};
 try { body = await resp.json(); } catch (_) {}
 return Object.assign({ status: resp.status, success: resp.ok }, body);
 }

 async function finishExam() {
 const resp = await fetch(`${baseUrl}/api/finish_exam.php`, {
 method: 'POST',
 headers: { 'Content-Type': 'application/json' },
 credentials: 'same-origin',
 body: JSON.stringify({
 attempt_id: state.attempt_id,
 csrf: csrf,
 }),
 });
 let body = {};
 try { body = await resp.json(); } catch (_) {}
 return Object.assign({ status: resp.status, success: resp.ok }, body);
 }

 function toast(message, level) {
 const region = document.getElementById('exam-toast-region');
 if (!region) return;
 const el = document.createElement('div');
 el.className = 'exam-toast' + (level === 'warning' ? ' exam-toast--warning' : level === 'error' ? ' exam-toast--error' : '');
 el.setAttribute('role', level === 'error' ? 'alert' : 'status');
 el.textContent = message;
 region.appendChild(el);
 setTimeout(() => el.remove(), 4000);
 }

 function debounce(fn, wait) {
 let t;
 return function (...args) {
 clearTimeout(t);
 t = setTimeout(() => fn.apply(this, args), wait);
 };
 }

 window.EduexamAjax = { saveAnswer, finishExam, toast, debounce };
})();
