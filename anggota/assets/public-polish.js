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

    var page = window.location.pathname.split('/').pop() || 'index';
    page = page.replace(/\.(html|php)$/i, '');
    var items = [
      ['/', 'Beranda', 'Home', 'index'],
      ['/#fitur', 'Fitur', 'Features', ''],
      ['/panduan', 'Panduan', 'Guide', 'panduan'],
      ['/tentang', 'Tentang Koperasi', 'About the Cooperative', 'tentang'],
      ['/syarat', 'Syarat & Ketentuan', 'Terms & Conditions', 'syarat']
    ];

    items.forEach(function (item) {
      var link = document.createElement('a');
      link.href = item[0];
      link.textContent = item[1];
      link.dataset.copyId = item[1];
      link.dataset.copyEn = item[2];
      if (item[3] && page === item[3]) link.classList.add('active');
      menu.appendChild(link);
    });

    var download = document.createElement('a');
    download.className = 'public-mobile-download';
    download.href = '/anggota/downloads/KOPGAS%20Mobile.apk';
    download.setAttribute('download', 'KOPGAS Mobile.apk');
    download.textContent = 'Unduh Aplikasi';
    download.dataset.copyId = 'Unduh Aplikasi';
    download.dataset.copyEn = 'Download App';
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

  document.querySelectorAll('.footer-brand, .public-footer-brand').forEach(function (brand) {
    var badges = brand.querySelector('.footer-trust-badges');
    if (!badges) {
      badges = document.createElement('div');
      badges.className = 'footer-trust-badges';
      brand.appendChild(badges);
    }

    if (!badges.childElementCount) {
      [
        ['Portal Anggota Resmi', '<path d="M12 2 4.5 5v6.2c0 5 3.2 9.5 7.5 10.8 4.3-1.3 7.5-5.8 7.5-10.8V5L12 2Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/>', 'Official Member Portal'],
        ['Layanan Digital Anggota', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>', 'Digital Member Services']
      ].forEach(function (badgeData) {
        var badge = document.createElement('span');
        badge.className = 'footer-trust-badge';
        badge.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + badgeData[1] + '</svg>';
        var label = document.createElement('span');
        label.textContent = badgeData[0];
        label.dataset.copyId = badgeData[0];
        label.dataset.copyEn = badgeData[2];
        badge.appendChild(label);
        badges.appendChild(badge);
      });
    }

    var socials = brand.querySelector('.footer-social-links');
    if (!socials) {
      socials = document.createElement('div');
      socials.className = 'footer-social-links';
      brand.appendChild(socials);
    }

    if (!socials.childElementCount) {
      [
        ['Facebook', '<path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2V10H7.7v3h2.7v8h3.1Z"/>'],
        ['Instagram', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" fill="currentColor" stroke="none"/>']
      ].forEach(function (socialData) {
        var unavailable = document.createElement('span');
        unavailable.className = 'footer-social-link footer-social-unavailable';
        unavailable.setAttribute('aria-label', socialData[0] + ' (tautan resmi belum tersedia)');
        unavailable.setAttribute('aria-disabled', 'true');
        unavailable.title = socialData[0] + ' belum tersedia';
        var fillMode = socialData[0] === 'Instagram' ? ' fill="none" stroke="currentColor" stroke-width="1.8"' : '';
        unavailable.innerHTML = '<svg viewBox="0 0 24 24"' + fillMode + ' aria-hidden="true" focusable="false">' + socialData[1] + '</svg>';
        socials.appendChild(unavailable);
      });

      var whatsapp = document.createElement('a');
      whatsapp.className = 'footer-social-link footer-social-whatsapp';
      whatsapp.href = 'https://wa.me/6281110569900?text=Halo%20CS%20Koperasi%20GAS%2C%20saya%20membutuhkan%20bantuan%20terkait%20layanan%20anggota.%20Mohon%20bantuannya.%20Terima%20kasih.';
      whatsapp.target = '_blank';
      whatsapp.rel = 'noopener noreferrer';
      whatsapp.setAttribute('aria-label', 'WhatsApp CS Koperasi GAS (pesan bantuan sudah disiapkan)');
      whatsapp.title = 'WhatsApp CS Koperasi GAS';
      whatsapp.innerHTML = '<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M16.04 3C8.86 3 3.03 8.82 3.02 16c0 2.28.6 4.5 1.75 6.46L3 29l6.72-1.76A13 13 0 0 0 16.03 29h.01C23.22 29 29.05 23.18 29.06 16c0-3.48-1.35-6.75-3.81-9.2A12.94 12.94 0 0 0 16.04 3Zm0 23.78h-.01a10.8 10.8 0 0 1-5.5-1.51l-.4-.24-3.99 1.05 1.07-3.89-.26-.4A10.72 10.72 0 0 1 5.3 16c0-5.92 4.82-10.74 10.75-10.74 2.87 0 5.57 1.12 7.6 3.15a10.68 10.68 0 0 1 3.14 7.6c0 5.93-4.82 10.75-10.75 10.75Zm5.9-8.05c-.32-.16-1.9-.94-2.2-1.04-.3-.11-.51-.16-.73.16-.21.32-.83 1.04-1.02 1.25-.19.22-.38.24-.7.08-.32-.16-1.35-.5-2.57-1.59-.95-.84-1.6-1.88-1.79-2.2-.19-.32-.02-.49.14-.65.14-.14.32-.38.48-.57.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.73-1.76-1-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.86.4-.3.33-1.13 1.1-1.13 2.68s1.16 3.1 1.32 3.31c.16.21 2.28 3.48 5.53 4.88.77.33 1.38.52 1.85.67.78.25 1.49.21 2.05.13.63-.1 1.9-.78 2.17-1.53.27-.76.27-1.41.19-1.55-.08-.14-.3-.22-.62-.38Z"/></svg>';
      socials.appendChild(whatsapp);
    }
  });

  if (!document.querySelector('.gas-whatsapp-float')) {
    var whatsappLink = document.createElement('a');
    whatsappLink.className = 'gas-whatsapp-float';
    whatsappLink.href = 'https://wa.me/6281110569900?text=Halo%20CS%20Koperasi%20GAS%2C%20saya%20membutuhkan%20bantuan%20terkait%20layanan%20anggota.%20Mohon%20bantuannya.%20Terima%20kasih.';
    whatsappLink.target = '_blank';
    whatsappLink.rel = 'noopener noreferrer';
    whatsappLink.setAttribute('aria-label', 'Hubungi Bantuan CS Koperasi GAS melalui WhatsApp');
    whatsappLink.title = 'Bantuan CS Koperasi GAS';
    whatsappLink.innerHTML = '<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M16.04 3C8.86 3 3.03 8.82 3.02 16c0 2.28.6 4.5 1.75 6.46L3 29l6.72-1.76A13 13 0 0 0 16.03 29h.01C23.22 29 29.05 23.18 29.06 16c0-3.48-1.35-6.75-3.81-9.2A12.94 12.94 0 0 0 16.04 3Zm0 23.78h-.01a10.8 10.8 0 0 1-5.5-1.51l-.4-.24-3.99 1.05 1.07-3.89-.26-.4A10.72 10.72 0 0 1 5.3 16c0-5.92 4.82-10.74 10.75-10.74 2.87 0 5.57 1.12 7.6 3.15a10.68 10.68 0 0 1 3.14 7.6c0 5.93-4.82 10.75-10.75 10.75Zm5.9-8.05c-.32-.16-1.9-.94-2.2-1.04-.3-.11-.51-.16-.73.16-.21.32-.83 1.04-1.02 1.25-.19.22-.38.24-.7.08-.32-.16-1.35-.5-2.57-1.59-.95-.84-1.6-1.88-1.79-2.2-.19-.32-.02-.49.14-.65.14-.14.32-.38.48-.57.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.73-1.76-1-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.86.4-.3.33-1.13 1.1-1.13 2.68s1.16 3.1 1.32 3.31c.16.21 2.28 3.48 5.53 4.88.77.33 1.38.52 1.85.67.78.25 1.49.21 2.05.13.63-.1 1.9-.78 2.17-1.53.27-.76.27-1.41.19-1.55-.08-.14-.3-.22-.62-.38Z"/></svg>';

    document.body.appendChild(whatsappLink);
  }
})();
