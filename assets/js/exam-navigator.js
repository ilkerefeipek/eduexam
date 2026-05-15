// EduExam — soru navigatör + soru paneli + finish
'use strict';

(function () {
 const state = window.EDUEXAM_STATE;
 if (!state || !window.EduexamAjax) return;

 const { saveAnswer, finishExam, toast, debounce } = window.EduexamAjax;

 let currentIndex = 0;
 const questions = state.questions || [];
 const answers = Object.assign({}, state.answers || {});

 const panel = document.getElementById('exam-question-panel');
 const navGrid = document.getElementById('exam-navigator-grid');
 const finishBtn = document.getElementById('finishExamConfirm');
 const unansweredHint = document.getElementById('finishUnansweredHint');

 const debouncedSave = debounce(async (qid, opt) => {
 const r = await saveAnswer(qid, opt);
 if (!r.success) {
 toast('Cevap kaydedilemedi: ' + (r.error || 'bilinmeyen hata') + '. Tekrar denenecek.', 'warning');
 const r2 = await saveAnswer(qid, opt);
 if (!r2.success) {
 toast('Cevap kaydı başarısız oldu. Ağ bağlantını kontrol et.', 'error');
 }
 }
 }, 300);

 function escapeHtml(s) {
 return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
 }

 function renderCurrent() {
 if (questions.length === 0) {
 panel.innerHTML = '<p>Bu sınavda soru bulunamadı.</p>';
 return;
 }
 const q = questions[currentIndex];
 const selected = answers[q.id] || null;
 panel.innerHTML = `
 <p class="exam-question__index">Soru ${currentIndex + 1} / ${questions.length}</p>
 <p class="exam-question__text">${escapeHtml(q.text)}</p>
 <div class="exam-question__options" role="radiogroup" aria-label="Cevap seçenekleri">
 ${['A','B','C','D'].map(L => `
 <label class="exam-option${selected === L ? ' exam-option--selected' : ''}" for="opt-q${q.id}-${L}">
 <input type="radio" name="opt-q${q.id}" value="${L}" id="opt-q${q.id}-${L}"
 aria-label="${L} şıkkı: ${escapeHtml(q.options[L])}"
 ${selected === L ? 'checked' : ''}>
 <span class="exam-option__letter" aria-hidden="true">${L}</span>
 <span class="exam-option__text">${escapeHtml(q.options[L])}</span>
 </label>
 `).join('')}
 </div>
 <nav class="exam-question__nav" aria-label="Soru gezinme">
 <button type="button" class="btn btn-outline-secondary" id="exam-prev" ${currentIndex === 0 ? 'disabled' : ''}>
 <i class="bi bi-arrow-left" aria-hidden="true"></i> Önceki
 </button>
 <button type="button" class="btn btn-primary" id="exam-next" ${currentIndex === questions.length - 1 ? 'disabled' : ''}>
 Sonraki <i class="bi bi-arrow-right" aria-hidden="true"></i>
 </button>
 </nav>
 `;

 panel.querySelectorAll('input[type="radio"]').forEach(r => {
 r.addEventListener('change', (e) => {
 const opt = e.target.value;
 answers[q.id] = opt;
 panel.querySelectorAll('.exam-option').forEach(o => o.classList.remove('exam-option--selected'));
 e.target.closest('.exam-option').classList.add('exam-option--selected');
 updateNavButton(q.id, true);
 debouncedSave(q.id, opt);
 });
 });

 const prev = document.getElementById('exam-prev');
 const next = document.getElementById('exam-next');
 if (prev) prev.addEventListener('click', () => goTo(currentIndex - 1));
 if (next) next.addEventListener('click', () => goTo(currentIndex + 1));
 }

 function updateNavButton(qid, answered) {
 const btn = navGrid.querySelector(`button[data-question-id="${qid}"]`);
 if (!btn) return;
 if (answered) btn.classList.add('is-answered');
 else btn.classList.remove('is-answered');
 }

 function updateCurrentMarker() {
 navGrid.querySelectorAll('.exam-nav-btn').forEach((b, i) => {
 b.classList.toggle('is-current', i === currentIndex);
 });
 }

 function goTo(index) {
 if (index < 0 || index >= questions.length) return;
 currentIndex = index;
 updateCurrentMarker();
 renderCurrent();
 }

 navGrid.addEventListener('click', (e) => {
 const btn = e.target.closest('.exam-nav-btn');
 if (!btn) return;
 const idx = parseInt(btn.dataset.questionIndex, 10);
 if (!isNaN(idx)) goTo(idx);
 });

 finishBtn.addEventListener('click', async () => {
 finishBtn.disabled = true;
 finishBtn.textContent = 'Bitiriliyor...';
 const r = await finishExam();
 if (r.success) {
 window.location.href = state.base_url + '/user/exam_result.php?attempt_id=' + state.attempt_id;
 } else {
 toast('Sınav bitirilemedi: ' + (r.error || 'bilinmeyen hata'), 'error');
 finishBtn.disabled = false;
 finishBtn.textContent = 'Evet, bitir';
 }
 });

 document.getElementById('finishExamModal').addEventListener('show.bs.modal', () => {
 const unanswered = questions.filter(q => !answers[q.id]).length;
 if (unanswered > 0) {
 unansweredHint.textContent = `${unanswered} soru cevaplanmadı.`;
 } else {
 unansweredHint.textContent = 'Tüm sorular cevaplandı.';
 }
 });

 updateCurrentMarker();
 renderCurrent();
})();
