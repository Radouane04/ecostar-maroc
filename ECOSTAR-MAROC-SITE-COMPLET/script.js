function safe(fn){
  try { fn(); } catch (err) { console.error('ECOSTAR script error:', err); }
}

safe(function () {
  const resetScrollX = () => { document.scrollingElement.scrollLeft = 0; };
  resetScrollX();
  window.addEventListener('load', resetScrollX);
  window.addEventListener('orientationchange', resetScrollX);
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(resetScrollX);
  }
});

// Reveal-on-scroll.
safe(function () {
  const items = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) {
    items.forEach(el => el.classList.add('visible'));
    return;
  }
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: .12 });
  items.forEach(el => observer.observe(el));
});

setTimeout(function () {
  document.querySelectorAll('.reveal:not(.visible)').forEach(el => el.classList.add('visible'));
}, 2500);

safe(function () {
  const header = document.querySelector('.site-header');
  if (!header) return;
  const updateHeader = () => header.classList.toggle('scrolled', window.scrollY > 30);
  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });
});

safe(function () {
  const menuButton = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');
  if (!menuButton || !nav) return;
  menuButton.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    menuButton.setAttribute('aria-expanded', String(open));
  });
  document.querySelectorAll('.main-nav a').forEach(link => link.addEventListener('click', () => {
    nav.classList.remove('open');
    menuButton.setAttribute('aria-expanded', 'false');
  }));
});

safe(function () {
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();
});

safe(function () {
  const dialog = document.querySelector('.lightbox');
  if (!dialog) return;
  const dialogImage = dialog.querySelector('img');
  document.querySelectorAll('.gallery-item').forEach(item => item.addEventListener('click', () => {
    dialogImage.src = item.dataset.image;
    dialogImage.alt = item.querySelector('img').alt;
    dialog.showModal();
  }));
  const closeBtn = dialog.querySelector('.lightbox-close');
  if (closeBtn) closeBtn.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
});



safe(function () {
  const formStatus = document.getElementById('form-status');
  const formResult = new URLSearchParams(window.location.search).get('form');
  if (!formResult || !formStatus) return;
  const pageLang = document.documentElement.lang;
  const messagesByLang = {
    ar: {
      success: 'تم إرسال طلبكم بنجاح. سنتواصل معكم قريباً.',
      invalid: 'يرجى التحقق من المعلومات المطلوبة.',
      error: 'تعذر إرسال الطلب. يرجى الاتصال بنا عبر الهاتف أو البريد الإلكتروني.'
    },
    en: {
      success: 'Your request has been sent successfully. We will contact you shortly.',
      invalid: 'Please check the required information.',
      error: 'Sending failed. Please contact us by phone or e-mail.'
    },
    fr: {
      success: 'Votre demande a été envoyée avec succès. Nous vous contacterons prochainement.',
      invalid: 'Veuillez vérifier les informations obligatoires.',
      error: 'L’envoi a échoué. Contactez-nous par téléphone ou par e-mail.'
    }
  };
  const messages = messagesByLang[pageLang] || messagesByLang.fr;
  formStatus.textContent = messages[formResult] || messages.error;
  formStatus.className = 'form-status show ' + (formResult === 'success' ? 'success' : 'error');
});

// Animation séquentielle du processus quand la section entre dans l'écran.
safe(function () {
  const process = document.querySelector('.process-animated');
  if (!process) return;

  const activateProcess = () => process.classList.add('process-active');

  if (!('IntersectionObserver' in window)) {
    activateProcess();
    return;
  }

  const processObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        activateProcess();
        processObserver.unobserve(entry.target);
      }
    });
  }, { threshold: .22 });

  processObserver.observe(process);
});
