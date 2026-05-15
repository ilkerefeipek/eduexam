// EduExam — Chart.js initializer
'use strict';

(function () {
 if (!window.Chart || !window.EDUEXAM_STATS) return;
 const { exam_id, base_url } = window.EDUEXAM_STATS;

 fetch(`${base_url}/api/chart_data.php?exam_id=${exam_id}`, { credentials: 'same-origin' }).then(r => r.json()).then(data => {
 if (!data.success) return;

 // 0) KPI cards (doc Bolum 8.4: ortalama, en yuksek, en dusuk)
 const kpiAvg = document.querySelector('[data-kpi="average"]');
 const kpiMax = document.querySelector('[data-kpi="max"]');
 const kpiMin = document.querySelector('[data-kpi="min"]');
 const kpiAttempt = document.querySelector('[data-kpi="attempt-count"]');
 if (data.attempt_count === 0) {
 if (kpiAvg) kpiAvg.textContent = '—';
 if (kpiMax) kpiMax.textContent = '—';
 if (kpiMin) kpiMin.textContent = '—';
 } else {
 if (kpiAvg) kpiAvg.textContent = data.average;
 if (kpiMax) kpiMax.textContent = data.max_score;
 if (kpiMin) kpiMin.textContent = data.min_score;
 }
 if (kpiAttempt) kpiAttempt.textContent = data.attempt_count;

 // 1) Bar — Sınıf başarı dağılımı
 const distCtx = document.getElementById('chart-distribution');
 if (distCtx) {
 new Chart(distCtx, {
 type: 'bar',
 data: {
 labels: ['0-25', '25-50', '50-75', '75-100'],
 datasets: [{
 label: 'Öğrenci sayısı',
 data: [
 data.distribution['0_25'],
 data.distribution['25_50'],
 data.distribution['50_75'],
 data.distribution['75_100'],
 ],
 backgroundColor: '#2E75B6',
 }],
 },
 options: {
 responsive: true,
 scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
 plugins: { legend: { display: false } },
 },
 });
 }

 // 2) Line — Zaman trendi
 const tsCtx = document.getElementById('chart-time-series');
 if (tsCtx) {
 new Chart(tsCtx, {
 type: 'line',
 data: {
 labels: data.time_series.map(t => t.at),
 datasets: [{
 label: 'Puan',
 data: data.time_series.map(t => t.score),
 borderColor: '#1F4E79',
 backgroundColor: 'rgba(31, 78, 121, 0.15)',
 tension: 0.2,
 fill: true,
 }],
 },
 options: {
 responsive: true,
 scales: { y: { beginAtZero: true, max: 100 } },
 },
 });
 }

 // 3) Doughnut — Geçen / Kalan
 const pfCtx = document.getElementById('chart-pass-fail');
 if (pfCtx) {
 new Chart(pfCtx, {
 type: 'doughnut',
 data: {
 labels: ['Geçen', 'Kalan'],
 datasets: [{
 data: [data.pass_fail.pass, data.pass_fail.fail],
 backgroundColor: ['#065F46', '#991B1B'],
 }],
 },
 options: { responsive: true },
 });
 }

 // 4) Horizontal bar — Hardest 5
 const hardCtx = document.getElementById('chart-hardest');
 if (hardCtx) {
 const labels = data.hardest_questions.map((q, i) => `Soru ${i + 1}`);
 const wrongCounts = data.hardest_questions.map(q => q.wrong_count);
 new Chart(hardCtx, {
 type: 'bar',
 data: {
 labels: labels,
 datasets: [{
 label: 'Yanlış cevap sayısı',
 data: wrongCounts,
 backgroundColor: '#991B1B',
 }],
 },
 options: {
 indexAxis: 'y',
 responsive: true,
 scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
 plugins: { legend: { display: false } },
 },
 });
 }
 }).catch(err => console.error('chart load failed', err));
})();
