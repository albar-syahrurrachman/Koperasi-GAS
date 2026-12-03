(function () {
  'use strict';

  var skipLink = document.createElement('a');
  skipLink.className = 'skip-link';
  skipLink.href = '#main-content';
  skipLink.textContent = 'Lewati ke konten utama';
  document.body.insertBefore(skipLink, document.body.firstChild);

  var navInner = document.querySelector('.nav-inner');
  var navLinks = document.querySelector('.nav-links');
  if (navInner) {
    var toggle = document.createElement('button');
    toggle.className = 'public-menu-toggle';
    toggle.type = 'button';
    toggle.setAttribute('aria-label', 'Buka navigasi');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', 'public-mobile-menu');
    toggle.innerHTML = '<span></span><span></span><span></span>';

    var menu = document.createElement('div');
    menu.id = 'public-mobile-menu';
    menu.className = 'public-mobile-menu';

    var page = window.location.pathname.split('/').pop() || 'index.html';
    var items = [
      ['index.html', 'Beranda'],
      ['index.html#fitur', 'Fitur'],
      ['panduan.html', 'Panduan'],
      ['tentang.html', 'Tentang Koperasi'],
      ['syarat.html', 'Syarat & Ketentuan']
    ];

    items.forEach(function (item) {
      var link = document.createElement('a');
      link.href = item[0];
      link.textContent = item[1];
      if ((page === item[0] || (page === 'index.html' && item[0] === 'index.html')) &&
          !item[0].includes('#')) {
        link.classList.add('active');
      }
      if (page === 'panduan.html' && item[0] === 'panduan.html') link.classList.add('active');
      if (page === 'tentang.html' && item[0] === 'tentang.html') link.classList.add('active');
      if (page === 'syarat.html' && item[0] === 'syarat.html') link.classList.add('active');
      menu.appendChild(link);
    });

    var download = document.createElement('a');
    download.className = 'public-mobile-download';
    download.href = 'https://app.coglinetech.com/apps/koperasi-gusti-artha-sejahtera';
    download.target = '_blank';
    download.rel = 'noopener';
    download.textContent = 'Unduh Aplikasi';
    menu.appendChild(download);

    navInner.appendChild(toggle);
    document.body.appendChild(menu);

    function closeMenu() {
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Buka navigasi');
      menu.classList.remove('open');
    }

    toggle.addEventListener('click', function () {
      var isOpen = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!isOpen));
      toggle.setAttribute('aria-label', isOpen ? 'Buka navigasi' : 'Tutup navigasi');
      menu.classList.toggle('open', !isOpen);
    });

    menu.addEventListener('click', function (event) {
      if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 768) closeMenu();
    });
  }

  var main = document.querySelector('main');
  if (!main) {
    var candidates = [
      document.querySelector('.hero'),
      document.querySelector('.content-wrap'),
      document.querySelector('.tnc-wrap'),
      document.querySelector('.about-hero')
    ];
    var target = candidates.find(function (item) { return item; });
    if (target) {
      target.id = 'main-content';
      target.setAttribute('tabindex', '-1');
    }
  } else {
    main.id = 'main-content';
  }

  var popup = document.getElementById('popupHubungi');
  if (popup) {
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-modal', 'true');
    popup.setAttribute('aria-labelledby', 'popupHubungiTitle');
    var title = popup.querySelector('.popup-title');
    if (title) title.id = 'popupHubungiTitle';
  }

  document.querySelectorAll('.faq-q').forEach(function (question) {
    question.setAttribute('role', 'button');
    question.setAttribute('tabindex', '0');
    question.setAttribute('aria-expanded', 'false');
    var answer = question.nextElementSibling;
    if (answer) answer.setAttribute('aria-hidden', 'true');
  });

  document.querySelectorAll('.faq-q').forEach(function (question) {
    function toggleFaqItem() {
      var item = question.closest('.faq-item');
      var answer = question.nextElementSibling;
      if (!item) return;
      var willOpen = !item.classList.contains('open');
      item.classList.toggle('open', willOpen);
      question.setAttribute('aria-expanded', String(willOpen));
      if (answer) answer.setAttribute('aria-hidden', String(!willOpen));
    }

    question.addEventListener('click', toggleFaqItem);
    question.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggleFaqItem();
      }
    });
  });
})();
