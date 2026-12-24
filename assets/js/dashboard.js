// Overview screen.
(function () {
  'use strict';

  var B = window.BTBI;
  if (!B) return;
  var __ = B.__, sprintf = B.sprintf, $ = B.$, esc = B.esc;

  var groupEl = $('btbi-group');
  var compareEl = $('btbi-compare');
  var TILE = { seo_maps: 'seo', direct: 'direct', staff_phone: 'staff', other: 'other' };
  var FUNNEL_LABELS = {
    'Visits': __('Visits', 'btbi'),
    'Clicked appointment': __('Clicked appointment', 'btbi'),
    'Popup opened': __('Opened booking window', 'btbi'),
    'Started booking': __('Started booking', 'btbi'),
    'Confirmed booking': __('Confirmed booking', 'btbi')
  };
  var FUNNEL_COLORS = ['#84b9f3', '#519ced', '#257de0', '#1b64be', '#0f4a96'];
  var trendData = null;
  var metric = 'revenue';
  var lastSpan = 0;

  function euros(v) { return B.eur(v); }

  function load() {
    var r = B.range();
    // Pick a readable grouping when the length of the range changes; the menu still overrides it.
    var days = B.rangeDays();
    if (days !== lastSpan) {
      groupEl.value = days > 200 ? 'month' : (days > 62 ? 'week' : 'day');
      lastSpan = days;
    }
    var dates = { from: r.from, to: r.to };
    var compare = compareEl.checked ? '1' : '';
    var group = groupEl.value;

    B.get('stats/overview', { from: r.from, to: r.to, compare: compare }, renderKpis);
    B.get('stats/trend', { from: r.from, to: r.to, group: group, compare: compare }, function (d) { trendData = d; renderHero(); renderTrend(); });
    B.get('stats/conversion', { from: r.from, to: r.to, group: group }, renderConversion);
    B.get('stats/funnel', dates, renderFunnel);
    B.get('stats/channels', dates, renderChannels);
    B.get('stats/heard', dates, renderHeard);
    B.get('stats/heatmap', dates, renderHeatmap);
    B.get('stats/landing-pages', dates, renderLanding);
  }

  // --- Headline and channel tiles ---
  function renderKpis(data) {
    var cur = data.current, prev = data.previous, t = cur.totals;

    B.setText('hero-revenue', B.eur(t.revenue));
    B.setText('hero-bookings', B.num(t.bookings));
    B.setText('hero-average', t.bookings ? B.eur(t.revenue / t.bookings) : '—');
    B.setText('hero-visits', B.num(t.visits));
    B.delta($('hero-revenue-delta'), t.revenue, prev ? prev.totals.revenue : null);
    B.delta($('hero-bookings-delta'), t.bookings, prev ? prev.totals.bookings : null);
    B.delta($('hero-visits-delta'), t.visits, prev ? prev.totals.visits : null);
    /* translators: 1: first day, 2: last day */
    $('hero-versus').textContent = prev ? sprintf(__('compared with %1$s – %2$s', 'btbi'), B.when(data.prev_period.from), B.when(data.prev_period.to)) : '';

    B.GROUPS.forEach(function (g) {
      var k = TILE[g], d = cur[g];
      var share = t.revenue ? d.revenue / t.revenue * 100 : 0;
      B.setText('kpi-' + k + '-rev', B.eur(d.revenue));
      /* translators: %s: number of bookings */
      $('kpi-' + k + '-cnt').textContent = sprintf(__('%s bookings', 'btbi'), B.num(d.bookings));
      /* translators: %s: percentage */
      $('kpi-' + k + '-share').textContent = sprintf(__('%s of revenue', 'btbi'), B.pct(share));
      $('kpi-' + k + '-bar').style.width = share + '%';
      B.delta($('kpi-' + k + '-change'), d.revenue, prev ? prev[g].revenue : null);
    });

    funnelTotals = t;
    paintFunnelTotals();
  }

  function renderHero() {
    var p = trendData.periods;
    var byGroup = B.pivot(p, trendData.bookings, B.GROUPS, 'channel_group', 'revenue');
    var series = [];
    if (trendData.previous) {
      series.push({ label: __('Previous period', 'btbi'), color: '#8494b3', data: p.map(function (x, i) { var v = trendData.previous.revenue[i]; return v === undefined ? null : v; }) });
    }
    series.push({
      label: __('This period', 'btbi'), color: '#6fb1ff', fill: 'rgba(111,177,255,.14)',
      data: p.map(function (x, i) { return B.GROUPS.reduce(function (s, g) { return s + byGroup[g][i]; }, 0); })
    });
    B.chart('chart-hero', { type: 'line', dark: true, periods: p, series: series, format: euros, empty: __('No revenue in this period yet.', 'btbi') });
  }

  // --- Trend by channel, one measure at a time ---
  function renderTrend() {
    if (!trendData) return;
    var visits = metric === 'visits';
    var by = B.pivot(trendData.periods, visits ? trendData.sessions : trendData.bookings, B.GROUPS, 'channel_group', metric);
    B.chart('chart-trend', {
      type: 'bar', stacked: true, whole: metric !== 'revenue', periods: trendData.periods,
      series: B.GROUPS.map(function (g) { return { label: B.GROUP_LABELS[g], color: B.COLORS[g], data: by[g] }; }),
      format: metric === 'revenue' ? euros : B.num
    });
  }

  function renderConversion(rows) {
    B.chart('chart-conversion', {
      type: 'line', periods: rows.map(function (r) { return r.period; }),
      series: [{ label: __('Conversion rate', 'btbi'), color: '#257de0', fill: 'rgba(37,125,224,.1)', data: rows.map(function (r) { return r.rate; }) }],
      format: B.pct, empty: __('No website bookings in this period.', 'btbi')
    });
    var v = 0, b = 0;
    rows.forEach(function (r) { v += r.visits; b += r.bookings; });
    B.setText('conversion-total', v ? B.pct(b / v * 100) : '—');
  }

  // --- Funnel ---
  var funnelTotals = {};

  function paintFunnelTotals() {
    [].forEach.call(document.querySelectorAll('[data-total]'), function (el) {
      var total = funnelTotals[el.dataset.total] || 0;
      // Only worth saying when some visitors did it more than once.
      /* translators: %s: count */
      el.textContent = total > +el.dataset.visitors ? sprintf(__('%s times in total', 'btbi'), B.num(total)) : '';
    });
  }

  function renderFunnel(steps) {
    var top = steps[0].value;
    var el = $('btbi-funnel');
    var worst = -1;
    steps.forEach(function (s, i) {
      if (i && steps[i - 1].value > 0 && (worst < 0 || s.dropoff > steps[worst].dropoff)) worst = i;
    });
    if (worst > 0 && !steps[worst].dropoff) worst = -1;
    var keys = ['', 'appt_clicks', 'popup_opens', 'widget_interactions', ''];
    function height(v) { return top && v ? Math.max(3, Math.min(100, v / top * 100)) : 0; }

    el.innerHTML = steps.map(function (s, i) {
      var h = height(s.value), next = i < steps.length - 1 ? height(steps[i + 1].value) : h;
      var shape = 'polygon(0 ' + (100 - h) + '%,100% ' + (100 - next) + '%,100% 100%,0 100%)';
      var drop = '';
      if (i) {
        /* translators: %s: percentage of people lost since the previous step */
        drop = '<span class="btbi-funnel__drop' + (i === worst ? ' is-worst' : '') + '">' + esc(steps[i - 1].value ? sprintf(__('%s dropped off', 'btbi'), B.pct(s.dropoff)) : '—') + (i === worst ? ' · ' + esc(__('biggest drop', 'btbi')) : '') + '</span>';
      } else {
        drop = '<span class="btbi-funnel__drop">' + esc(__('start', 'btbi')) + '</span>';
      }
      return '<li><span class="btbi-funnel__label">' + esc(FUNNEL_LABELS[s.label] || s.label) + '</span>' +
        '<b class="btbi-funnel__value">' + B.num(s.value) + '</b>' + drop +
        '<span class="btbi-funnel__area" aria-hidden="true"><i style="background:' + FUNNEL_COLORS[i] + ';clip-path:' + shape + '"></i></span>' +
        /* translators: %s: percentage */
        '<span class="btbi-funnel__foot">' + esc(top ? sprintf(__('%s of visits', 'btbi'), B.pct(s.value / top * 100)) : '—') +
        (keys[i] ? '<small data-total="' + keys[i] + '" data-visitors="' + s.value + '"></small>' : '') + '</span></li>';
    }).join('');
    paintFunnelTotals();
  }

  // --- Ranked lists ---
  function meter(value, max, color) {
    return '<span class="btbi-meter"><i style="width:' + (max ? value / max * 100 : 0) + '%;background:' + color + '"></i></span>';
  }

  function renderChannels(rows) {
    var max = Math.max.apply(null, rows.map(function (r) { return r.bookings; }).concat(0));
    B.fillTable($('table-channels'), rows, function (r) {
      return '<td>' + B.badge(r.channel_sub) + '</td>' +
        '<td class="btbi-cell-meter">' + meter(r.bookings, max, B.COLORS[r.group]) + '<b>' + B.num(r.bookings) + '</b></td>' +
        '<td class="num">' + B.eur(r.revenue) + '</td><td class="num">' + B.num(r.visits) + '</td>';
    }, __('No visits or bookings in this period.', 'btbi'));
  }

  function renderHeard(rows) {
    var max = Math.max.apply(null, rows.map(function (r) { return +r.cnt; }).concat(0));
    B.fillTable($('table-heard'), rows.slice(0, 10), function (r) {
      return '<td>' + esc(r.label) + '</td>' +
        '<td class="btbi-cell-meter">' + meter(+r.cnt, max, '#257de0') + '<b>' + B.num(r.cnt) + '</b></td>' +
        '<td class="num">' + B.eur(r.revenue) + '</td>';
    }, __('No "heard about us" data yet (requires Doctena import).', 'btbi'));
  }

  // --- Heatmap: a real table, shaded in one hue ---
  var HEAT = ['#cce3fd', '#9dc8f7', '#6aabf1', '#338ced', '#2370cd', '#1757ac', '#0e3d7e'];

  function renderHeatmap(rows) {
    var days = ['', __('Sun', 'btbi'), __('Mon', 'btbi'), __('Tue', 'btbi'), __('Wed', 'btbi'), __('Thu', 'btbi'), __('Fri', 'btbi'), __('Sat', 'btbi')];
    var grid = {}, max = 0, peak = null;
    rows.forEach(function (r) {
      var n = +r.cnt;
      grid[r.dow + '-' + r.hour] = n;
      if (n > max) { max = n; peak = r; }
    });
    var html = '<table class="btbi-heat"><thead><tr><th></th>';
    for (var h = 0; h < 24; h++) html += '<th scope="col">' + h + '</th>';
    html += '</tr></thead><tbody>';
    [2, 3, 4, 5, 6, 7, 1].forEach(function (d) { // MySQL DAYOFWEEK: 1 = Sunday
      html += '<tr><th scope="row">' + esc(days[d]) + '</th>';
      for (var h = 0; h < 24; h++) {
        var v = grid[d + '-' + h] || 0;
        var step = v ? Math.min(6, Math.ceil(v / max * 7) - 1) : -1;
        /* translators: %s: number of clicks */
        html += '<td title="' + esc(days[d] + ' ' + h + ':00 – ' + sprintf(__('%s clicks', 'btbi'), B.num(v))) + '"' +
          (v ? ' style="background:' + HEAT[step] + ';color:' + (step > 2 ? '#fff' : '#14213a') + '"' : '') + '>' + (v ? B.num(v) : '') + '</td>';
      }
      html += '</tr>';
    });
    $('heatmap-container').innerHTML = html + '</tbody></table>';
    $('heatmap-peak').textContent = peak
      /* translators: 1: weekday, 2: start hour, 3: end hour, 4: number of clicks */
      ? sprintf(__('Busiest: %1$s %2$s:00–%3$s:00 with %4$s clicks', 'btbi'), days[peak.dow], peak.hour, +peak.hour + 1, B.num(peak.cnt))
      : __('No appointment clicks in this period.', 'btbi');
  }

  function renderLanding(rows) {
    var max = Math.max.apply(null, rows.map(function (r) { return r.visits; }).concat(0));
    B.fillTable($('table-landing'), rows, function (r) {
      return '<td>' + B.path(r.page) + '</td>' +
        '<td class="btbi-cell-meter">' + meter(r.visits, max, '#257de0') + '<b>' + B.num(r.visits) + '</b></td>' +
        '<td class="num">' + B.num(r.organic_visits) + '</td><td class="num">' + B.num(r.gsc_clicks) + '</td>' +
        '<td class="num">' + B.num(r.appt_clicks) + '</td><td class="num">' + B.num(r.bookings) + '</td>' +
        '<td class="num">' + B.eur(r.revenue) + '</td><td class="num">' + B.pct(r.conversion) + '</td>';
    }, __('No data yet.', 'btbi'));
  }

  // --- Controls ---
  groupEl.addEventListener('change', load);
  compareEl.addEventListener('change', load);
  $('btbi-export-csv').addEventListener('click', function () {
    B.download('export/csv', { from: B.range().from, to: B.range().to });
  });
  [].forEach.call(document.querySelectorAll('#btbi-metric button'), function (b, i, all) {
    b.addEventListener('click', function () {
      metric = b.dataset.metric;
      [].forEach.call(all, function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      renderTrend();
    });
  });

  B.setupRange(load);
})();
