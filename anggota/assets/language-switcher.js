(function () {
  'use strict';

  var languageKey = 'preferredLanguage';
  var scrollRestoreKey = 'languageScrollRestore';
  var sourceLanguage = document.documentElement.dataset.translationSource || 'id';
  var selectedLanguage = localStorage.getItem(languageKey) === 'en' ? 'en' : 'id';
  var translationPending = false;
  var translateMount;
  var translateScript;
  var translateSelectObserver;
  var translateReadyTimeout;
  var viewportAnchor;
  var viewportAnchorObserver;
  var viewportAnchorFrame;
  var viewportAnchorTimeout;
  var viewportAnchorMaxTimeout;
  var translateWidgetInitialized = false;

  function updateLanguageCookie(language) {
    var cookieValue = language === sourceLanguage ? '' : '/' + sourceLanguage + '/' + language;
    var expiry = language !== sourceLanguage
      ? 'max-age=31536000;'
      : 'expires=Thu, 01 Jan 1970 00:00:00 GMT;';

    document.cookie = 'googtrans=' + cookieValue + '; ' + expiry + ' path=/; SameSite=Lax';
    if (location.hostname.indexOf('.') !== -1) {
      document.cookie = 'googtrans=' + cookieValue + '; ' + expiry +
        ' path=/; domain=' + location.hostname + '; SameSite=Lax';
    }
  }

  function updateLanguageControls() {
    document.querySelectorAll('.language-btn').forEach(function (button) {
      var isSelected = button.dataset.language === selectedLanguage;
      button.classList.toggle('active', isSelected);
      button.setAttribute('aria-pressed', String(isSelected));
      button.setAttribute('aria-busy', String(isSelected && translationPending));
    });
  }

  function showLanguageStatus(message, isLoading) {
    document.querySelectorAll('.language-toggle').forEach(function (toggle) {
      var existingStatus = toggle.querySelector('.language-status');
      if (existingStatus) existingStatus.remove();

      if (!message) return;

      var status = document.createElement('span');
      status.className = 'language-status' + (isLoading ? ' is-loading' : '');
      status.setAttribute('role', 'status');
      status.textContent = message;
      toggle.appendChild(status);
    });
  }

  function restoreViewportAnchor() {
    if (!viewportAnchor || !viewportAnchor.element.isConnected) return;

    var displacement = viewportAnchor.element.getBoundingClientRect().top - viewportAnchor.top;
    if (Math.abs(displacement) > 1) window.scrollBy(0, displacement);
  }

  function releaseViewportAnchor() {
    if (viewportAnchorObserver) viewportAnchorObserver.disconnect();
    if (viewportAnchorFrame) window.cancelAnimationFrame(viewportAnchorFrame);
    window.clearTimeout(viewportAnchorTimeout);
    window.clearTimeout(viewportAnchorMaxTimeout);
    viewportAnchor = null;
    viewportAnchorObserver = null;
    viewportAnchorFrame = null;
  }

  function preserveViewportAnchor() {
    releaseViewportAnchor();

    var pointX = Math.floor(window.innerWidth / 2);
    var pointY = Math.min(Math.floor(window.innerHeight * 0.45), window.innerHeight - 1);
    var element = document.elementFromPoint(pointX, pointY);
    var anchor = element && element.closest('section, article, .step-card, .faq-item');
    if (!anchor) return;

    viewportAnchor = {
      element: anchor,
      top: anchor.getBoundingClientRect().top
    };

    function scheduleRestore() {
      if (!viewportAnchorFrame) {
        viewportAnchorFrame = window.requestAnimationFrame(function () {
          viewportAnchorFrame = null;
          restoreViewportAnchor();
        });
      }

      window.clearTimeout(viewportAnchorTimeout);
      viewportAnchorTimeout = window.setTimeout(releaseViewportAnchor, 450);
    }

    viewportAnchorObserver = new MutationObserver(scheduleRestore);
    viewportAnchorObserver.observe(document.body, {
      childList: true,
      characterData: true,
      subtree: true
    });
    viewportAnchorMaxTimeout = window.setTimeout(releaseViewportAnchor, 10000);
  }

  function persistLanguage(language) {
    selectedLanguage = language;
    localStorage.setItem(languageKey, language);
    document.documentElement.lang = language;
    updateLanguageCookie(language);
    applyLocalizedCopy(language);
    updateLanguageControls();
  }

  function applyLocalizedCopy(language) {
    document.querySelectorAll('[data-copy-id][data-copy-en]').forEach(function (element) {
      element.classList.add('notranslate');
      element.setAttribute('translate', 'no');
      element.textContent = language === 'en' ? element.dataset.copyEn : element.dataset.copyId;
    });
  }

  function captureViewportPosition() {
    var pointX = Math.floor(window.innerWidth / 2);
    var pointY = Math.min(Math.floor(window.innerHeight * 0.45), window.innerHeight - 1);
    var element = document.elementFromPoint(pointX, pointY);
    var anchor = element && element.closest('section[id], article[id], footer[id]');

    if (!anchor) {
      var viewportTop = 0;
      var viewportBottom = window.innerHeight;
      var candidates = Array.prototype.slice.call(
        document.querySelectorAll('section[id], article[id], footer[id]')
      );
      anchor = candidates.find(function (candidate) {
        var bounds = candidate.getBoundingClientRect();
        return bounds.top <= viewportBottom && bounds.bottom >= viewportTop;
      });
    }

    return {
      scrollX: window.scrollX,
      scrollY: window.scrollY,
      anchorId: anchor ? anchor.id : '',
      anchorTop: anchor ? anchor.getBoundingClientRect().top : null
    };
  }

  function reloadToRestoreSourceLanguage(viewportPosition) {
    sessionStorage.setItem(scrollRestoreKey, location.pathname + location.search + location.hash);
    sessionStorage.setItem(scrollRestoreKey + 'X', String(viewportPosition.scrollX));
    sessionStorage.setItem(scrollRestoreKey + 'Y', String(viewportPosition.scrollY));
    sessionStorage.setItem(scrollRestoreKey + 'Anchor', viewportPosition.anchorId);
    sessionStorage.setItem(
      scrollRestoreKey + 'AnchorTop',
      viewportPosition.anchorTop === null ? '' : String(viewportPosition.anchorTop)
    );
    window.location.reload();
  }

  function applySelectedLanguage() {
    var languageSelect = document.querySelector('#google_translate_element select.goog-te-combo');
    if (!languageSelect) return false;

    var targetLanguage = selectedLanguage === sourceLanguage ? '' : selectedLanguage;
    if (targetLanguage && !Array.prototype.some.call(languageSelect.options, function (option) {
      return option.value === targetLanguage;
    })) {
      return false;
    }

    languageSelect.value = targetLanguage;
    languageSelect.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  }

  function clearTranslateWait() {
    window.clearTimeout(translateReadyTimeout);
    translateReadyTimeout = null;
    translationPending = false;
    updateLanguageControls();
    if (translateSelectObserver) translateSelectObserver.disconnect();
    translateSelectObserver = null;
  }

  function failTranslation() {
    clearTranslateWait();
    persistLanguage(sourceLanguage);
    showLanguageStatus('Terjemahan belum dapat dimuat. Periksa koneksi lalu coba lagi.');
  }

  function watchForTranslateSelect() {
    if (applySelectedLanguage()) {
      clearTranslateWait();
      showLanguageStatus('');
      return;
    }

    if (translateSelectObserver) translateSelectObserver.disconnect();
    translateSelectObserver = new MutationObserver(function () {
      if (applySelectedLanguage()) {
        clearTranslateWait();
        showLanguageStatus('');
      }
    });
    translateSelectObserver.observe(translateMount, { childList: true, subtree: true });

    if (!translateReadyTimeout) {
      translateReadyTimeout = window.setTimeout(failTranslation, 15000);
    }
  }

  function initializeGoogleTranslate() {
    if (translateWidgetInitialized || !window.google || !window.google.translate) return;

    translateWidgetInitialized = true;
    new window.google.translate.TranslateElement({
      pageLanguage: sourceLanguage,
      includedLanguages: sourceLanguage === 'id' ? 'en' : 'id',
      autoDisplay: false
    }, 'google_translate_element');
    watchForTranslateSelect();
  }

  function loadGoogleTranslate() {
    if (!translateMount) {
      translateMount = document.createElement('div');
      translateMount.id = 'google_translate_element';
      translateMount.setAttribute('aria-hidden', 'true');
      translateMount.style.display = 'none';
      document.body.appendChild(translateMount);
    }

    window.googleTranslateElementInit = initializeGoogleTranslate;
    if (window.google && window.google.translate) {
      initializeGoogleTranslate();
      watchForTranslateSelect();
      return;
    }

    if (translateScript) {
      watchForTranslateSelect();
      return;
    }

    translateScript = document.createElement('script');
    translateScript.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
    translateScript.async = true;
    translateScript.onerror = function () {
      translateScript = null;
      failTranslation();
    };
    document.head.appendChild(translateScript);
    watchForTranslateSelect();
  }

  function setLanguage(language) {
    if (language !== 'id' && language !== 'en') return;

    var switchingToSourceLanguage = language === sourceLanguage && selectedLanguage !== sourceLanguage;
    var viewportPosition = switchingToSourceLanguage ? captureViewportPosition() : null;
    showLanguageStatus('');
    if (language !== sourceLanguage && language !== selectedLanguage) preserveViewportAnchor();
    persistLanguage(language);

    if (language !== sourceLanguage) {
      loadGoogleTranslate();
      if (applySelectedLanguage()) {
        clearTranslateWait();
      } else {
        translationPending = true;
        updateLanguageControls();
        showLanguageStatus('Memuat terjemahan…', true);
        if (!translateReadyTimeout) {
          translateReadyTimeout = window.setTimeout(failTranslation, 15000);
        }
      }
      return;
    }

    clearTranslateWait();
    if (switchingToSourceLanguage) {
      reloadToRestoreSourceLanguage(viewportPosition);
    }
  }

  function ensureLanguageToggle(container) {
    if (!container) return;

    var toggle = container.querySelector('.language-toggle');
    if (!toggle) {
      toggle = document.createElement('div');
      toggle.className = 'language-toggle';

      ['en', 'id'].forEach(function (language) {
        var button = document.createElement('button');
        button.className = 'language-btn';
        button.type = 'button';
        button.dataset.language = language;
        button.textContent = language.toUpperCase();
        button.setAttribute('aria-label', language === 'en' ? 'Switch to English' : 'Ganti ke Bahasa Indonesia');
        toggle.appendChild(button);
      });

      container.appendChild(toggle);
    }

    toggle.classList.add('notranslate');
    toggle.setAttribute('translate', 'no');
  }

  window.setLanguage = setLanguage;
  document.documentElement.lang = selectedLanguage;

  var savedScrollPath = sessionStorage.getItem(scrollRestoreKey);
  if (savedScrollPath) {
    var savedScrollX = Number(sessionStorage.getItem(scrollRestoreKey + 'X'));
    var savedScrollY = Number(sessionStorage.getItem(scrollRestoreKey + 'Y'));
    var savedAnchorId = sessionStorage.getItem(scrollRestoreKey + 'Anchor');
    var savedAnchorTop = Number(sessionStorage.getItem(scrollRestoreKey + 'AnchorTop'));
    sessionStorage.removeItem(scrollRestoreKey);
    sessionStorage.removeItem(scrollRestoreKey + 'X');
    sessionStorage.removeItem(scrollRestoreKey + 'Y');
    sessionStorage.removeItem(scrollRestoreKey + 'Anchor');
    sessionStorage.removeItem(scrollRestoreKey + 'AnchorTop');
    if (savedScrollPath === location.pathname + location.search + location.hash &&
        Number.isFinite(savedScrollX) && Number.isFinite(savedScrollY)) {
      var restorationTimeout;
      function restoreSavedPosition() {
        window.clearTimeout(restorationTimeout);
        var anchor = savedAnchorId && document.getElementById(savedAnchorId);
        var targetScrollY = anchor && Number.isFinite(savedAnchorTop)
          ? window.scrollY + anchor.getBoundingClientRect().top - savedAnchorTop
          : savedScrollY;
        window.scrollTo(savedScrollX, targetScrollY);
        document.documentElement.classList.remove('language-scroll-restoring');
      }

      restorationTimeout = window.setTimeout(restoreSavedPosition, 2500);
      var fontsReady = document.fonts && document.fonts.ready
        ? document.fonts.ready
        : Promise.resolve();
      fontsReady.then(function () {
        window.requestAnimationFrame(function () {
          window.requestAnimationFrame(restoreSavedPosition);
        });
      });
    } else {
      document.documentElement.classList.remove('language-scroll-restoring');
    }
  }

  document.querySelectorAll('.nav-logo-sub, .public-nav-brand span, .footer-logo-text span, .public-footer-logo span span')
    .forEach(function (brandName) {
      brandName.setAttribute('translate', 'no');
    });

  document.querySelectorAll('.nav-actions').forEach(ensureLanguageToggle);

  var mobileMenu = document.getElementById('public-mobile-menu');
  if (mobileMenu) ensureLanguageToggle(mobileMenu);

  if (!document.querySelector('.language-toggle')) {
    ensureLanguageToggle(document.querySelector('.public-nav-inner'));
  }

  document.querySelectorAll('.language-toggle').forEach(function (toggle) {
    toggle.classList.add('notranslate');
    toggle.setAttribute('translate', 'no');
    toggle.setAttribute('role', 'group');
    toggle.setAttribute('aria-label', 'Pilih bahasa / Choose language');
    toggle.querySelectorAll('.language-btn').forEach(function (button) {
      button.classList.add('notranslate');
      button.setAttribute('translate', 'no');
      var language = button.dataset.language || (button.id === 'btn-en' ? 'en' : 'id');
      button.dataset.language = language;
      button.addEventListener('click', function () {
        setLanguage(language);
      });
    });
  });
  applyLocalizedCopy(selectedLanguage);
  updateLanguageControls();

  if (selectedLanguage !== sourceLanguage) {
    updateLanguageCookie(selectedLanguage);
    translationPending = true;
    updateLanguageControls();
    showLanguageStatus('Memuat terjemahan…', true);
    loadGoogleTranslate();
    if (!translateReadyTimeout) {
      translateReadyTimeout = window.setTimeout(failTranslation, 15000);
    }
  } else {
    updateLanguageCookie(sourceLanguage);
  }
})();
