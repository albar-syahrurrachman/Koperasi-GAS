<script src="/gas_web/assets/js/jquery.min.js"></script>

<script src="/gas_web/assets/dist/js/bootstrap.bundle.min.js"></script>

<script
  src="https://cdn.jsdelivr.net/npm/chart.js@4.2.1/dist/chart.umd.min.js"
  integrity="sha384-gdQErvCNWvHQZj6XZM0dNsAoY4v+j5P1XDpNkcM3HJG1Yx04ecqIHk7+4VBOCHOG"
  crossorigin="anonymous"></script>

<!-- SELECT2 JS (needs jQuery loaded first) -->
<script src="/gas_web/assets/plugins/select2/js/select2.min.js"></script>

<!-- Dashboard local scripts (use absolute path so it resolves regardless of current page) -->
<script src="/gas_web/login/admin/dashboard/dashboard.js"></script>

<!-- Ensure Bootstrap Dropdown Works -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Initialize all Bootstrap dropdowns
  var dropdownElementList = [].slice.call(document.querySelectorAll('[data-bs-toggle="dropdown"]'));
  var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
    return new bootstrap.Dropdown(dropdownToggleEl);
  });
  
  // Force show all dropdown items (fix for first-child visibility)
  var dropdownItems = document.querySelectorAll('.navbar .dropdown-item');
  dropdownItems.forEach(function(item) {
    item.style.display = 'block';
    item.style.visibility = 'visible';
    item.style.opacity = '1';
  });
  
  // Debug: log dropdown items count
  console.log('Bootstrap dropdowns initialized:', dropdownList.length);
  console.log('Dropdown items found:', dropdownItems.length);
  dropdownItems.forEach(function(item, index) {
    console.log('Item ' + index + ':', item.textContent.trim());
  });
});
</script>

<!-- Modal Segera Hadir -->
<div id="comingSoonModal" style="
  display:none;
  position:fixed;
  inset:0;
  background:rgba(0,0,0,0.5);
  z-index:9999;
  align-items:center;
  justify-content:center;">
  <div style="
    background:white;
    border-radius:12px;
    padding:32px;
    max-width:400px;
    width:90%;
    text-align:center;
    box-shadow:0 20px 60px rgba(0,0,0,0.3);">
    <div style="margin-bottom:16px;">
      <i class="fe fe-clock" style="
        font-size: 56px; 
        color: #ea580c;
        display: block;
        text-align: center;">
      </i>
    </div>
    <h4 style="
      font-size:20px; 
      font-weight:700; 
      color:#1f2937;
      margin-bottom:8px;">
      Segera Hadir
    </h4>
    <p id="comingSoonFeature" style="
      color:#6b7280; 
      margin-bottom:24px;
      font-size:14px;">
    </p>
    <p style="
      color:#9ca3af; 
      font-size:13px;
      margin-bottom:24px;">
      Fitur ini sedang dalam pengembangan 
      dan akan segera tersedia.
    </p>
    <button onclick="closeComingSoon()" style="
      background:#ea580c;
      color:white;
      border:none;
      padding:10px 32px;
      border-radius:8px;
      font-weight:600;
      cursor:pointer;
      font-size:14px;">
      Mengerti
    </button>
  </div>
</div>

<script>
function showComingSoon(event, featureName) {
  event.preventDefault();
  document.getElementById('comingSoonFeature')
    .textContent = 'Fitur "' + featureName + 
    '" belum tersedia saat ini.';
  const modal = document.getElementById('comingSoonModal');
  modal.style.display = 'flex';
}

function closeComingSoon() {
  document.getElementById('comingSoonModal')
    .style.display = 'none';
}

// Tutup modal saat klik di luar
document.getElementById('comingSoonModal')
  .addEventListener('click', function(e) {
    if (e.target === this) closeComingSoon();
  });
</script>

<script>
(function(global) {
  function escapeAdminDialogText(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function hasBootstrapModal() {
    return typeof bootstrap !== 'undefined' && bootstrap.Modal;
  }

  function createDialogElement(config) {
    var id = 'adminDialog_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
    var modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = id;
    modal.tabIndex = -1;
    modal.setAttribute('aria-hidden', 'true');

    var title = escapeAdminDialogText(config.title || 'Informasi');
    var message = escapeAdminDialogText(config.message || '');
    var confirmText = escapeAdminDialogText(config.confirmText || 'Oke');
    var cancelText = escapeAdminDialogText(config.cancelText || 'Batal');
    var confirmClass = escapeAdminDialogText(config.confirmButtonClass || 'btn-primary');
    var cancelClass = escapeAdminDialogText(config.cancelButtonClass || 'btn-light');

    var cancelButtonHtml = config.type === 'confirm'
      ? '<button type="button" class="btn ' + cancelClass + '" data-role="cancel">' + cancelText + '</button>'
      : '';

    modal.innerHTML =
      '<div class="modal-dialog modal-dialog-centered">' +
        '<div class="modal-content">' +
          '<div class="modal-header">' +
            '<h5 class="modal-title">' + title + '</h5>' +
            '<button type="button" class="btn-close" data-role="cancel" aria-label="Close"></button>' +
          '</div>' +
          '<div class="modal-body">' +
            '<p class="mb-0">' + message + '</p>' +
          '</div>' +
          '<div class="modal-footer">' +
            cancelButtonHtml +
            '<button type="button" class="btn ' + confirmClass + '" data-role="confirm">' + confirmText + '</button>' +
          '</div>' +
        '</div>' +
      '</div>';

    document.body.appendChild(modal);
    return modal;
  }

  function showDialog(config) {
    if (!hasBootstrapModal()) {
      if (config.type === 'confirm') {
        return Promise.resolve(window.confirm(config.message || 'Apakah Anda yakin ingin melanjutkan?'));
      }
      window.alert((config.title ? config.title + '\n\n' : '') + (config.message || ''));
      return Promise.resolve(true);
    }

    var hasOpenModal = document.querySelectorAll('.modal.show').length > 0;

    return new Promise(function(resolve) {
      var modalEl = createDialogElement(config);

      if (hasOpenModal) {
        modalEl.className = 'admin-dialog-overlay';
        modalEl.style.cssText = [
          'position: fixed',
          'inset: 0',
          'z-index: 10600',
          'display: flex',
          'align-items: center',
          'justify-content: center',
          'padding: 1rem',
          'background: rgba(0, 0, 0, 0.5)'
        ].join(';');
        modalEl.setAttribute('role', 'dialog');
        modalEl.setAttribute('aria-modal', 'true');

        var customDialog = modalEl.querySelector('.modal-dialog');
        if (customDialog) {
          customDialog.style.cssText = 'width: 100%; max-width: 500px; margin: 0;';
        }

        var customContent = modalEl.querySelector('.modal-content');
        if (customContent) {
          customContent.style.cssText = 'background: #fff; border-radius: .5rem; box-shadow: 0 1rem 3rem rgba(0, 0, 0, .35);';
        }

        var settled = false;
        var openModal = document.querySelector('.modal.show');
        var openModalVisibilityBackup = null;
        var interactiveElementsBackup = [];
        
        if (openModal) {
          // Backup dan sembunyikan modal (visibility:hidden tidak memicu reflow)
          console.log('[TRACE]', performance.now(), 'Modal belakang di-disable, jumlah elemen:', openModal.querySelectorAll('button, input, select, textarea, a[href]').length);
          openModalVisibilityBackup = openModal.style.visibility;
          openModal.style.visibility = 'hidden';
          
          // Backup dan disable semua elemen interaktif di dalam modal
          var interactiveElements = openModal.querySelectorAll('button, input, select, textarea, a[href]');
          interactiveElements.forEach(function(element) {
            var backup = {
              element: element,
              wasDisabled: element.disabled || false,
              wasPointerEventsNone: element.style.pointerEvents === 'none'
            };
            interactiveElementsBackup.push(backup);
            
            if (element.tagName.toLowerCase() === 'a') {
              element.style.pointerEvents = 'none';
            } else {
              element.disabled = true;
            }
          });
        }
        
        var settleCustomWithRestore = function(result) {
          if (settled) return;
          settled = true;
          document.removeEventListener('keydown', handleCustomKeydown);
          console.log('[TRACE]', performance.now(), 'settleCustomWithRestore mulai, akan remove overlay');
          modalEl.remove();
          setTimeout(function() {
            console.log('[TRACE]', performance.now(), 'setTimeout restore mulai jalan');
            // Restore visibility modal belakang
            if (openModal) {
              if (openModalVisibilityBackup === '' || openModalVisibilityBackup === null || openModalVisibilityBackup === undefined) {
                openModal.style.visibility = '';
              } else {
                openModal.style.visibility = openModalVisibilityBackup;
              }
            }
            
            // Restore disabled state semua elemen interaktif
            interactiveElementsBackup.forEach(function(backup) {
              if (backup.element.tagName.toLowerCase() === 'a') {
                if (backup.wasPointerEventsNone) {
                  backup.element.style.pointerEvents = 'none';
                } else {
                  backup.element.style.pointerEvents = '';
                }
              } else {
                backup.element.disabled = backup.wasDisabled;
              }
            });
          }, 0);
          console.log('[TRACE]', performance.now(), 'Restore selesai. Cek tombol ud_cancel disabled?', document.getElementById('ud_cancel') ? document.getElementById('ud_cancel').disabled : 'elemen tidak ditemukan');
          resolve(result);
        };
        
        var handleCustomKeydown = function(event) {
          if (event.key === 'Escape' && config.type !== 'confirm') {
            settleCustomWithRestore(true);
          }
        };

        var customConfirmBtn = modalEl.querySelector('[data-role="confirm"]');
        var customCancelBtns = modalEl.querySelectorAll('[data-role="cancel"]');
        if (customConfirmBtn) {
          customConfirmBtn.addEventListener('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            settleCustomWithRestore(true);
          });
        }
        customCancelBtns.forEach(function(btn) {
          btn.addEventListener('click', function(event) {
            console.log('[TRACE]', performance.now(), 'Tombol Batal overlay diklik');
            event.preventDefault();
            event.stopPropagation();
            settleCustomWithRestore(config.type === 'confirm' ? false : true);
          });
        });

        document.body.appendChild(modalEl);
        document.addEventListener('keydown', handleCustomKeydown);
        return;
      }

      var body = document.body;
      var bodyState = {
        className: body.className,
        paddingRight: body.style.paddingRight,
        overflow: body.style.overflow
      };
      var existingModalCount = document.querySelectorAll('.modal.show').length;
      var dialogZIndex = existingModalCount > 0 ? 1070 : 1055;
      var backdropZIndex = existingModalCount > 0 ? 1060 : 1050;
      var dialogBackdrop = null;
      modalEl.style.zIndex = String(dialogZIndex);
      var instance = new bootstrap.Modal(modalEl, {
        backdrop: 'static',
        keyboard: config.type !== 'confirm'
      });
      var settled = false;

      function settle(result) {
        if (settled) return;
        settled = true;
        resolve(result);
        instance.hide();
      }

      var confirmBtn = modalEl.querySelector('[data-role="confirm"]');
      var cancelBtns = modalEl.querySelectorAll('[data-role="cancel"]');

      if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
          settle(true);
        });
      }

      cancelBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
          settle(config.type === 'confirm' ? false : true);
        });
      });

      modalEl.addEventListener('hidden.bs.modal', function() {
        if (!settled) {
          resolve(config.type === 'confirm' ? false : true);
        }
        if (dialogBackdrop && dialogBackdrop.parentNode) dialogBackdrop.remove();
        body.className = bodyState.className;
        body.style.paddingRight = bodyState.paddingRight;
        body.style.overflow = bodyState.overflow;
        modalEl.remove();
      }, { once: true });

      modalEl.addEventListener('shown.bs.modal', function() {
        var backdrops = document.querySelectorAll('.modal-backdrop');
        dialogBackdrop = backdrops.length ? backdrops[backdrops.length - 1] : null;
        if (dialogBackdrop) {
          dialogBackdrop.dataset.adminDialogBackdrop = 'true';
          dialogBackdrop.style.zIndex = String(backdropZIndex);
        }
        modalEl.style.zIndex = String(dialogZIndex);
      }, { once: true });

      instance.show();
    });
  }

  global.showAdminConfirmationDialog = function(options) {
    var config = options || {};
    return showDialog({
      type: 'confirm',
      title: config.title || 'Konfirmasi',
      message: config.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
      confirmText: config.confirmText || 'Ya, Lanjutkan',
      cancelText: config.cancelText || 'Batal',
      confirmButtonClass: config.confirmButtonClass || 'btn-primary',
      cancelButtonClass: config.cancelButtonClass || 'btn-light'
    });
  };

  global.showAdminInfoDialog = function(options) {
    var config = options || {};
    return showDialog({
      type: 'alert',
      title: config.title || 'Informasi',
      message: config.message || '',
      confirmText: config.buttonText || 'Tutup',
      confirmButtonClass: config.confirmButtonClass || 'btn-primary'
    });
  };
})(window);

// =========================================================================
// GLOBAL ENTERPRISE SILENT REFRESH ENGINE FOR ADMIN
// Automatically syncs data in background every 30s without jarring reload
// =========================================================================
(function() {
  'use strict';

  var REFRESH_INTERVAL_MS = 30000; // 30 seconds
  var IDLE_TIMEOUT_MS = 4000;      // must be idle for 4 seconds after user interaction
  var lastUserActivity = Date.now();
  var isRefreshing = false;

  // Track user activity to prevent refreshing during active interaction
  ['mousemove', 'keydown', 'touchstart', 'scroll'].forEach(function(evt) {
    window.addEventListener(evt, function() {
      lastUserActivity = Date.now();
    }, { passive: true });
  });

  function isSafeToRefresh() {
    // 1. Don't refresh if document is hidden
    if (document.hidden) return false;

    // 2. Don't refresh if user interacted very recently
    if (Date.now() - lastUserActivity < IDLE_TIMEOUT_MS) return false;

    // 3. Don't refresh if any modal is open
    var hasOpenModal = document.querySelector('.modal.show, .modal[style*="display: block"], #comingSoonModal[style*="display: flex"], [data-admin-dialog-backdrop]');
    if (hasOpenModal) return false;

    // 4. Don't refresh if user is currently focused on an input/select/textarea
    var activeEl = document.activeElement;
    if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA' || activeEl.tagName === 'SELECT' || activeEl.isContentEditable)) {
      if (activeEl.value && activeEl.value.trim().length > 0) return false;
    }

    // 5. Don't refresh on forms / edit / create / delete pages
    var path = window.location.pathname.toLowerCase();
    var blacklistKeywords = ['tambah', 'create', 'edit', 'delete', 'ubah', 'kwitansi', 'confirm'];
    for (var i = 0; i < blacklistKeywords.length; i++) {
      if (path.indexOf(blacklistKeywords[i]) !== -1) return false;
    }

    return true;
  }

  function triggerSilentRefresh() {
    if (isRefreshing || !isSafeToRefresh()) return;

    // A. Check if current page registered custom silent refresh handler
    if (typeof window.pageSilentRefresh === 'function') {
      try {
        window.pageSilentRefresh();
      } catch (e) {
        console.warn('[SilentRefresh] Custom page handler error:', e);
      }
      return;
    }

    // B. Check for jQuery DataTables with ajax
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
      try {
        var tables = window.jQuery.fn.dataTable.tables({ api: true });
        if (tables && tables.length > 0) {
          var hasAjaxTable = false;
          tables.each(function() {
            if (this.ajax && typeof this.ajax.reload === 'function') {
              this.ajax.reload(null, false);
              hasAjaxTable = true;
            }
          });
          if (hasAjaxTable) return;
        }
      } catch (err) {
        // Fallback to fetch
      }
    }

    // C. Non-ajax pages: Background Fetch & Seamless DOM Sync
    isRefreshing = true;

    var sep = window.location.href.indexOf('?') !== -1 ? '&' : '?';
    var fetchUrl = window.location.href + sep + '_sync_ts=' + Date.now();

    fetch(fetchUrl, {
      method: 'GET',
      cache: 'no-store',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Cache-Control': 'no-cache, no-store, must-revalidate',
        'Pragma': 'no-cache'
      }
    })
    .then(function(res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.text();
    })
    .then(function(html) {
      var parser = new DOMParser();
      var newDoc = parser.parseFromString(html, 'text/html');

      // 1. Sync Live Clock Badge if exists
      var curClock = document.getElementById('rekapLiveClockText');
      var newClock = newDoc.getElementById('rekapLiveClockText');
      if (curClock && newClock) {
        curClock.textContent = newClock.textContent;
      }

      // 2. Sync Rekap Table if exists
      var curRekapTbody = document.getElementById('rekapTableBody');
      var newRekapTbody = newDoc.getElementById('rekapTableBody');
      if (curRekapTbody && newRekapTbody) {
        if (curRekapTbody.innerHTML !== newRekapTbody.innerHTML) {
          curRekapTbody.innerHTML = newRekapTbody.innerHTML;
          if (typeof window.rekapReinit === 'function') {
            window.rekapReinit();
          }
        }
      }

      // 3. Sync Standard Tables (e.g. Setoran / Pencairan / Dashboard / Users)
      var curTables = document.querySelectorAll('table:not(#rekap_table)');
      curTables.forEach(function(curTable) {
        if (!curTable.id) return;
        var newTable = newDoc.getElementById(curTable.id);
        if (newTable) {
          var curTbody = curTable.querySelector('tbody');
          var newTbody = newTable.querySelector('tbody');
          if (curTbody && newTbody && curTbody.innerHTML !== newTbody.innerHTML) {
            curTbody.innerHTML = newTbody.innerHTML;
          }
        }
      });

      // 4. Sync Summary Cards & KPI Badges (e.g. total numbers, balances)
      var syncSelectors = [
        '#rekapLiveClockWrapper',
        '#rekapLiveClockText',
        '.rekap-summary-card',
        '.stat-card',
        '.summary-box',
        '#notifBadge',
        '.badge-notif'
      ];
      syncSelectors.forEach(function(selector) {
        var curEls = document.querySelectorAll(selector);
        var newEls = newDoc.querySelectorAll(selector);
        if (curEls.length && newEls.length && curEls.length === newEls.length) {
          curEls.forEach(function(el, idx) {
            // Guard 1: Skip if element is flagged not to sync
            if (el.hasAttribute('data-no-sync') || el.closest('[data-no-sync]')) return;

            // Guard 2: Never overwrite valid loaded live numeric figures with unhydrated 0 or empty placeholder
            var curText = (el.textContent || '').trim();
            var newText = (newEls[idx].textContent || '').trim();
            var isPlaceholder = (newText === '0' || newText === 'Rp 0' || newText === 'Rp. 0' || newText === '-' || newText === '');
            var hasLiveValue = (curText !== '0' && curText !== 'Rp 0' && curText !== 'Rp. 0' && curText !== '-' && curText !== '');
            if (isPlaceholder && hasLiveValue) {
              return;
            }

            if (el.innerHTML !== newEls[idx].innerHTML) {
              el.innerHTML = newEls[idx].innerHTML;
            }
          });
        }
      });

      // 5. Dispatch custom event for pages that want to hook into refresh
      document.dispatchEvent(new CustomEvent('admin:silentRefreshDone', { detail: { doc: newDoc } }));
    })
    .catch(function(err) {
      console.debug('[SilentRefresh] Sync notice:', err.message);
    })
    .finally(function() {
      isRefreshing = false;
    });
  }

  // Set recurring interval
  setInterval(triggerSilentRefresh, REFRESH_INTERVAL_MS);

  // When tab becomes visible after being backgrounded, trigger sync
  document.addEventListener('visibilitychange', function() {
    if (!document.hidden && Date.now() - lastUserActivity > 15000) {
      triggerSilentRefresh();
    }
  });

  // Expose manual trigger for buttons or scripts if needed
  window.adminTriggerSilentRefresh = triggerSilentRefresh;
})();
</script>