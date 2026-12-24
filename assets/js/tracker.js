(function () {
  'use strict';

  var C = window.btbiConfig;
  if (!C || !C.endpoint) return;

  var KEY = 'btbi_sid';
  var queue = [];
  var popupState = null; // { id, start, container, interacted }
  var pageSid = hex(32);

  // --- Session ID ---
  // One ID per page without consent; with consent the page's ID becomes the visit ID, keeping earlier events linked.
  function sid() {
    if (C.consentMode === 'always' || hasConsent()) {
      var id = null;
      try { id = sessionStorage.getItem(KEY); } catch (e) { /* storage blocked */ }
      if (!id) {
        id = pageSid;
        try { sessionStorage.setItem(KEY, id); } catch (e) { /* */ }
      }
      pageSid = id;
      return id;
    }
    return pageSid;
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
    // CookieYes: { categories: { analytics: bool } }
    if (typeof getCkyConsent === 'function') {
      try {
        var cky = getCkyConsent();
        return !!(cky && (cky.categories ? cky.categories.analytics : cky.analytics));
      } catch (e) { /* */ }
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

      openPopup(String(id), modal);
    });

    jQuery(document).on('elementor/popup/hide', function (event, id) {
      if (popupState && popupState.id === String(id)) {
        closePopup();
      }
    });
  }

  function openPopup(id, container) {
    if (popupState) return;
    popupState = { id: id, start: Date.now(), container: container, interacted: false };
    push('popup_open', location.pathname, id);
    flush();
  }

  function closePopup() {
    if (!popupState) return;
    push('popup_close', location.pathname, popupState.id, Date.now() - popupState.start);
    popupState = null;
    flush();
  }

  // --- Site booking window (e.g. TalpaDent's #dc-modal holding the Doctena calendar) ---
  function setupModalTracking() {
    var sel = C.modalSelector || '';
    if (!sel || !window.MutationObserver) return;
    var modal = document.querySelector(sel);
    if (!modal) return;
    var isOpen = function () {
      return modal.getAttribute('aria-hidden') === 'false' || modal.classList.contains('dc-open');
    };
    new MutationObserver(function () {
      if (isOpen()) {
        openPopup('booking-window', modal);
      } else if (popupState && popupState.container === modal) {
        closePopup();
      }
    }).observe(modal, { attributes: true, attributeFilter: ['class', 'aria-hidden', 'style'] });
  }

  // --- Widget interaction: focus moving into the booking iframe blurs this window ---
  window.addEventListener('blur', function () {
    setTimeout(function () {
      if (!popupState || popupState.interacted) return;
      var el = document.activeElement;
      if (el && el.tagName === 'IFRAME' && popupState.container.contains(el)) {
        popupState.interacted = true;
        push('widget_interact', location.pathname, popupState.id);
        flush();
      }
    }, 0);
  });

  // --- Pagehide: flush + close popup ---
  window.addEventListener('pagehide', function () {
    if (popupState) {
      push('popup_close', location.pathname, popupState.id, Date.now() - popupState.start);
      popupState = null;
    }
    flush();
  });

  // --- Consent granted mid-page: adopt this page's ID as the visit ID so the journey stays linked ---
  document.addEventListener('cookieyes_consent_update', function () {
    if (hasConsent()) {
      sid();
    }
  });

  // --- Init ---
  function init() {
    setupPopupTracking();
    setupModalTracking();
    flush();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
