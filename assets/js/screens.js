// Lead, booking and log screens.
(function () {
  'use strict';

  var B = window.BTBI;
  if (!B) return;
  var __ = B.__, sprintf = B.sprintf, $ = B.$, esc = B.esc;

  // Detect the screen from ?page= — headings are translated, so they can't be used.
  var SCREEN = (new URLSearchParams(location.search).get('page') || '').replace('btbi-', '');
  var table = $('btbi-leads-table');
  var STATUS_COLORS = { intent: '#257de0', abandoned: '#f2a600', recovered: '#008a17', lost: '#dc3c3d' };

  function val(id) { return $(id) ? $(id).value : ''; }
  function td(v) { return '<td>' + v + '</td>'; }
  function n(v) { return '<td class="num">' + v + '</td>'; }

  function filters(extra) {
    var p = { from: B.range().from, to: B.range().to, channel: val('btbi-channel-filter') };
    Object.keys(extra || {}).forEach(function (k) { p[k] = extra[k]; });
    return p;
  }

  function onChange(id, fn) { if ($(id)) $(id).addEventListener('change', fn); }

  // List with paging. Changing any filter goes back to page 1.
  function list(endpoint, extra, rowHtml, empty) {
    function go(page) {
      var p = filters(extra ? extra() : null);
      p.page = page;
      p.per_page = val('btbi-per-page') || 25;
      B.get(endpoint, p, function (data) {
        B.fillTable(table, data.rows, function (r) { return rowHtml(r, data); }, empty);
        B.pager($('btbi-pagination'), data, function (to) { go(to); table.scrollIntoView({ block: 'start', behavior: 'smooth' }); });
      });
    }
    return go;
  }

  function trend(series, fmt, extra, after) {
    B.get('leads/trend/' + SCREEN, filters(extra), function (d) {
      var by = B.pivot(d.periods, d.rows, series.map(function (s) { return s.key; }), 'series', 'value');
      B.chart('chart-screen', {
        type: 'bar', stacked: true, whole: true, periods: d.periods, format: fmt || B.num,
        series: series.map(function (s) { return { label: s.label, color: s.color, data: by[s.key] }; })
      });
      if (after) after(by);
    });
  }

  var screens = {};

  screens.abandoned = function () {
    var status = '';
    var tabs = [].slice.call(document.querySelectorAll('#btbi-status-filter button'));
    var rows = list('leads/abandoned', function () { return { status: status }; }, function (r) {
      return td(esc(B.when(r.started_at))) + td('<code>' + esc((r.session_key || '').slice(0, 8)) + '</code>') + td(B.badge(r.channel_sub)) +
        td(B.path(r.landing_path)) + n(B.num(r.pageviews)) + n(B.dur(r.popup_ms)) + td(esc(B.when(r.last_seen))) + td(B.statusBadge(r.lead_status));
    }, __('No unfinished bookings match these filters.', 'btbi'));

    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        status = t.dataset.status;
        tabs.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
        rows(1);
      });
    });

    return function () {
      B.get('leads/abandoned-kpis', filters(), function (k) {
        B.setText('kpi-total', B.num(k.total));
        B.setText('kpi-rate', B.pct(k.recovery_rate));
        B.setText('kpi-popup', B.dur(k.avg_popup_ms));
        B.setText('kpi-page', k.top_page);
      });
      trend(['intent', 'abandoned', 'recovered', 'lost'].map(function (s) {
        return { key: s, label: B.STATUS_LABELS[s], color: STATUS_COLORS[s] };
      }), null, null, function (by) {
        var all = 0;
        Object.keys(by).forEach(function (s) {
          var sum = by[s].reduce(function (a, b) { return a + b; }, 0);
          all += sum;
          var el = document.querySelector('[data-status="' + s + '"] em');
          if (el) el.textContent = B.num(sum);
        });
        document.querySelector('[data-status=""] em').textContent = B.num(all);
      });
      rows(1);
    };
  };

  screens.recovered = function () {
    var rows = list('leads/recovered', null, function (r) {
      return td(esc(B.when(r.started_at))) + td(esc(B.when(r.recovery_date))) + n(B.num(r.days_to_recover)) + td(B.badge(r.original_channel)) +
        td(B.badge(r.return_channel)) + td(esc(r.service || '—')) + n(+r.value_cents ? B.eur(r.value_cents, 2) : '—') + td(B.path(r.original_landing));
    }, __('No recovered bookings found.', 'btbi'));
    return function () {
      B.get('leads/recovered-kpis', filters(), function (k) {
        B.setText('kpi-count', B.num(k.count));
        B.setText('kpi-revenue', B.eur(k.revenue_cents));
        /* translators: %s: number of days */
        B.setText('kpi-days', k.count ? sprintf(__('%s days', 'btbi'), B.num(k.avg_days)) : '—');
        B.setText('kpi-rate', B.pct(k.recovery_rate));
      });
      trend([{ key: 'recovered', label: __('Recovered', 'btbi'), color: STATUS_COLORS.recovered }]);
      rows(1);
    };
  };

  screens.lost = function () {
    var rows = list('leads/lost', null, function (r) {
      return td(esc(B.when(r.started_at))) + td(B.badge(r.channel_sub)) + td(B.path(r.landing_path)) + n(B.num(r.pageviews)) + n(B.dur(r.popup_ms)) + n(B.num(r.engagement));
    }, __('No lost leads found.', 'btbi'));
    return function () {
      B.get('leads/lost-kpis', filters(), function (k) {
        B.setText('kpi-count', B.num(k.count));
        B.setText('kpi-revenue', B.eur(k.estimated_lost));
        B.setText('kpi-channel', B.channelText(k.top_losing_channel));
        B.setText('kpi-page', k.top_losing_page);
      });
      trend([{ key: 'lost', label: __('Lost', 'btbi'), color: STATUS_COLORS.lost }]);
      rows(1);
    };
  };

  function sessionCells(r) {
    return td(B.path(r.landing_path)) + n(B.num(r.pageviews)) + n(B.num(r.appt_clicks)) + n(B.num(r.popup_opens)) + n(B.num(r.widget_interactions)) + td(B.statusBadge(r.lead_status));
  }

  screens.direct = function () {
    var rows = list('leads/direct', null, function (r) {
      return td(esc(B.when(r.started_at))) + td(B.badge(r.channel_sub)) + sessionCells(r);
    }, __('No direct sessions found.', 'btbi'));
    return function () {
      B.get('leads/direct-kpis', filters(), function (k) {
        B.setText('kpi-visits', B.num(k.visits));
        B.setText('kpi-bookings', B.num(k.bookings));
        B.setText('kpi-revenue', B.eur(k.revenue_cents));
        B.setText('kpi-rate', B.pct(k.conversion_rate));
      });
      // Three steps of the Direct green, so the colour still says "direct".
      trend([
        { key: 'direct', label: B.CHANNEL_LABELS.direct, color: '#00977c' },
        { key: 'direct_wom', label: B.CHANNEL_LABELS.direct_wom, color: '#4fc9b0' },
        { key: 'direct_returning', label: B.CHANNEL_LABELS.direct_returning, color: '#00594a' }
      ]);
      B.get('leads/direct-breakdown', filters({ channel: '' }), function (d) {
        B.fillTable($('btbi-breakdown-table'), d, function (r) {
          return td(B.badge(r.channel_sub)) + n(B.num(r.visits)) + n(B.num(r.appt_clicks)) + n(B.num(r.intents));
        }, __('No data yet.', 'btbi'));
      });
      rows(1);
    };
  };

  screens.search = function () {
    var rows = list('leads/search', null, function (r) {
      return td(esc(B.when(r.started_at))) + td(esc(r.source_name)) + sessionCells(r);
    }, __('No organic search sessions found.', 'btbi'));

    return function () {
      B.get('leads/search-kpis', filters(), function (k) {
        B.setText('kpi-visits', B.num(k.visits));
        B.setText('kpi-bookings', B.num(k.bookings));
        B.setText('kpi-revenue', B.eur(k.revenue_cents));
        B.setText('kpi-rate', B.pct(k.conversion_rate));
        /* translators: 1: Google clicks, 2: impressions, 3: click-through rate */
        var line = sprintf(__('%1$s Google clicks · %2$s impressions · CTR %3$s%%', 'btbi'), B.num(k.gsc_clicks), B.num(k.gsc_impressions), B.num(k.gsc_ctr));
        if (k.gsc_position !== null) {
          /* translators: %s: average position in Google */
          line += ' · ' + sprintf(__('pos. %s', 'btbi'), B.num(k.gsc_position));
        }
        $('kpi-gsc').textContent = k.gsc_connected ? line : '';
      });
      B.get('leads/search-trend', filters(), function (t) {
        B.chart('chart-screen', {
          type: 'line', whole: true, periods: t.labels, format: B.num, series: [
            { label: __('Google clicks', 'btbi'), color: '#257de0', data: t.gsc_clicks },
            { label: __('Visits from search', 'btbi'), color: '#00b894', data: t.visits },
            { label: __('Appointment clicks', 'btbi'), color: '#f47230', data: t.appt_clicks },
            { label: __('Bookings', 'btbi'), color: '#6a4ce2', data: t.bookings }
          ]
        });
        // Impressions are far larger than clicks, so they get their own chart instead of a second axis.
        B.chart('chart-impressions', {
          type: 'line', whole: true, periods: t.labels, format: B.num, empty: __('No Search Console data for these dates.', 'btbi'),
          series: [{ label: __('Impressions', 'btbi'), color: '#257de0', fill: 'rgba(37,125,224,.1)', data: t.gsc_impressions }]
        });
      });
      B.get('leads/search-queries', filters(), function (d) {
        B.fillTable($('btbi-search-queries'), d, function (r) {
          return td(esc(r.query)) + n(B.num(r.clicks)) + n(B.num(r.impressions)) + n(B.pct(r.ctr)) + n(r.position === null ? '—' : B.num(r.position));
        }, __('No Search Console data for these dates.', 'btbi'));
      });
      B.get('leads/search-pages', filters(), function (d) {
        B.fillTable($('btbi-search-pages'), d, function (r) {
          return td(B.path(r.page)) + n(B.num(r.gsc_impressions)) + n(B.num(r.gsc_clicks)) + n(B.num(r.visits)) + n(B.num(r.appt_clicks)) +
            n(B.num(r.bookings)) + n(B.eur(r.revenue_cents)) + n(B.pct(r.conversion));
        }, __('No landing page data yet.', 'btbi'));
      });
      rows(1);
    };
  };

  screens.bookings = function () {
    var METHOD_LABELS = {
      auto_time: __('matched visit', 'btbi'),
      offline: __('phone / in person', 'btbi'),
      unmatched: __('no visit found', 'btbi'),
      manual: __('set by hand', 'btbi')
    };
    function search() { return { search: val('btbi-search').trim() }; }
    function sub(v) { return v ? '<span class="btbi-sub">' + esc(v) + '</span>' : ''; }

    function channelCell(r, channels) {
      var c = r.channel_sub || r.channel_group || '';
      var html = B.badge(c);
      if (channels && channels.length) {
        html = '<span class="btbi-channel-pick"><i class="btbi-key" style="background:' + B.COLORS[B.groupOf(c)] + '"></i><select class="btbi-channel-edit" data-id="' + esc(r.id) + '" aria-label="' + esc(__('Change channel', 'btbi')) + '">' +
          channels.map(function (x) { return '<option value="' + esc(x) + '"' + (x === c ? ' selected' : '') + '>' + esc(B.channelText(x)) + '</option>'; }).join('') + '</select></span>';
      }
      return html + sub(METHOD_LABELS[r.attribution_method] || r.attribution_method);
    }

    var rows = list('leads/bookings', search, function (r, data) {
      return td(esc(B.when(r.booked_at)) +
          /* translators: %s: appointment date and time */
          (r.appointment_at && r.appointment_at !== r.booked_at ? sub(sprintf(__('appointment %s', 'btbi'), B.when(r.appointment_at))) : '')) +
        td('<strong>' + esc(r.customer_name || '—') + '</strong>' + sub(r.customer_email) + sub(r.customer_phone)) +
        td(esc(r.service || '—') + sub(r.service_category)) + td(esc(r.practitioner || '—')) + n(B.eur(r.value_cents, 2)) +
        td(channelCell(r, data.channels)) + td(esc(r.heard_about_us || '—')) + td(B.path(r.landing_path));
    }, __('No bookings found for these filters.', 'btbi') + (btbiAdmin.canManage ? ' ' + __('Import bookings from Doctena in Settings.', 'btbi') : ''));

    function load() {
      B.get('leads/bookings-kpis', filters(search()), function (k) {
        B.setText('kpi-total', B.num(k.total));
        B.setText('kpi-revenue', B.eur(k.revenue_cents));
        B.setText('kpi-avg', k.total ? B.eur(k.avg_value, 2) : '—');
        B.setText('kpi-service', k.top_service);
      });
      trend(B.GROUPS.map(function (g) { return { key: g, label: B.GROUP_LABELS[g], color: B.COLORS[g] }; }), null, search());
      rows(1);
    }

    table.addEventListener('change', function (e) {
      var sel = e.target;
      if (!sel.classList.contains('btbi-channel-edit')) return;
      sel.disabled = true;
      fetch(btbiAdmin.restUrl + 'bookings/' + encodeURIComponent(sel.dataset.id) + '/attribute', {
        method: 'POST',
        headers: { 'X-WP-Nonce': btbiAdmin.nonce, 'Content-Type': 'application/json' },
        body: JSON.stringify({ channel_sub: sel.value })
      }).then(function (r) {
        if (!r.ok) throw new Error('save failed');
        load();
      }).catch(function () {
        sel.disabled = false;
        window.alert(__('Could not save the channel. Please try again.', 'btbi'));
      });
    });

    $('btbi-export-bookings').addEventListener('click', function () { B.download('export/bookings', filters(search())); });
    onChange('btbi-per-page', function () { rows(1); });
    var timer;
    $('btbi-search').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 350); });
    return load;
  };

  screens.logs = function () {
    var type = '';
    var TYPES = { tracking: __('Tracking', 'btbi'), 'import': __('Imports', 'btbi'), sync: __('Search Console', 'btbi'), system: __('System', 'btbi') };
    var SEVERITY = { info: __('Info', 'btbi'), warning: __('Warning', 'btbi'), error: __('Error', 'btbi') };
    var EVENTS = {
      pageview: __('Page view', 'btbi'), appt_click: __('Appointment click', 'btbi'), popup_open: __('Booking window opened', 'btbi'),
      popup_close: __('Booking window closed', 'btbi'), widget_interact: __('Started booking', 'btbi')
    };
    var logs = $('btbi-logs-table');

    function go(page) {
      B.get('logs', { from: B.range().from, to: B.range().to, type: type, severity: val('btbi-log-severity'), page: page, per_page: 50 }, function (d) {
        B.fillTable(logs, d.rows, function (r) {
          return td(esc(B.when(r.created_at))) + td(esc(TYPES[r.type] || r.type)) +
            td('<span class="btbi-status btbi-severity--' + esc(r.severity) + '">' + esc(SEVERITY[r.severity] || r.severity) + '</span>') + td(esc(r.message));
        }, __('No logs found.', 'btbi'));
        B.pager($('btbi-pagination'), d, go);
      });
    }

    var tabs = [].slice.call(document.querySelectorAll('#btbi-log-tabs button'));
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        type = t.dataset.type;
        tabs.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
        go(1);
      });
    });
    onChange('btbi-log-severity', function () { go(1); });

    return function () {
      go(1);
      B.get('stats/recent-events', { limit: 100 }, function (d) {
        B.fillTable($('btbi-events-table'), d, function (r) {
          return td(esc(B.when(r.created_at))) + td('<code>' + esc(r.sid_short) + '</code>') + td(esc(EVENTS[r.type] || r.type)) + td(B.path(r.path)) +
            td(esc(r.label || '—')) + n(r.type === 'popup_close' ? B.dur(r.value) : esc(r.value));
        }, __('No events recorded yet.', 'btbi'));
      });
    };
  };

  if (!screens[SCREEN]) return;
  var load = screens[SCREEN]();
  onChange('btbi-channel-filter', load);
  B.setupRange(load);
})();
