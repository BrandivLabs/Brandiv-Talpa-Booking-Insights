// Shared by every Booking Insights screen: date range, requests, formatting, charts and tables.
(function () {
  'use strict';

  if (!window.btbiAdmin) return;

  var I18N = window.wp && window.wp.i18n;
  var __ = I18N ? I18N.__ : function (s) { return s; };
  var sprintf = I18N ? I18N.sprintf : function (f) {
    var a = [].slice.call(arguments, 1), i = 0;
    return f.replace(/%%/g, '\u0000').replace(/%(\d+)\$[sd]|%[sd]/g, function (m, pos) { return pos ? a[pos - 1] : a[i++]; }).replace(/\u0000/g, '%');
  };

  var LOCALE = document.documentElement.lang || undefined;
  try { new Intl.NumberFormat(LOCALE); } catch (e) { LOCALE = undefined; }

  // Colour belongs to the channel group on every screen. The order is what keeps neighbours
  // distinguishable for colour-blind readers, so keep it when stacking.
  var GROUPS = ['seo_maps', 'direct', 'staff_phone', 'other'];
  var COLORS = { seo_maps: '#257de0', direct: '#00b894', staff_phone: '#f47230', other: '#6a4ce2' };
  var INK = '#14213a', MUTED = '#5b6780', GRID = '#e8ecf2', AXIS = '#c5cdd9';

  var GROUP_LABELS = {
    seo_maps: __('SEO & Maps', 'btbi'),
    direct: __('Direct', 'btbi'),
    staff_phone: __('Staff / Phone', 'btbi'),
    other: __('Other', 'btbi')
  };
  var CHANNEL_LABELS = {
    seo_organic: __('SEO (Organic Search)', 'btbi'),
    maps: __('Maps', 'btbi'),
    direct: __('Direct', 'btbi'),
    direct_wom: __('Direct - word of mouth', 'btbi'),
    direct_returning: __('Direct - returning customer', 'btbi'),
    staff_phone: __('Staff / phone booking', 'btbi'),
    paid_google: __('Google Ads', 'btbi'),
    paid_microsoft: __('Microsoft Ads', 'btbi'),
    social: __('Social', 'btbi'),
    email: __('Email', 'btbi'),
    ai: __('AI', 'btbi'),
    referral: __('Referral', 'btbi')
  };
  var STATUS_LABELS = {
    visitor: __('visitor', 'btbi'),
    intent: __('started booking', 'btbi'),
    abandoned: __('abandoned', 'btbi'),
    recovered: __('recovered', 'btbi'),
    lost: __('lost', 'btbi'),
    converted: __('booked', 'btbi')
  };

  function $(id) { return document.getElementById(id); }

  function esc(v) {
    return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  // --- Numbers and dates ---
  function num(n) { return Number(n || 0).toLocaleString(LOCALE); }

  function eur(cents, decimals) {
    var d = decimals || 0;
    return (Number(cents || 0) / 100).toLocaleString(LOCALE, { style: 'currency', currency: 'EUR', minimumFractionDigits: d, maximumFractionDigits: d });
  }

  function pct(n) { return Number(n || 0).toLocaleString(LOCALE, { maximumFractionDigits: 1 }) + '%'; }

  function dur(ms) {
    if (!Number(ms)) return '—';
    var s = Math.round(ms / 1000);
    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  }

  // Stored times are already in the site's time zone: read and print them as UTC so the browser never shifts them.
  function fmtDate(date, opts) {
    opts.timeZone = 'UTC';
    return date.toLocaleDateString(LOCALE, opts);
  }

  function when(sql) {
    var m = /^(\d{4}-\d\d-\d\d)(?:[ T](\d\d:\d\d))?/.exec(sql || '');
    if (!m) return '—';
    var day = fmtDate(new Date(m[1] + 'T00:00:00Z'), { day: 'numeric', month: 'short', year: 'numeric' });
    return m[2] ? day + ', ' + m[2] : day;
  }

  function periodLabel(p, long) {
    var w = /^(\d{4})-W(\d\d)$/.exec(p);
    /* translators: %s: week number */
    if (w) return sprintf(__('Week %s', 'btbi'), String(+w[2])) + (long ? ' · ' + w[1] : '');
    if (p.length === 7) return fmtDate(new Date(p + '-01T00:00:00Z'), { month: long ? 'long' : 'short', year: 'numeric' });
    return fmtDate(new Date(p + 'T00:00:00Z'), long ? { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' } : { day: 'numeric', month: 'short' });
  }

  // --- Requests ---
  var pending = {};
  var running = 0;
  var reload = function () {};
  var wrap = document.querySelector('.btbi-wrap');

  function busy(delta) {
    running += delta;
    if (wrap) {
      wrap.classList.toggle('is-loading', running > 0);
      wrap.setAttribute('aria-busy', running > 0 ? 'true' : 'false');
    }
  }

  function showError(status) {
    var box = $('btbi-alert');
    if (!box) return;
    var expired = status === 401 || status === 403;
    box.textContent = expired
      ? __('Your session has expired. Reload the page to continue.', 'btbi')
      : __('Some figures could not be loaded, so this page may be incomplete.', 'btbi');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btbi-btn';
    btn.textContent = expired ? __('Reload page', 'btbi') : __('Try again', 'btbi');
    btn.addEventListener('click', function () { if (expired) location.reload(); else reload(); });
    box.appendChild(btn);
    box.hidden = false;
  }

  function buildUrl(endpoint, params) {
    var url = new URL(btbiAdmin.restUrl + endpoint, location.origin);
    Object.keys(params || {}).forEach(function (k) {
      if (params[k] !== '' && params[k] !== null && params[k] !== undefined) url.searchParams.set(k, params[k]);
    });
    return url;
  }

  // Each endpoint keeps only its newest request, so a slow old answer can never overwrite a newer filter.
  function get(endpoint, params, done) {
    if (pending[endpoint]) pending[endpoint].abort();
    var ctrl = new AbortController();
    pending[endpoint] = ctrl;
    busy(1);
    return fetch(buildUrl(endpoint, params).toString(), {
      headers: { 'X-WP-Nonce': btbiAdmin.nonce },
      signal: ctrl.signal
    }).then(function (r) {
      if (!r.ok) { var e = new Error('HTTP ' + r.status); e.status = r.status; throw e; }
      return r.json();
    }).then(function (data) {
      if (pending[endpoint] === ctrl) done(data);
    }).catch(function (e) {
      if (e.name === 'AbortError') return;
      if (window.console) console.error('Booking Insights:', endpoint, e);
      showError(e.status);
    }).then(function () { busy(-1); });
  }

  function download(endpoint, params) {
    params._wpnonce = btbiAdmin.nonce;
    window.location.href = buildUrl(endpoint, params).toString();
  }

  // --- Date range (remembered while moving between screens) ---
  var range = { preset: '30', from: '', to: '' };
  var KEY = 'btbi_range';

  function shift(day, days) {
    var d = new Date(day + 'T00:00:00Z');
    d.setUTCDate(d.getUTCDate() + days);
    return d.toISOString().slice(0, 10);
  }

  function presetRange(p) {
    var t = btbiAdmin.today, y = +t.slice(0, 4), m = +t.slice(5, 7);
    if (p === 'this_month') return [t.slice(0, 8) + '01', t];
    if (p === 'last_month') {
      return [new Date(Date.UTC(y, m - 2, 1)).toISOString().slice(0, 10), new Date(Date.UTC(y, m - 1, 0)).toISOString().slice(0, 10)];
    }
    if (p === 'this_year') return [y + '-01-01', t];
    return [shift(t, 1 - parseInt(p, 10)), t];
  }

  function rangeDays() {
    return Math.round((Date.parse(range.to) - Date.parse(range.from)) / 864e5) + 1;
  }

  function setupRange(onChange) {
    var bar = $('btbi-range');
    reload = function () {
      var box = $('btbi-alert');
      if (box) box.hidden = true;
      onChange();
    };
    if (!bar) { reload(); return; }
    var from = $('btbi-from'), to = $('btbi-to');
    var buttons = [].slice.call(bar.querySelectorAll('[data-preset]'));

    function sync() {
      from.value = range.from;
      to.value = range.to;
      buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.preset === range.preset ? 'true' : 'false'); });
      try { sessionStorage.setItem(KEY, JSON.stringify(range)); } catch (e) { /* storage blocked */ }
    }
    function usePreset(p) {
      var r = presetRange(p);
      range.preset = p; range.from = r[0]; range.to = r[1];
    }
    function useDates() {
      if (!from.value || !to.value) return;
      range.preset = 'custom';
      range.from = from.value <= to.value ? from.value : to.value;
      range.to = from.value <= to.value ? to.value : from.value;
      sync();
      reload();
    }

    var saved = null;
    try { saved = JSON.parse(sessionStorage.getItem(KEY)); } catch (e) { /* ignore */ }
    var DAY = /^\d{4}-\d\d-\d\d$/;
    if (saved && saved.preset === 'custom' && DAY.test(saved.from) && DAY.test(saved.to)) range = saved;
    else usePreset(saved && buttons.some(function (b) { return b.dataset.preset === saved.preset; }) ? saved.preset : '30');

    buttons.forEach(function (b) {
      b.addEventListener('click', function () { usePreset(b.dataset.preset); sync(); reload(); });
    });
    from.addEventListener('change', useDates);
    to.addEventListener('change', useDates);
    sync();
    reload();
  }

  // --- Small pieces of markup ---
  function groupOf(sub) {
    if (sub === 'seo_organic' || sub === 'maps' || sub === 'seo_maps') return 'seo_maps';
    if (String(sub).indexOf('direct') === 0) return 'direct';
    return sub === 'staff_phone' ? 'staff_phone' : 'other';
  }

  function channelText(sub) { return CHANNEL_LABELS[sub] || GROUP_LABELS[sub] || sub || '—'; }

  function badge(sub) {
    if (!sub) return '<span class="btbi-muted">—</span>';
    return '<span class="btbi-badge"><i class="btbi-key" style="background:' + COLORS[groupOf(sub)] + '"></i>' + esc(channelText(sub)) + '</span>';
  }

  function statusBadge(s) {
    return '<span class="btbi-status btbi-status--' + esc(s) + '">' + esc(STATUS_LABELS[s] || s) + '</span>';
  }

  function path(p) {
    return p ? '<span class="btbi-path" title="' + esc(p) + '">' + esc(p) + '</span>' : '<span class="btbi-muted">—</span>';
  }

  function setText(id, text) { var el = $(id); if (el) { el.textContent = text; el.title = text; } }

  function delta(el, now, before) {
    if (!el) return;
    el.className = 'btbi-delta';
    if (before === null || before === undefined) { el.textContent = ''; return; }
    if (!before) { el.textContent = now ? __('new', 'btbi') : __('no change', 'btbi'); if (now) el.classList.add('is-up'); return; }
    var p = Math.round((now - before) / before * 100);
    el.textContent = p === 0 ? __('no change', 'btbi') : (p > 0 ? '▲ ' : '▼ ') + num(Math.abs(p)) + '%';
    if (p) el.classList.add(p > 0 ? 'is-up' : 'is-down');
  }

  // --- Tables ---
  function fillTable(table, rows, rowHtml, empty) {
    var body = table.querySelector('tbody');
    if (!rows || !rows.length) {
      body.innerHTML = '<tr class="btbi-empty-row"><td colspan="' + table.querySelectorAll('thead th').length + '">' + esc(empty) + '</td></tr>';
      return;
    }
    body.innerHTML = rows.map(function (r) { return '<tr>' + rowHtml(r) + '</tr>'; }).join('');
  }

  function pager(el, data, go) {
    if (!el) return;
    el.innerHTML = '';
    if (!data.total) return;
    var text = document.createElement('span');
    /* translators: 1: current page, 2: number of pages, 3: number of rows */
    text.textContent = sprintf(__('Page %1$d of %2$d (%3$d total)', 'btbi'), data.page, data.pages, data.total);
    el.appendChild(text);
    if (data.pages < 2) return;
    [[__('Previous', 'btbi'), data.page - 1, data.page > 1], [__('Next', 'btbi'), data.page + 1, data.page < data.pages]].forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btbi-btn';
      btn.textContent = b[0];
      btn.disabled = !b[2];
      btn.addEventListener('click', function () { go(b[1]); });
      el.appendChild(btn);
    });
  }

  // --- Charts ---
  var charts = {};

  var crosshair = {
    id: 'btbiCrosshair',
    beforeDatasetsDraw: function (chart) {
      var a = chart.tooltip && chart.tooltip.getActiveElements ? chart.tooltip.getActiveElements() : [];
      if (!a.length || chart.config.type !== 'line') return;
      var c = chart.ctx, area = chart.chartArea;
      c.save();
      c.strokeStyle = chart.options.btbiDark ? 'rgba(255,255,255,.35)' : AXIS;
      c.lineWidth = 1;
      c.beginPath();
      c.moveTo(a[0].element.x, area.top);
      c.lineTo(a[0].element.x, area.bottom);
      c.stroke();
      c.restore();
    }
  };

  function tooltip(ctx) {
    var tip = $('btbi-tip');
    if (!tip) {
      tip = document.createElement('div');
      tip.id = 'btbi-tip';
      tip.className = 'btbi-tip';
      document.body.appendChild(tip);
    }
    var t = ctx.tooltip;
    if (!t.opacity) { tip.style.opacity = 0; return; }
    var spec = ctx.chart.btbiSpec;
    var i = t.dataPoints[0].dataIndex;
    tip.textContent = '';
    var head = document.createElement('div');
    head.className = 'btbi-tip__head';
    head.textContent = periodLabel(spec.periods[i], true);
    tip.appendChild(head);
    var total = 0, shown = 0;
    spec.series.forEach(function (s, n) {
      if (!ctx.chart.isDatasetVisible(n)) return;
      var v = s.data[i];
      total += Number(v) || 0;
      shown++;
      var row = document.createElement('div');
      row.className = 'btbi-tip__row';
      var key = document.createElement('i');
      key.style.background = s.color;
      var val = document.createElement('b');
      val.textContent = v === null || v === undefined ? '—' : spec.format(v);
      var name = document.createElement('span');
      name.textContent = s.label;
      row.append(key, val, name);
      tip.appendChild(row);
    });
    if (spec.stacked && shown > 1) {
      var sum = document.createElement('div');
      sum.className = 'btbi-tip__row btbi-tip__row--sum';
      var b = document.createElement('b');
      b.textContent = spec.format(total);
      var l = document.createElement('span');
      l.textContent = __('Total', 'btbi');
      sum.append(document.createElement('i'), b, l);
      tip.appendChild(sum);
    }
    var box = ctx.chart.canvas.getBoundingClientRect();
    var x = box.left + t.caretX + 14;
    if (x + tip.offsetWidth > window.innerWidth - 8) x = box.left + t.caretX - tip.offsetWidth - 14;
    tip.style.left = Math.max(8, x) + 'px';
    tip.style.top = Math.max(40, Math.min(window.innerHeight - tip.offsetHeight - 8, box.top + t.caretY - tip.offsetHeight / 2)) + 'px';
    tip.style.opacity = 1;
  }

  function chartTable(spec) {
    var html = '<table class="btbi-table"><thead><tr><th scope="col">' + esc(__('Period', 'btbi')) + '</th>';
    spec.series.forEach(function (s) { html += '<th scope="col" class="num">' + esc(s.label) + '</th>'; });
    html += '</tr></thead><tbody>';
    spec.periods.forEach(function (p, i) {
      html += '<tr><td>' + esc(periodLabel(p, true)) + '</td>';
      spec.series.forEach(function (s) {
        var v = s.data[i];
        html += '<td class="num">' + (v === null || v === undefined ? '—' : esc(spec.format(v))) + '</td>';
      });
      html += '</tr>';
    });
    return html + '</tbody></table>';
  }

  /**
   * spec: { type: 'bar'|'line', periods, series: [{label, color, data, fill}], format, axisFormat, stacked, dark, empty }
   * Every chart gets a tooltip, an empty state and a "Show as table" switch.
   */
  function chart(id, spec) {
    var canvas = $(id);
    if (!canvas || !window.Chart) return;
    var box = canvas.parentNode;
    var hasData = spec.series.some(function (s) { return s.data.some(function (v) { return Number(v) > 0; }); });

    var note = box.querySelector('.btbi-chart__empty');
    if (!note) {
      note = document.createElement('p');
      note.className = 'btbi-chart__empty';
      box.appendChild(note);
    }
    note.textContent = spec.empty || __('Nothing recorded in this period.', 'btbi');
    note.hidden = hasData;
    canvas.style.visibility = hasData ? '' : 'hidden';

    var line = spec.type === 'line';
    var few = spec.periods.length < 2;
    var text = spec.dark ? 'rgba(255,255,255,.72)' : MUTED;
    var datasets = spec.series.map(function (s) {
      return line ? {
        label: s.label, data: s.data, borderColor: s.color, borderWidth: 2, tension: 0.25, cubicInterpolationMode: 'monotone',
        backgroundColor: s.fill || 'transparent', fill: !!s.fill, spanGaps: true,
        pointRadius: few ? 4 : 0, pointHoverRadius: 5, pointBackgroundColor: s.color,
        pointHoverBackgroundColor: s.color, pointHoverBorderColor: spec.dark ? INK : '#fff', pointHoverBorderWidth: 2
      } : {
        label: s.label, data: s.data, backgroundColor: s.color, hoverBackgroundColor: s.color, borderColor: '#fff',
        // The white edge is the gap between stacked segments.
        borderWidth: spec.stacked && spec.series.length > 1 ? { top: 1.5 } : 0, borderSkipped: false,
        borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 24, categoryPercentage: 0.8, barPercentage: 0.9,
        stack: spec.stacked ? 'all' : undefined
      };
    });

    if (charts[id]) charts[id].destroy();
    var reduced = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    charts[id] = new Chart(canvas, {
      type: spec.type,
      data: { labels: spec.periods.map(function (p) { return periodLabel(p); }), datasets: datasets },
      plugins: [crosshair],
      options: {
        btbiDark: !!spec.dark,
        responsive: true, maintainAspectRatio: false,
        animation: reduced ? false : { duration: 350 },
        interaction: { mode: 'index', intersect: false },
        layout: { padding: { top: 6 } },
        plugins: {
          legend: { display: false },
          tooltip: { enabled: false, external: tooltip }
        },
        scales: {
          x: {
            stacked: !!spec.stacked, grid: { display: false }, border: { color: spec.dark ? 'rgba(255,255,255,.2)' : AXIS },
            ticks: { color: text, maxRotation: 0, autoSkip: true, autoSkipPadding: 18, font: { size: 12 } }
          },
          y: {
            stacked: !!spec.stacked, beginAtZero: true, border: { display: false },
            grid: { color: spec.dark ? 'rgba(255,255,255,.1)' : GRID },
            ticks: { color: text, maxTicksLimit: 5, padding: 8, font: { size: 12 }, precision: spec.whole ? 0 : undefined, callback: function (v) { return (spec.axisFormat || spec.format)(v); } }
          }
        }
      }
    });
    charts[id].btbiSpec = spec;
    legend(box, id, spec);
    tableToggle(box, spec, hasData);
  }

  function legend(box, id, spec) {
    var card = box.closest('.btbi-card, .btbi-hero');
    var el = card && card.querySelector('[data-legend="' + id + '"]');
    if (!el) return;
    el.innerHTML = '';
    if (spec.series.length < 2) return;
    spec.series.forEach(function (s, n) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'btbi-legend__item';
      b.setAttribute('aria-pressed', 'true');
      b.title = __('Show or hide', 'btbi');
      var k = document.createElement('i');
      k.className = spec.type === 'line' ? 'btbi-key btbi-key--line' : 'btbi-key';
      k.style.background = s.color;
      b.append(k, document.createTextNode(s.label));
      b.addEventListener('click', function () {
        var on = !charts[id].isDatasetVisible(n);
        charts[id].setDatasetVisibility(n, on);
        charts[id].update();
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      el.appendChild(b);
    });
  }

  function tableToggle(box, spec, hasData) {
    var card = box.closest('.btbi-card');
    var btn = card && card.querySelector('.btbi-as-table');
    if (!btn) return;
    var view = box.parentNode.querySelector('.btbi-chart-table');
    if (!view) {
      view = document.createElement('div');
      view.className = 'btbi-chart-table';
      view.tabIndex = 0;
      view.hidden = true;
      box.after(view);
      btn.addEventListener('click', function () {
        var show = view.hidden;
        view.hidden = !show;
        box.hidden = show;
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.textContent = show ? __('Show chart', 'btbi') : __('Show as table', 'btbi');
      });
    }
    btn.disabled = !hasData && view.hidden;
    view.innerHTML = chartTable(spec);
  }

  // Turns rows of {period, series, value} into one aligned list per series.
  function pivot(periods, rows, keys, seriesField, valueField) {
    var at = {}, out = {};
    periods.forEach(function (p, i) { at[p] = i; });
    keys.forEach(function (k) { out[k] = periods.map(function () { return 0; }); });
    (rows || []).forEach(function (r) {
      var k = out[r[seriesField]] ? r[seriesField] : (out.other ? 'other' : null);
      if (k && at[r.period] !== undefined) out[k][at[r.period]] += Number(r[valueField]) || 0;
    });
    return out;
  }

  window.BTBI = {
    __: __, sprintf: sprintf, $: $, esc: esc, num: num, eur: eur, pct: pct, dur: dur, when: when, periodLabel: periodLabel,
    get: get, download: download, range: function () { return range; }, rangeDays: rangeDays, setupRange: setupRange,
    GROUPS: GROUPS, COLORS: COLORS, GROUP_LABELS: GROUP_LABELS, CHANNEL_LABELS: CHANNEL_LABELS, STATUS_LABELS: STATUS_LABELS,
    groupOf: groupOf, channelText: channelText, badge: badge, statusBadge: statusBadge, path: path, setText: setText, delta: delta,
    fillTable: fillTable, pager: pager, chart: chart, pivot: pivot
  };
})();
