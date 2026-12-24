(function () {
  'use strict';

  if (!window.btbiAdmin) return;

  var API = btbiAdmin.restUrl;
  var NONCE = btbiAdmin.nonce;

  function fetchJson(endpoint, params) {
    var url = new URL(API + endpoint, location.origin);
    if (params) {
      Object.keys(params).forEach(function (k) {
        if (params[k] !== '' && params[k] != null) {
          url.searchParams.set(k, params[k]);
        }
      });
    }
    return fetch(url.toString(), {
      headers: { 'X-WP-Nonce': NONCE }
    }).then(function (r) { return r.json(); });
  }

  function esc(str) {
    var div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  function formatMs(ms) {
    if (!ms) return '—';
    var secs = Math.floor(ms / 1000);
    var m = Math.floor(secs / 60);
    var s = secs % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
  }

  function formatEur(cents) {
    return '€' + (cents / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  var CHANNEL_LABELS = {
    seo_organic: 'SEO (Organic Search)',
    maps: 'Maps',
    direct: 'Direct',
    direct_wom: 'Direct - word of mouth',
    direct_returning: 'Direct - returning customer',
    staff_phone: 'Staff / phone booking',
    paid_google: 'Google Ads',
    paid_microsoft: 'Microsoft Ads',
    social: 'Social',
    email: 'Email',
    ai: 'AI',
    referral: 'Referral'
  };

  function badge(sub) {
    return '<span class="btbi-badge btbi-badge--' + esc(sub) + '">' + esc(CHANNEL_LABELS[sub] || sub) + '</span>';
  }

  function statusBadge(status) {
    var cls = { abandoned: 'btbi-kpi--orange', recovered: 'btbi-kpi--green', lost: 'btbi-kpi--red' };
    var c = cls[status] || '';
    return '<span class="btbi-badge" style="' +
      (status === 'abandoned' ? 'background:#fef3c7;color:#92400e;' :
       status === 'recovered' ? 'background:#dcfce7;color:#166534;' :
       status === 'lost' ? 'background:#fee2e2;color:#991b1b;' :
       status === 'converted' ? 'background:#dbeafe;color:#1e40af;' : '') +
      '">' + esc(status) + '</span>';
  }

  // --- Shared date controls ---
  function getDates() {
    return {
      from: document.getElementById('btbi-from') ? document.getElementById('btbi-from').value : '',
      to: document.getElementById('btbi-to') ? document.getElementById('btbi-to').value : ''
    };
  }

  function setupDateControls(loadFn) {
    var preset = document.getElementById('btbi-preset');
    var fromEl = document.getElementById('btbi-from');
    var toEl = document.getElementById('btbi-to');

    if (preset) {
      preset.addEventListener('change', function () {
        if (this.value === 'custom') return;
        var d = new Date();
        toEl.value = d.toISOString().slice(0, 10);
        d.setDate(d.getDate() - parseInt(this.value));
        fromEl.value = d.toISOString().slice(0, 10);
        loadFn();
      });
    }
    if (fromEl) fromEl.addEventListener('change', function () { if (preset) preset.value = 'custom'; loadFn(); });
    if (toEl) toEl.addEventListener('change', function () { if (preset) preset.value = 'custom'; loadFn(); });
  }

  function renderPagination(data, loadFn, currentPage) {
    var pag = document.getElementById('btbi-pagination');
    if (!pag) return;
    pag.innerHTML = 'Page ' + data.page + ' of ' + data.pages + ' (' + data.total + ' total)';

    if (data.page > 1) {
      var prev = document.createElement('button');
      prev.className = 'button';
      prev.textContent = 'Previous';
      prev.onclick = function () { loadFn(data.page - 1); };
      pag.prepend(prev);
    }
    if (data.page < data.pages) {
      var next = document.createElement('button');
      next.className = 'button';
      next.textContent = 'Next';
      next.onclick = function () { loadFn(data.page + 1); };
      pag.append(next);
    }
  }

  // ==========================================
  // ABANDONED BOOKINGS SCREEN
  // ==========================================
  var abandonedTable = document.querySelector('.btbi-wrap #btbi-leads-table');
  var isAbandoned = abandonedTable && document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('Abandoned') !== -1;

  if (isAbandoned) {
    function loadAbandoned(page) {
      var dates = getDates();
      var channel = document.getElementById('btbi-channel-filter') ? document.getElementById('btbi-channel-filter').value : '';
      var status = document.getElementById('btbi-status-filter') ? document.getElementById('btbi-status-filter').value : '';

      fetchJson('leads/abandoned-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-total').textContent = k.total;
        document.getElementById('kpi-rate').textContent = k.recovery_rate + '%';
        document.getElementById('kpi-popup').textContent = formatMs(k.avg_popup_ms);
        document.getElementById('kpi-page').textContent = k.top_page;
      });

      fetchJson('leads/abandoned', {
        from: dates.from, to: dates.to, channel: channel, status: status,
        page: page || 1, per_page: 25
      }).then(function (data) {
        var tbody = abandonedTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="8">No abandoned bookings found.</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadAbandoned);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(r.started_at) + '</td>' +
            '<td><code>' + esc(r.session_key ? r.session_key.substr(0, 8) : '') + '</code></td>' +
            '<td>' + badge(r.channel_sub) + '</td>' +
            '<td>' + esc(r.landing_path) + '</td>' +
            '<td>' + esc(String(r.pageviews)) + '</td>' +
            '<td>' + formatMs(r.popup_ms) + '</td>' +
            '<td>' + esc(r.last_seen) + '</td>' +
            '<td>' + statusBadge(r.lead_status) + '</td>';
          tbody.appendChild(tr);
        });
        renderPagination(data, loadAbandoned);
      });
    }

    setupDateControls(loadAbandoned);
    var chFilter = document.getElementById('btbi-channel-filter');
    var stFilter = document.getElementById('btbi-status-filter');
    if (chFilter) chFilter.addEventListener('change', function () { loadAbandoned(1); });
    if (stFilter) stFilter.addEventListener('change', function () { loadAbandoned(1); });
    loadAbandoned(1);
  }

  // ==========================================
  // RECOVERED BOOKINGS SCREEN
  // ==========================================
  var isRecovered = abandonedTable && document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('Recovered') !== -1;

  if (isRecovered) {
    var recTable = document.getElementById('btbi-leads-table');

    function loadRecovered(page) {
      var dates = getDates();

      fetchJson('leads/recovered-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-count').textContent = k.count;
        document.getElementById('kpi-revenue').textContent = formatEur(k.revenue_cents);
        document.getElementById('kpi-days').textContent = k.avg_days + ' days';
        document.getElementById('kpi-rate').textContent = k.recovery_rate + '%';
      });

      fetchJson('leads/recovered', { from: dates.from, to: dates.to, page: page || 1, per_page: 25 }).then(function (data) {
        var tbody = recTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="8">No recovered bookings found.</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadRecovered);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(r.started_at) + '</td>' +
            '<td>' + esc(r.recovery_date) + '</td>' +
            '<td>' + esc(String(r.days_to_recover || 0)) + '</td>' +
            '<td>' + badge(r.original_channel || '') + '</td>' +
            '<td>' + badge(r.return_channel || '') + '</td>' +
            '<td>' + esc(r.service || '—') + '</td>' +
            '<td>' + (r.value_cents ? formatEur(r.value_cents) : '—') + '</td>' +
            '<td>' + esc(r.original_landing || '') + '</td>';
          tbody.appendChild(tr);
        });
        renderPagination(data, loadRecovered);
      });
    }

    setupDateControls(loadRecovered);
    loadRecovered(1);
  }

  // ==========================================
  // LOST LEADS SCREEN
  // ==========================================
  var isLost = abandonedTable && document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('Lost') !== -1;

  if (isLost) {
    var lostTable = document.getElementById('btbi-leads-table');

    function loadLost(page) {
      var dates = getDates();
      var channel = document.getElementById('btbi-channel-filter') ? document.getElementById('btbi-channel-filter').value : '';

      fetchJson('leads/lost-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-count').textContent = k.count;
        document.getElementById('kpi-revenue').textContent = formatEur(k.estimated_lost);
        document.getElementById('kpi-channel').textContent = k.top_losing_channel;
        document.getElementById('kpi-page').textContent = k.top_losing_page;
      });

      fetchJson('leads/lost', {
        from: dates.from, to: dates.to, channel: channel,
        page: page || 1, per_page: 25
      }).then(function (data) {
        var tbody = lostTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6">No lost leads found.</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadLost);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(r.started_at) + '</td>' +
            '<td>' + badge(r.channel_sub) + '</td>' +
            '<td>' + esc(r.landing_path) + '</td>' +
            '<td>' + esc(String(r.pageviews)) + '</td>' +
            '<td>' + formatMs(r.popup_ms) + '</td>' +
            '<td>' + esc(String(r.engagement || 0)) + '</td>';
          tbody.appendChild(tr);
        });
        renderPagination(data, loadLost);
      });
    }

    setupDateControls(loadLost);
    var lostChFilter = document.getElementById('btbi-channel-filter');
    if (lostChFilter) lostChFilter.addEventListener('change', function () { loadLost(1); });
    loadLost(1);
  }

  // ==========================================
  // GOOGLE SEARCH LEADS SCREEN
  // ==========================================
  var isSearch = document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('Google Search') !== -1 &&
    document.getElementById('btbi-leads-table');

  if (isSearch) {
    var searchTable = document.getElementById('btbi-leads-table');
    var searchPages = document.getElementById('btbi-search-pages');
    var searchQueries = document.getElementById('btbi-search-queries');
    var trendCanvas = document.getElementById('chart-search-trend');
    var trendChart = null;

    function num(n) {
      return (n || 0).toLocaleString();
    }

    function renderTrend(t) {
      if (!trendCanvas || !window.Chart) return;
      if (trendChart) trendChart.destroy();
      trendChart = new Chart(trendCanvas, {
        type: 'line',
        data: {
          labels: t.labels,
          datasets: [
            { label: 'Google clicks', data: t.gsc_clicks, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.3, yAxisID: 'y' },
            { label: 'Visits from search', data: t.visits, borderColor: '#16a34a', tension: 0.3, yAxisID: 'y' },
            { label: 'Appointment clicks', data: t.appt_clicks, borderColor: '#ea580c', borderDash: [4, 4], tension: 0.3, yAxisID: 'y' },
            { label: 'Bookings', data: t.bookings, type: 'bar', backgroundColor: 'rgba(147,51,234,0.5)', yAxisID: 'y' },
            { label: 'Impressions', data: t.gsc_impressions, borderColor: '#94a3b8', borderWidth: 1, pointRadius: 0, tension: 0.3, yAxisID: 'y2', hidden: true }
          ]
        },
        options: {
          responsive: true,
          interaction: { mode: 'index', intersect: false },
          plugins: { legend: { position: 'bottom' } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
            y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Impressions' } }
          }
        }
      });
    }

    function loadSearch(page) {
      var dates = getDates();

      fetchJson('leads/search-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-visits').textContent = k.visits;
        document.getElementById('kpi-bookings').textContent = k.bookings;
        document.getElementById('kpi-revenue').textContent = formatEur(k.revenue_cents);
        document.getElementById('kpi-rate').textContent = k.conversion_rate + '%';
        var sub = document.getElementById('kpi-gsc');
        if (sub) {
          sub.textContent = k.gsc_connected
            ? num(k.gsc_clicks) + ' Google clicks · ' + num(k.gsc_impressions) + ' impressions · CTR ' + k.gsc_ctr + '%' +
              (k.gsc_position !== null ? ' · pos ' + k.gsc_position : '')
            : '';
        }
      });

      if (trendCanvas) {
        fetchJson('leads/search-trend', { from: dates.from, to: dates.to }).then(renderTrend);
      }

      if (searchQueries) {
        fetchJson('leads/search-queries', { from: dates.from, to: dates.to }).then(function (rows) {
          var tbody = searchQueries.querySelector('tbody');
          tbody.innerHTML = '';
          if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5">No Search Console data for these dates.</td></tr>';
            return;
          }
          rows.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML =
              '<td>' + esc(r.query) + '</td>' +
              '<td>' + num(r.clicks) + '</td>' +
              '<td>' + num(r.impressions) + '</td>' +
              '<td>' + esc(String(r.ctr)) + '%</td>' +
              '<td>' + (r.position !== null ? esc(String(r.position)) : '—') + '</td>';
            tbody.appendChild(tr);
          });
        });
      }

      if (searchPages) {
        fetchJson('leads/search-pages', { from: dates.from, to: dates.to }).then(function (rows) {
          var tbody = searchPages.querySelector('tbody');
          tbody.innerHTML = '';
          if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8">No landing page data yet.</td></tr>';
            return;
          }
          rows.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML =
              '<td>' + esc(r.page) + '</td>' +
              '<td>' + num(r.gsc_impressions) + '</td>' +
              '<td>' + num(r.gsc_clicks) + '</td>' +
              '<td>' + num(r.visits) + '</td>' +
              '<td>' + num(r.appt_clicks) + '</td>' +
              '<td>' + num(r.bookings) + '</td>' +
              '<td>' + formatEur(r.revenue_cents || 0) + '</td>' +
              '<td>' + esc(String(r.conversion || 0)) + '%</td>';
            tbody.appendChild(tr);
          });
        });
      }

      fetchJson('leads/search', { from: dates.from, to: dates.to, page: page || 1, per_page: 25 }).then(function (data) {
        var tbody = searchTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="9">No organic search sessions found.</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadSearch);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(r.started_at) + '</td>' +
            '<td>' + esc(r.source_name) + '</td>' +
            '<td>' + esc(r.landing_path) + '</td>' +
            '<td>' + esc(String(r.pageviews)) + '</td>' +
            '<td>' + esc(String(r.appt_clicks)) + '</td>' +
            '<td>' + esc(String(r.popup_opens)) + '</td>' +
            '<td>' + esc(String(r.widget_interactions)) + '</td>' +
            '<td>' + (r.booking_intent == 1 ? '✓' : '') + '</td>' +
            '<td>' + statusBadge(r.lead_status) + '</td>';
          tbody.appendChild(tr);
        });
        renderPagination(data, loadSearch);
      });
    }

    setupDateControls(loadSearch);
    loadSearch(1);
  }

  // ==========================================
  // DIRECT LEADS SCREEN
  // ==========================================
  var isDirect = document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('Direct Leads') !== -1 &&
    document.getElementById('btbi-leads-table');

  if (isDirect) {
    var directTable = document.getElementById('btbi-leads-table');
    var breakdownTable = document.getElementById('btbi-breakdown-table');

    function loadDirect(page) {
      var dates = getDates();
      var channel = document.getElementById('btbi-channel-filter') ? document.getElementById('btbi-channel-filter').value : '';

      fetchJson('leads/direct-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-visits').textContent = k.visits;
        document.getElementById('kpi-bookings').textContent = k.bookings;
        document.getElementById('kpi-revenue').textContent = formatEur(k.revenue_cents);
        document.getElementById('kpi-rate').textContent = k.conversion_rate + '%';
      });

      if (breakdownTable) {
        fetchJson('leads/direct-breakdown', { from: dates.from, to: dates.to }).then(function (rows) {
          var tbody = breakdownTable.querySelector('tbody');
          tbody.innerHTML = '';
          if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4">No data yet.</td></tr>';
            return;
          }
          rows.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML =
              '<td>' + badge(r.channel_sub) + '</td>' +
              '<td>' + esc(String(r.visits)) + '</td>' +
              '<td>' + esc(String(r.appt_clicks)) + '</td>' +
              '<td>' + esc(String(r.intents)) + '</td>';
            tbody.appendChild(tr);
          });
        });
      }

      fetchJson('leads/direct', {
        from: dates.from, to: dates.to, channel: channel,
        page: page || 1, per_page: 25
      }).then(function (data) {
        var tbody = directTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="9">No direct sessions found.</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadDirect);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(r.started_at) + '</td>' +
            '<td>' + badge(r.channel_sub) + '</td>' +
            '<td>' + esc(r.landing_path) + '</td>' +
            '<td>' + esc(String(r.pageviews)) + '</td>' +
            '<td>' + esc(String(r.appt_clicks)) + '</td>' +
            '<td>' + esc(String(r.popup_opens)) + '</td>' +
            '<td>' + esc(String(r.widget_interactions)) + '</td>' +
            '<td>' + (r.booking_intent == 1 ? '✓' : '') + '</td>' +
            '<td>' + statusBadge(r.lead_status) + '</td>';
          tbody.appendChild(tr);
        });
        renderPagination(data, loadDirect);
      });
    }

    setupDateControls(loadDirect);
    var directChFilter = document.getElementById('btbi-channel-filter');
    if (directChFilter) directChFilter.addEventListener('change', function () { loadDirect(1); });
    loadDirect(1);
  }

  // ==========================================
  // ALL BOOKINGS SCREEN
  // ==========================================
  var isBookings = document.querySelector('h1') &&
    document.querySelector('h1').textContent.indexOf('All Bookings') !== -1 &&
    document.getElementById('btbi-leads-table');

  if (isBookings) {
    var bookingsTable = document.getElementById('btbi-leads-table');
    var currentBookingsPage = 1;
    var METHOD_LABELS = {
      auto_time: 'matched visit',
      offline: 'phone / in person',
      unmatched: 'no visit found',
      manual: 'set by hand'
    };

    function channelCell(r, channels) {
      var sub = r.channel_sub || r.channel_group || '';
      var html = badge(sub);
      if (channels && channels.length) {
        html += '<br><select class="btbi-channel-edit" data-id="' + esc(String(r.id)) + '" aria-label="Change channel">';
        channels.forEach(function (c) {
          html += '<option value="' + esc(c) + '"' + (c === sub ? ' selected' : '') + '>' + esc(CHANNEL_LABELS[c] || c) + '</option>';
        });
        html += '</select>';
      }
      if (r.attribution_method) {
        html += '<br><span class="btbi-muted">' + esc(METHOD_LABELS[r.attribution_method] || r.attribution_method) + '</span>';
      }
      return html;
    }

    bookingsTable.addEventListener('change', function (e) {
      if (!e.target.classList.contains('btbi-channel-edit')) return;
      var sel = e.target;
      sel.disabled = true;
      fetch(API + 'bookings/' + encodeURIComponent(sel.getAttribute('data-id')) + '/attribute', {
        method: 'POST',
        headers: { 'X-WP-Nonce': NONCE, 'Content-Type': 'application/json' },
        body: JSON.stringify({ channel_sub: sel.value })
      }).then(function (r) {
        if (!r.ok) throw new Error('save failed');
        loadBookings(currentBookingsPage);
      }).catch(function () {
        sel.disabled = false;
        alert('Could not save the channel. Please try again.');
      });
    });

    var exportBtn = document.getElementById('btbi-export-bookings');
    if (exportBtn) {
      exportBtn.addEventListener('click', function () {
        var dates = getDates();
        var url = new URL(API + 'export/bookings', location.origin);
        url.searchParams.set('from', dates.from);
        url.searchParams.set('to', dates.to);
        url.searchParams.set('_wpnonce', NONCE);
        window.location.href = url.toString();
      });
    }

    function loadBookings(page) {
      currentBookingsPage = page || 1;
      var dates = getDates();
      var channel = document.getElementById('btbi-channel-filter') ? document.getElementById('btbi-channel-filter').value : '';
      var search = document.getElementById('btbi-search') ? document.getElementById('btbi-search').value : '';
      var perPage = document.getElementById('btbi-per-page') ? document.getElementById('btbi-per-page').value : 25;

      fetchJson('leads/bookings-kpis', { from: dates.from, to: dates.to }).then(function (k) {
        document.getElementById('kpi-total').textContent = k.total;
        document.getElementById('kpi-revenue').textContent = formatEur(k.revenue_cents);
        document.getElementById('kpi-avg').textContent = formatEur(k.avg_value);
        document.getElementById('kpi-service').textContent = k.top_service;
      });

      fetchJson('leads/bookings', {
        from: dates.from, to: dates.to, channel: channel, search: search,
        page: page || 1, per_page: perPage
      }).then(function (data) {
        var tbody = bookingsTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="8">No bookings found for these dates. ' +
            (btbiAdmin.canManage ? 'Import bookings from Doctena in Settings.' : '') + '</td></tr>';
          renderPagination({ page: 1, pages: 1, total: 0 }, loadBookings);
          return;
        }
        data.rows.forEach(function (r) {
          var tr = document.createElement('tr');
          var html = '<td>' + esc(r.booked_at) +
            (r.appointment_at && r.appointment_at !== r.booked_at ? '<br><span class="btbi-muted">appt ' + esc(r.appointment_at) + '</span>' : '') + '</td>';
          html += '<td><strong>' + esc(r.customer_name || '—') + '</strong>' +
            (r.customer_email ? '<br><span class="btbi-muted">' + esc(r.customer_email) + '</span>' : '') +
            (r.customer_phone ? '<br><span class="btbi-muted">' + esc(r.customer_phone) + '</span>' : '') + '</td>';
          html += '<td>' + esc(r.service || '—') + (r.service_category ? '<br><span class="btbi-muted">' + esc(r.service_category) + '</span>' : '') + '</td>' +
            '<td>' + esc(r.practitioner || '—') + '</td>' +
            '<td>' + formatEur(r.value_cents || 0) + '</td>' +
            '<td>' + channelCell(r, data.channels) + '</td>' +
            '<td>' + esc(r.heard_about_us || '—') + '</td>' +
            '<td>' + esc(r.landing_path || '—') + '</td>';
          tr.innerHTML = html;
          tbody.appendChild(tr);
        });
        renderPagination(data, loadBookings);
      });
    }

    setupDateControls(loadBookings);
    var bkChFilter = document.getElementById('btbi-channel-filter');
    var bkPerPage = document.getElementById('btbi-per-page');
    var bkSearch = document.getElementById('btbi-search');
    if (bkChFilter) bkChFilter.addEventListener('change', function () { loadBookings(1); });
    if (bkPerPage) bkPerPage.addEventListener('change', function () { loadBookings(1); });
    if (bkSearch) {
      var searchTimer;
      bkSearch.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadBookings(1); }, 400);
      });
    }
    loadBookings(1);
  }

  // ==========================================
  // LOGS SCREEN (existing)
  // ==========================================
  var logsTable = document.getElementById('btbi-logs-table');
  if (logsTable) {
    var currentType = '';
    var currentPage = 1;

    function loadLogs() {
      var severity = document.getElementById('btbi-log-severity').value;
      var from = document.getElementById('btbi-log-from').value;
      var to = document.getElementById('btbi-log-to').value;

      fetchJson('logs', {
        type: currentType,
        severity: severity,
        from: from,
        to: to,
        page: currentPage,
        per_page: 50
      }).then(function (data) {
        var tbody = logsTable.querySelector('tbody');
        tbody.innerHTML = '';

        if (!data.rows || data.rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="4">No logs found.</td></tr>';
          return;
        }

        data.rows.forEach(function (row) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(row.created_at) + '</td>' +
            '<td>' + esc(row.type) + '</td>' +
            '<td><span class="btbi-severity--' + esc(row.severity) + '">' + esc(row.severity) + '</span></td>' +
            '<td>' + esc(row.message) + '</td>';
          tbody.appendChild(tr);
        });

        var pag = document.getElementById('btbi-log-pagination');
        if (pag) {
          pag.innerHTML = 'Page ' + data.page + ' of ' + data.pages;
          if (data.page > 1) {
            var prev = document.createElement('button');
            prev.className = 'button';
            prev.textContent = 'Previous';
            prev.onclick = function () { currentPage--; loadLogs(); };
            pag.prepend(prev);
          }
          if (data.page < data.pages) {
            var next = document.createElement('button');
            next.className = 'button';
            next.textContent = 'Next';
            next.onclick = function () { currentPage++; loadLogs(); };
            pag.append(next);
          }
        }
      });
    }

    var tabs = document.querySelectorAll('#btbi-log-tabs .btbi-tab');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); });
        tab.classList.add('active');
        tab.setAttribute('aria-selected', 'true');
        currentType = tab.getAttribute('data-type');
        currentPage = 1;
        loadLogs();
      });
    });

    var filterBtn = document.getElementById('btbi-log-filter');
    if (filterBtn) {
      filterBtn.addEventListener('click', function () {
        currentPage = 1;
        loadLogs();
      });
    }

    var eventsTable = document.getElementById('btbi-events-table');
    if (eventsTable) {
      fetchJson('stats/recent-events', { limit: 100 }).then(function (rows) {
        var tbody = eventsTable.querySelector('tbody');
        tbody.innerHTML = '';
        if (!rows || rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6">No events recorded yet.</td></tr>';
          return;
        }
        rows.forEach(function (row) {
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td>' + esc(row.created_at) + '</td>' +
            '<td><code>' + esc(row.sid_short) + '</code></td>' +
            '<td>' + esc(row.type) + '</td>' +
            '<td>' + esc(row.path) + '</td>' +
            '<td>' + esc(row.label) + '</td>' +
            '<td>' + esc(String(row.value)) + '</td>';
          tbody.appendChild(tr);
        });
      });
    }

    loadLogs();
  }
})();
