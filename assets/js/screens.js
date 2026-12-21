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

  // --- Logs screen ---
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

        // Pagination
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

    // Tab clicks
    var tabs = document.querySelectorAll('#btbi-log-tabs .btbi-tab');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) { t.classList.remove('active'); });
        tab.classList.add('active');
        currentType = tab.getAttribute('data-type');
        currentPage = 1;
        loadLogs();
      });
    });

    // Filter button
    var filterBtn = document.getElementById('btbi-log-filter');
    if (filterBtn) {
      filterBtn.addEventListener('click', function () {
        currentPage = 1;
        loadLogs();
      });
    }

    // Load recent events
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

    // Initial load
    loadLogs();
  }

  function esc(str) {
    var div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }
})();
