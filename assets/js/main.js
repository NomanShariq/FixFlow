/* FixFlow public site interactions */
(function () {
  'use strict';

  // Reveal elements on scroll
  const revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealEls.forEach((el) => io.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add('in'));
  }

  // Show / hide password fields
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePassword);
      if (!target) return;
      const showing = target.type === 'text';
      target.type = showing ? 'password' : 'text';
      btn.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
      btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
  });

  // Demo account quick-fill on the login page
  document.querySelectorAll('[data-demo-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const email = document.getElementById('email');
      const password = document.getElementById('password');
      if (email && password) {
        email.value = btn.dataset.demoEmail;
        password.value = btn.dataset.demoPassword || 'DemoPass123!';
        password.focus();
      }
    });
  });

  // Bootstrap client-side validation
  document.querySelectorAll('form.needs-validation').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        const firstInvalid = form.querySelector(':invalid');
        if (firstInvalid) firstInvalid.focus();
      }
      form.classList.add('was-validated');
    });
  });

  // Dismiss flash alerts after a delay unless hovered/focused
  document.querySelectorAll('.ff-alert[data-autodismiss]').forEach((alert) => {
    let timer = setTimeout(() => alert.remove(), 8000);
    alert.addEventListener('mouseenter', () => clearTimeout(timer));
    alert.addEventListener('focusin', () => clearTimeout(timer));
  });
})();
