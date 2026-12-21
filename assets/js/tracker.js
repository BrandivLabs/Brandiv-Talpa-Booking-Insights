(function () {
  'use strict';

  var C = window.btbiConfig;
  if (!C || !C.endpoint) return;

  var KEY = 'btbi_sid';
  var queue = [];
  var popupState = null; // { id, start }
  var sent = false;

  // --- Session ID ---
  function sid() {
    var consent = hasConsent();
    if (C.consentMode === 'always' || consent) {
      var id = sessionStorage.getItem(KEY);
      if (!id) {
        id = hex(32);
        sessionStorage.setItem(KEY, id);
      }
      return id;
    }
    return hex(32); // anonymous: fresh per page
  }

  function hex(len) {
    var arr = new Uint8Array(len / 2);
    crypto.getRandomValues(arr);
    return Array.from(arr, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  }

  // --- Fingerprint (lightweight) ---
  function fingerprint() {
    var raw = [
      screen.width, screen.height, screen.colorDepth,
      Intl.DateTimeFormat().resolvedOptions().timeZone,
      navigator.language,
      navigator.platform
    ].join('|');
    return simpleHash(raw);
  }

  function simpleHash(str) {
    var h = 0;
    for (var i = 0; i < str.length; i++) {
      h = ((h << 5) - h + str.charCodeAt(i)) | 0;
    }
    return Math.abs(h).toString(16).padStart(8, '0');
  }

  // --- Consent detection ---
  function hasConsent() {
    // CookieYes
    if (typeof getCkyConsent === 'function') {
      try { return getCkyConsent().analytics; } catch (e) { /* */ }
    }
    // Complianz
    if (typeof cmplz_has_consent === 'function') {
      try { return cmplz_has_consent('statistics'); } catch (e) { /* */ }
    }
    // Cookiebot
    if (window.Cookiebot && window.Cookiebot.consent) {
      return !!window.Cookiebot.consent.statistics;
    }
    // WP Consent API
    if (typeof wp_has_consent === 'function') {
      try { return wp_has_consent('statistics'); } catch (e) { /* */ }
    }
    return false;
  }

  // --- Context ---
  function context() {
    var params = new URLSearchParams(location.search);
    var ref = '';
    try { ref = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) { /* */ }

    return {
      ref: ref,
      landing: location.pathname,
      utm_source: params.get('utm_source') || '',
      utm_medium: params.get('utm_medium') || '',
      utm_campaign: params.get('utm_campaign') || '',
      gclid: params.has('gclid'),
      msclkid: params.has('msclkid'),
      fbclid: params.has('fbclid'),
      device: deviceType(),
      lang: document.documentElement.lang || navigator.language || ''
    };
  }

  function deviceType() {
    var w = window.innerWidth;
    if (w <= 768) return 'mobile';
    if (w <= 1024) return 'tablet';
    return 'desktop';
  }

  // --- Event helpers ---
  function push(type, path, label, value) {
    queue.push({ t: type, p: path || location.pathname, l: label || '', v: value || 0 });
  }

  function flush() {
    if (queue.length === 0) return;

    var payload = JSON.stringify({
      sid: sid(),
      fp: fingerprint(),
      consent: hasConsent(),
      ctx: context(),
      events: queue.splice(0, 25)
    });

    if (navigator.sendBeacon) {
      navigator.sendBeacon(C.endpoint, payload);
    } else {
      fetch(C.endpoint, {
        method: 'POST',
        body: payload,
        keepalive: true,
        headers: { 'Content-Type': 'text/plain' }
      }).catch(function () { /* silent */ });
    }
  }

  // --- Pageview ---
  push('pageview');

  // --- Appointment button clicks ---
  var btnRegex = C.buttonRegex ? new RegExp(C.buttonRegex, 'i') : null;
  var btnSelector = C.buttonSelector || '';

  document.addEventListener('click', function (e) {
    var el = e.target.closest('a, button, [role="button"]');
    if (!el) return;

    // Check text match
    var text = (el.textContent || '').trim();
    if (btnRegex && btnRegex.test(text)) {
      push('appt_click', location.pathname, text.substring(0, 100));
      flush();
      return;
    }

    // Check selector match
    if (btnSelector && el.matches(btnSelector)) {
      push('appt_click', location.pathname, text.substring(0, 100));
      flush();
      return;
    }

    // Phone click
    var href = el.getAttribute('href') || '';
    if (href.indexOf('tel:') === 0) {
      push('phone_click', location.pathname, href.replace('tel:', ''));
      flush();
      return;
    }

    // Email click
    if (href.indexOf('mailto:') === 0) {
      push('email_click', location.pathname, href.replace('mailto:', '').split('?')[0]);
      flush();
      return;
    }

    // Outbound booking link
    if (href && C.bookingHosts) {
      try {
        var linkHost = new URL(href, location.origin).hostname;
        for (var i = 0; i < C.bookingHosts.length; i++) {
          if (linkHost.indexOf(C.bookingHosts[i]) !== -1) {
            push('booking_outbound', location.pathname, linkHost);
            flush();
            return;
          }
        }
      } catch (e) { /* */ }
    }
  }, true);

  // --- Elementor popup tracking ---
  function setupPopupTracking() {
    if (!window.jQuery) return;

    jQuery(document).on('elementor/popup/show', function (event, id) {
      var modal = document.getElementById('elementor-popup-modal-' + id);
      if (!modal) return;

      var iframe = modal.querySelector('iframe');
      if (!iframe) return;

      var src = iframe.getAttribute('src') || '';
      var isBooking = false;
      if (C.bookingHosts) {
        for (var i = 0; i < C.bookingHosts.length; i++) {
          if (src.indexOf(C.bookingHosts[i]) !== -1) {
            isBooking = true;
            break;
          }
        }
      }
      if (!isBooking) return;

      popupState = { id: id, start: Date.now(), iframe: iframe };
      push('popup_open', location.pathname, String(id));
      flush();
    });

    jQuery(document).on('elementor/popup/hide', function (event, id) {
      if (popupState && popupState.id === id) {
        var ms = Date.now() - popupState.start;
        push('popup_close', location.pathname, String(id), ms);
        popupState = null;
        flush();
      }
    });
  }

  // --- Widget interaction (iframe focus) ---
  window.addEventListener('blur', function () {
    setTimeout(function () {
      if (!popupState || !popupState.iframe) return;
      if (document.activeElement === popupState.iframe) {
        push('widget_interact', location.pathname);
        flush();
      }
    }, 0);
  });

  // --- Pagehide: flush + close popup ---
  window.addEventListener('pagehide', function () {
    if (popupState) {
      var ms = Date.now() - popupState.start;
      push('popup_close', location.pathname, String(popupState.id), ms);
      popupState = null;
    }
    flush();
  });

  // --- Consent update: re-check and re-send if newly granted ---
  window.addEventListener('cookieyes_consent_update', function () {
    if (hasConsent() && !sent) {
      sent = true;
      flush();
    }
  });

  // --- Init ---
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      setupPopupTracking();
      flush();
    });
  } else {
    setupPopupTracking();
    flush();
  }
})();
