(function () {
  'use strict';

  if (!window.btbiAdmin || !window.Chart) return;

  var API = btbiAdmin.restUrl;
  var NONCE = btbiAdmin.nonce;
  var I18N = window.wp && window.wp.i18n;
  var __ = I18N ? I18N.__ : function (s) { return s; };
  var sprintf = I18N ? I18N.sprintf : function (f) {
    var a = [].slice.call(arguments, 1), i = 0;
    return f.replace(/%%/g, '\u0000').replace(/%(\d+)\$[sd]|%[sd]/g, function (m, pos) { return pos ? a[pos - 1] : a[i++]; }).replace(/\u0000/g, '%');
  };

  // Channel group colours
  var COLORS = {
    seo_maps: '#2563eb',
    direct: '#475569',
    staff_phone: '#ea580c',
    other: '#9333ea'
  };
  var GROUP_LABELS = {
    seo_maps: __('SEO & Maps', 'btbi'),
    direct: __('Direct', 'btbi'),
    staff_phone: __('Staff / Phone', 'btbi'),
    other: __('Other', 'btbi')
  };
  var FUNNEL_LABELS = {
    'Visits': __('Visits', 'btbi'),
    'Clicked appointment': __('Clicked appointment', 'btbi'),
    'Popup opened': __('Popup opened', 'btbi'),
    'Started booking': __('Started booking', 'btbi'),
    'Confirmed booking': __('Confirmed booking', 'btbi')
  };
  var GROUPS = ['seo_maps', 'direct', 'staff_phone', 'other'];

  // Chart instances (destroy before re-create)
  var charts = {};

  // --- Date controls ---
  var presetEl = document.getElementById('btbi-preset');
  var fromEl   = document.getElementById('btbi-from');
  var toEl     = document.getElementById('btbi-to');
  var groupEl  = document.getElementById('btbi-group');
  var compareEl = document.getElementById('btbi-compare');
  var applyBtn = document.getElementById('btbi-apply');
  var csvBtn   = document.getElementById('btbi-export-csv');

  function today() { return new Date().toISOString().slice(0, 10); }

  function daysAgo(n) {
    var d = new Date();
    d.setDate(d.getDate() - n);
    return d.toISOString().slice(0, 10);
  }

  function firstOfMonth() {
    var d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), 1).toISOString().slice(0, 10);
  }

  function lastMonth() {
    var d = new Date();
    var first = new Date(d.getFullYear(), d.getMonth() - 1, 1);
    var last = new Date(d.getFullYear(), d.getMonth(), 0);
    return [first.toISOString().slice(0, 10), last.toISOString().slice(0, 10)];
  }

  function firstOfYear() {
    return new Date().getFullYear() + '-01-01';
  }

  function applyPreset() {
    var v = presetEl.value;
    if (v === 'custom') return;
    if (v === 'this_month') { fromEl.value = firstOfMonth(); toEl.value = today(); }
    else if (v === 'last_month') { var lm = lastMonth(); fromEl.value = lm[0]; toEl.value = lm[1]; }
    else if (v === 'this_year') { fromEl.value = firstOfYear(); toEl.value = today(); }
    else { fromEl.value = daysAgo(parseInt(v)); toEl.value = today(); }
  }

  presetEl.addEventListener('change', function () {
    applyPreset();
    loadAll();
  });
  applyBtn.addEventListener('click', loadAll);

  csvBtn.addEventListener('click', function () {
    var url = API + 'export/csv?from=' + fromEl.value + '&to=' + toEl.value + '&_wpnonce=' + NONCE;
    window.location.href = url;
  });

  // Initial dates
  applyPreset();

  // --- Fetch helper ---
  function fetchJson(endpoint, params) {
    var url = new URL(API + endpoint, location.origin);
    url.searchParams.set('from', fromEl.value);
    url.searchParams.set('to', toEl.value);
    if (params) {
      Object.keys(params).forEach(function (k) {
        url.searchParams.set(k, params[k]);
      });
    }
    return fetch(url.toString(), {
      headers: { 'X-WP-Nonce': NONCE }
    }).then(function (r) { return r.json(); });
  }

  function eur(cents) {
    return '\u20AC' + (cents / 100).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 });
  }

  function pct(a, b) { return b > 0 ? Math.round((a - b) / b * 100) : 0; }

  // --- Load all data ---
  function loadAll() {
    var group = groupEl.value;
    var compare = compareEl.checked ? '1' : '0';

    fetchJson('stats/overview', { compare: compare }).then(renderKPIs);
    fetchJson('stats/trend', { group: group }).then(renderTrends);
    fetchJson('stats/funnel').then(renderFunnel);
    fetchJson('stats/conversion', { group: group }).then(renderConversion);
    fetchJson('stats/channels').then(renderChannels);
    fetchJson('stats/heard').then(renderHeard);
    fetchJson('stats/heatmap').then(renderHeatmap);
    fetchJson('stats/landing-pages').then(renderLanding);
  }

  // --- KPI tiles ---
  function renderKPIs(data) {
    var cur = data.current;
    var prev = data.previous;

    var map = {
      seo_maps: 'seo',
      direct: 'direct',
      staff_phone: 'staff',
      other: 'other'
    };

    GROUPS.forEach(function (g) {
      var k = map[g];
      var d = cur[g] || { revenue: 0, bookings: 0, visits: 0 };
      document.getElementById('kpi-' + k + '-rev').textContent = eur(d.revenue);
      /* translators: %d: number of bookings */
      document.getElementById('kpi-' + k + '-cnt').textContent = sprintf(__('%d bookings', 'btbi'), d.bookings);

      var changeEl = document.getElementById('kpi-' + k + '-change');
      if (prev && prev[g]) {
        var ch = pct(d.bookings, prev[g].bookings);
        changeEl.textContent = (ch >= 0 ? '+' : '') + ch + '%';
        changeEl.className = 'btbi-kpi__change ' + (ch >= 0 ? 'btbi-up' : 'btbi-down');
      } else {
        changeEl.textContent = '';
      }
    });

    // Summary row
    var t = cur.totals || {};
    /* translators: %d: count */
    setText('summary-visits', sprintf(__('%d visits', 'btbi'), t.visits || 0));
    /* translators: %d: count */
    setText('summary-clicks', sprintf(__('%d appointment clicks', 'btbi'), t.appt_clicks || 0));
    /* translators: %d: count */
    setText('summary-popups', sprintf(__('%d booking window opens', 'btbi'), t.popup_opens || 0));
    /* translators: %d: count */
    setText('summary-interactions', sprintf(__('%d started booking', 'btbi'), t.widget_interactions || 0));
    /* translators: %d: count */
    setText('summary-bookings', sprintf(__('%d confirmed bookings', 'btbi'), t.bookings || 0));
  }

  function setText(id, text) {
    var el = document.getElementById(id);
    if (el) el.textContent = text;
  }

  // --- Revenue trend (stacked bar) ---
  function renderTrends(data) {
    // Build period → group → value maps
    var periods = new Set();
    var visitMap = {};
    var bookMap = {};
    var revMap = {};

    (data.sessions || []).forEach(function (r) {
      periods.add(r.period);
      if (!visitMap[r.period]) visitMap[r.period] = {};
      visitMap[r.period][r.channel_group] = parseInt(r.visits);
    });

    (data.bookings || []).forEach(function (r) {
      periods.add(r.period);
      if (!bookMap[r.period]) bookMap[r.period] = {};
      if (!revMap[r.period]) revMap[r.period] = {};
      bookMap[r.period][r.channel_group] = parseInt(r.bookings);
      revMap[r.period][r.channel_group] = parseInt(r.revenue) / 100;
    });

    var labels = Array.from(periods).sort();

    // Revenue chart
    destroyChart('chart-revenue');
    charts['chart-revenue'] = new Chart(document.getElementById('chart-revenue'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: GROUPS.map(function (g) {
          return {
            label: GROUP_LABELS[g],
            data: labels.map(function (p) { return (revMap[p] && revMap[p][g]) || 0; }),
            backgroundColor: COLORS[g],
            stack: 'rev'
          };
        })
      },
      options: barOpts(__('Revenue (€)', 'btbi'))
    });

    // Bookings chart
    destroyChart('chart-bookings');
    var totalData = labels.map(function (p) {
      var sum = 0;
      GROUPS.forEach(function (g) { sum += (bookMap[p] && bookMap[p][g]) || 0; });
      return sum;
    });

    var datasets = [{
      label: __('Total', 'btbi'),
      data: totalData,
      borderColor: '#111',
      backgroundColor: 'transparent',
      borderWidth: 2,
      tension: 0.3
    }];

    GROUPS.forEach(function (g) {
      datasets.push({
        label: GROUP_LABELS[g],
        data: labels.map(function (p) { return (bookMap[p] && bookMap[p][g]) || 0; }),
        borderColor: COLORS[g],
        backgroundColor: 'transparent',
        borderWidth: 1.5,
        borderDash: [4, 4],
        tension: 0.3
      });
    });

    charts['chart-bookings'] = new Chart(document.getElementById('chart-bookings'), {
      type: 'line',
      data: { labels: labels, datasets: datasets },
      options: lineOpts(__('Bookings', 'btbi'))
    });
  }

  // --- Funnel (horizontal bar) ---
  function renderFunnel(steps) {
    destroyChart('chart-funnel');
    var labels = steps.map(function (s) { return FUNNEL_LABELS[s.label] || s.label; });
    var values = steps.map(function (s) { return s.value; });
    var colors = ['#2563eb', '#3b82f6', '#60a5fa', '#93c5fd', '#16a34a'];

    charts['chart-funnel'] = new Chart(document.getElementById('chart-funnel'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          data: values,
          backgroundColor: colors,
          borderRadius: 4
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              afterLabel: function (ctx) {
                var s = steps[ctx.dataIndex];
                if (s.dropoff !== undefined && s.dropoff > 0) {
                  /* translators: 1: share continuing from previous step, 2: share dropping off */
                  return sprintf(__('%1$s%% continue, %2$s%% drop off', 'btbi'), s.rate, s.dropoff);
                }
                return '';
              }
            }
          }
        },
        scales: { x: { beginAtZero: true } }
      }
    });
  }

  // --- Conversion rate (line) ---
  function renderConversion(data) {
    destroyChart('chart-conversion');
    var labels = data.map(function (d) { return d.period; });
    var rates = data.map(function (d) { return d.rate; });

    charts['chart-conversion'] = new Chart(document.getElementById('chart-conversion'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
          label: __('Conversion %', 'btbi'),
          data: rates,
          borderColor: '#16a34a',
          backgroundColor: 'rgba(22, 163, 74, 0.1)',
          fill: true,
          tension: 0.3
        }]
      },
      options: lineOpts(__('Conversion %', 'btbi'))
    });
  }

  // --- Channels detail (horizontal bar) ---
  function renderChannels(data) {
    destroyChart('chart-channels');
    var labels = data.map(function (d) { return d.label; });
    var bookings = data.map(function (d) { return d.bookings; });
    var channelColors = data.map(function (d) {
      if (d.channel_sub.indexOf('seo') !== -1 || d.channel_sub === 'maps') return COLORS.seo_maps;
      if (d.channel_sub.indexOf('direct') !== -1) return COLORS.direct;
      if (d.channel_sub === 'staff_phone') return COLORS.staff_phone;
      if (d.channel_sub.indexOf('social') !== -1) return '#9333ea';
      return '#6b7280';
    });

    charts['chart-channels'] = new Chart(document.getElementById('chart-channels'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          data: bookings,
          backgroundColor: channelColors,
          borderRadius: 4
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              afterLabel: function (ctx) {
                var d = data[ctx.dataIndex];
                return eur(d.revenue);
              }
            }
          }
        },
        scales: { x: { beginAtZero: true } }
      }
    });
  }

  // --- Heard about us (horizontal bar) ---
  function renderHeard(rows) {
    destroyChart('chart-heard');
    if (!rows || rows.length === 0) {
      var ctx = document.getElementById('chart-heard').getContext('2d');
      ctx.font = '14px system-ui';
      ctx.fillStyle = '#999';
      ctx.fillText(__('No "heard about us" data yet (requires Doctena import).', 'btbi'), 20, 40);
      return;
    }
    var labels = rows.map(function (r) { return r.label; });
    var counts = rows.map(function (r) { return parseInt(r.cnt); });

    charts['chart-heard'] = new Chart(document.getElementById('chart-heard'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          data: counts,
          backgroundColor: '#94a3b8',
          borderRadius: 4
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              afterLabel: function (ctx) {
                return eur(parseInt(rows[ctx.dataIndex].revenue));
              }
            }
          }
        },
        scales: { x: { beginAtZero: true } }
      }
    });
  }

  // --- Heatmap (HTML grid) ---
  function renderHeatmap(data) {
    var container = document.getElementById('heatmap-container');
    if (!container) return;

    var days = ['', __('Sun', 'btbi'), __('Mon', 'btbi'), __('Tue', 'btbi'), __('Wed', 'btbi'), __('Thu', 'btbi'), __('Fri', 'btbi'), __('Sat', 'btbi')];
    var maxVal = 0;
    var grid = {};

    (data || []).forEach(function (r) {
      var key = r.dow + '-' + r.hour;
      grid[key] = parseInt(r.cnt);
      if (grid[key] > maxVal) maxVal = grid[key];
    });

    var html = '<table class="btbi-heatmap-table"><thead><tr><th></th>';
    for (var h = 0; h < 24; h++) {
      html += '<th>' + h + '</th>';
    }
    html += '</tr></thead><tbody>';

    for (var d = 2; d <= 8; d++) { // Mon=2 ... Sun=8 (MySQL DAYOFWEEK: 1=Sun)
      var dayIdx = d <= 7 ? d : 1;
      html += '<tr><td class="btbi-heatmap-day">' + days[dayIdx] + '</td>';
      for (var hr = 0; hr < 24; hr++) {
        var val = grid[dayIdx + '-' + hr] || 0;
        var intensity = maxVal > 0 ? Math.round(val / maxVal * 100) : 0;
        var bg = intensity > 0
          ? 'rgba(37, 99, 235, ' + (0.1 + intensity / 100 * 0.8) + ')'
          : '#f1f5f9';
        html += '<td class="btbi-heatmap-cell" style="background:' + bg + '" title="' + esc(days[dayIdx] + ' ' + hr + ':00 — ' + sprintf(__('%d clicks', 'btbi'), val)) + '">' + (val > 0 ? val : '') + '</td>';
      }
      html += '</tr>';
    }
    html += '</tbody></table>';
    container.innerHTML = html;
  }

  // --- Landing pages table ---
  function renderLanding(data) {
    var tbody = document.querySelector('#table-landing tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!data || data.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8">' + esc(__('No data yet.', 'btbi')) + '</td></tr>';
      return;
    }

    data.forEach(function (r) {
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' + esc(r.page) + '</td>' +
        '<td>' + (r.gsc_clicks || 0) + '</td>' +
        '<td>' + r.visits + '</td>' +
        '<td>' + r.organic_visits + '</td>' +
        '<td>' + r.appt_clicks + '</td>' +
        '<td>' + r.bookings + '</td>' +
        '<td>' + eur(r.revenue) + '</td>' +
        '<td>' + r.conversion + '%</td>';
      tbody.appendChild(tr);
    });
  }

  // --- Helpers ---
  function destroyChart(id) {
    if (charts[id]) {
      charts[id].destroy();
      delete charts[id];
    }
  }

  function barOpts(yLabel) {
    return {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'bottom' } },
      scales: {
        x: { stacked: true },
        y: { stacked: true, beginAtZero: true, title: { display: true, text: yLabel } }
      }
    };
  }

  function lineOpts(yLabel) {
    return {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'bottom' } },
      scales: {
        y: { beginAtZero: true, title: { display: true, text: yLabel } }
      }
    };
  }

  function esc(str) {
    var div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  // --- Initial load ---
  loadAll();
})();
