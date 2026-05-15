// EduExam — auth form ön doğrulama
// PHP arka doğrulama her zaman zorunludur (bypass'a karşı); bu JS sadece
// kullanıcıya anlık geri bildirim verir.
'use strict';

(function () {
  const registerForm = document.getElementById('register-form');
  if (registerForm) attachRegisterValidation(registerForm);

  const loginForm = document.getElementById('login-form');
  if (loginForm) attachLoginValidation(loginForm);

  function attachRegisterValidation(form) {
    const pwd    = form.querySelector('#password');
    const pwd2   = form.querySelector('#password_confirm');
    const email  = form.querySelector('#email');
    const name   = form.querySelector('#full_name');

    form.addEventListener('submit', (e) => {
      const errors = [];
      if (!name.value.trim() || name.value.trim().length < 2) {
        errors.push('Ad Soyad en az 2 karakter olmalı.');
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        errors.push('Geçerli bir e-posta adresi girin.');
      }
      if (!passwordOk(pwd.value)) {
        errors.push('Şifre en az 8 karakter, 1 büyük harf ve 1 rakam içermeli.');
      }
      if (pwd.value !== pwd2.value) {
        errors.push('Şifreler eşleşmiyor.');
      }
      if (errors.length > 0) {
        e.preventDefault();
        renderInlineErrors(form, errors);
      }
    });
  }

  function attachLoginValidation(form) {
    const email = form.querySelector('#email');
    const pwd   = form.querySelector('#password');
    form.addEventListener('submit', (e) => {
      const errors = [];
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        errors.push('Geçerli bir e-posta adresi girin.');
      }
      if (pwd.value.length < 1) {
        errors.push('Şifre boş olamaz.');
      }
      if (errors.length > 0) {
        e.preventDefault();
        renderInlineErrors(form, errors);
      }
    });
  }

  function passwordOk(p) {
    return typeof p === 'string'
      && p.length >= 8
      && /[A-Z]/.test(p)
      && /[0-9]/.test(p);
  }

  function renderInlineErrors(form, errors) {
    let box = form.querySelector('.js-errors');
    if (!box) {
      box = document.createElement('div');
      box.className = 'js-errors';
      form.prepend(box);
    }
    box.innerHTML = '';
    errors.forEach(msg => {
      const div = document.createElement('div');
      div.className = 'alert alert-error';
      div.textContent = msg;
      box.appendChild(div);
    });
  }
})();
