# Brandiv Talpa Booking Insights — Development Progress

> **Last updated:** 2026-12-24
> **Version 1.2.0** (admin redesign; follows 1.1.0, `ca2bb56`). All 6 phases are built, merged into `main` and tested on the LocalWP copy of talpadent.lu, including a Doctena booking walk-through stopped before submitting. Not yet installed on the live site. Remaining work needs the client (real Doctena export, Search Console access, prices, translation review) — see "Remaining work" below.
> **Repo:** https://github.com/BrandivLabs/Brandiv-Talpa-Booking-Insights

---

## Completed Phases

### Phase 1: Tracking Core ✅ (commit `263d50d`)

Everything built and working:

- **Plugin skeleton** — `brandiv-talpa-booking-insights.php` with constants, class autoloading, activation/deactivation hooks
- **7 database tables** via dbDelta — `sessions`, `events`, `bookings`, `gsc`, `service_prices`, `daily_summary`, `logs`
- **Source classification engine** — `class-btbi-source.php` with 13-rule priority chain (gclid → msclkid → UTM variants → GBP → direct → maps → search engines → AI → social → referral)
- **Front-end tracker** — `assets/js/tracker.js` (vanilla JS IIFE, <5KB): session management via sessionStorage (consent-aware), lightweight fingerprint, consent detection for 4 banner plugins (CookieYes, Complianz, Cookiebot, WP Consent API), tracks pageviews, appointment button clicks (regex+selector), Elementor popup show/hide, widget interaction (iframe blur), phone/email clicks, outbound booking links, sendBeacon with fetch fallback
- **REST endpoint** — `POST /btbi/v1/collect` with bot filtering (30+ UA patterns), rate limiting (10/min per session via transient), event validation, session creation/update, booking intent detection, recovery matching via fingerprint
- **Session management** — `class-btbi-sessions.php` with find/create/touch/increment/mark_intent/find_by_fingerprint
- **Settings page** — `templates/settings.php` with consent mode, button regex, button selector, booking hosts, exclude admins, default/avg booking value, GSC key upload (shows client_email only, never prints key back), GSC property, retention settings, delete on uninstall
- **Logging system** — `class-btbi-logger.php` with types (tracking/import/sync/system), severities (info/warning/error), pagination, purge
- **Logs screen** — `templates/logs.php` with tabs, severity/date filters, pagination, recent events table
- **Cron jobs** — `class-btbi-cron.php` with custom `btbi_six_hours` schedule: lead_lifecycle (intent→abandoned 24h, abandoned→lost 30d), rebuild_daily_summary, purge (retention settings)
- **Roles** — `btbi_viewer` role with `btbi_view_stats` cap, `btbi_manage` added to admin
- **Uninstall** — `uninstall.php` checks `delete_on_uninstall` setting, calls `BTBI_Install::drop_all()`

### Phase 2: Dashboard and Overview ✅ (commit `4208af0`)

Everything built and working:

- **Overview template** — `templates/overview.php` with full dashboard: header with date controls (presets + custom from/to + group by day/week/month + compare toggle), 4 KPI tiles with revenue/bookings/change%, summary row, 2-column grid with 8 cards
- **Stats class** — `class-btbi-stats.php` with aggregate queries: `kpis()` per channel group, `kpis_compared()` with previous period delta, `trend()` by day/week/month, `funnel()` with drop-off %, `channels()` by sub-channel, `heard_about_us()`, `heatmap()` by weekday×hour, `landing_pages()` with conversion %, `conversion_trend()`, `csv_daily()` for export
- **Dashboard JS** — `assets/js/dashboard.js` loads all data via REST, renders 7 Chart.js visualizations: revenue trend (stacked bar), bookings trend (multi-line), funnel (horizontal bar with drop-off tooltips), conversion rate (line with fill), channels detail (horizontal bar colored by type), heard-about-us (horizontal bar), heatmap (HTML table with rgba intensity). Plus landing pages table and CSV export
- **Chart.js 4.4.7** — `assets/js/chart.umd.js` UMD bundle (~200KB), bundled directly (no CDN)
- **Admin REST endpoints** — 11 endpoints: `/stats/overview-quick`, `/stats/overview`, `/stats/trend`, `/stats/funnel`, `/stats/channels`, `/stats/heard`, `/stats/heatmap`, `/stats/landing-pages`, `/stats/conversion`, `/export/csv`, `/stats/recent-events`
- **CSS** — `assets/css/admin.css` with full styles: KPI tiles (blue/green/red/orange), dashboard grid (2-column responsive), cards, heatmap, channel badges (colour-coded per sub-channel), severity badges, tabs, filters, pagination, empty states, responsive at 900px

### Phase 3: Lead Tracking Screens ✅ (commit `5bbde52`)

Everything built and working:

- **Leads query class** — `class-btbi-leads.php` with methods for all screens:
  - `abandoned()` / `abandoned_kpis()` — sessions with booking_intent, filterable by channel + status
  - `recovered()` / `recovered_kpis()` — recovered sessions joined with bookings, days-to-recover, revenue
  - `lost()` / `lost_kpis()` — lost leads with engagement score calculation, estimated lost revenue
  - `search_leads()` / `search_kpis()` / `search_landing_pages()` — organic sessions + booking attribution
  - `direct_leads()` / `direct_kpis()` / `direct_subchannel_breakdown()` — direct channel sessions
  - `all_bookings()` / `bookings_kpis()` — full booking list with PII visibility based on `btbi_manage` cap
- **14 new REST endpoints** under `/leads/*`: abandoned, abandoned-kpis, recovered, recovered-kpis, lost, lost-kpis, search, search-kpis, search-pages, direct, direct-kpis, direct-breakdown, bookings, bookings-kpis
- **5 rebuilt templates** (from placeholders to full screens):
  - `templates/abandoned.php` — date range controls, 4 KPI tiles, channel + status filters, 8-column paginated table
  - `templates/recovered.php` — date range, 4 KPI tiles (count/revenue/avg days/rate), 8-column table with original vs return source
  - `templates/lost-leads.php` — date range, 4 KPI tiles (count/est revenue/top channel/top page), channel filter, engagement scores
  - `templates/google-search.php` — date range, 4 KPI tiles, top landing pages table (organic), session list table, note about GSC Phase 4
  - `templates/direct-leads.php` — date range, 4 KPI tiles, sub-channel breakdown table, channel filter, session list
  - `templates/all-bookings.php` — date range, 4 KPI tiles, search input, channel filter, per-page selector, PII visibility control
- **Updated screens.js** — full rewrite handling all 6 screens (abandoned, recovered, lost, search, direct, bookings) + existing logs, with shared date controls, pagination helper, formatMs/formatEur/badge/statusBadge utilities
- **CSS additions** — status badge styles (abandoned/recovered/lost/visitor/intent), filter input styles

### Phase 5: Doctena Bookings ✅ (commit `64f9a2f`)

- **DB version 2** — `bookings.customer_*` widened to varchar(255) for ciphertext, `bookings.booked_at_exact` (0 when the CSV has no booking-created date), `sessions.recovered_booking_id`. Applied automatically by `maybe_upgrade()`.
- **`class-btbi-crypto.php`** — AES-256-GCM encryption of patient name/email/phone, key derived from `wp_salt('auth')` (changing the AUTH salt makes stored PII unreadable). `hash()` for dedupe, `initials()` / `mask_phone()` for viewers.
- **`class-btbi-import.php`** — Doctena CSV import from Settings (admin-post `btbi_import_bookings`, nonce + `btbi_manage`). Reads from PHP's temp upload, never stores the file. Auto-detects `;` `,` tab, UTF-8 BOM and Windows-1252. Header aliases in EN/FR/DE (see `$aliases`). Skips cancelled/no-show rows, duplicates (by Doctena ID or keyed hash), unreadable dates. Day-first dates; money like `€80,00`, `1.200,00`, `1,234.56`. Value fallback: CSV price → service price list → default value. Logs counts only (no PII). Also handles `btbi_reattribute` and `btbi_save_prices`.
- **`class-btbi-bookings.php`** — Attribution, oldest booking first:
  - `source` phone/walk-in → `staff_phone`, method `offline`
  - online/unknown with exact booked_at → session with `booking_intent=1`, `last_seen ≥ booked_at−24h`, `started_at ≤ booked_at+2h`, not linked to another booking, longest `popup_ms` wins → method `auto_time`; session becomes `converted`
  - then any earlier `abandoned`/`lost` session with the same fingerprint (within 30 days) becomes `recovered` with `recovered_booking_id`
  - nothing found → `staff_phone`, method `unmatched`
  - `manual` (set in All Bookings) is never overwritten by re-runs
  - Email matching is not possible: sessions store no email by design.
- **Recovery change** — the tracker no longer marks a lead recovered on a return visit; recovery now requires a matched booking (Recovered screen joins `recovered_booking_id`). `BTBI_Sessions::find_by_fingerprint()` removed.
- **Settings page** — import form with result summary, "Re-run channel attribution", service price list (pre-filled with imported services that have no price, option to back-fill bookings with value 0).
- **All Bookings** — Customer column for everyone: admins see full details, viewers see initials + `•••• 1234`; decrypted server-side only. Admin channel dropdown per row (`POST /bookings/{id}/attribute`, `btbi_manage` only), attribution method shown under the badge, Export CSV (`GET /export/bookings`, masked for viewers, formula-injection safe). Search covers service, practitioner, channel, heard-about-us, landing page (PII is encrypted so not searchable).
- **Bug fix (pre-existing since Phase 1)** — admin REST routes were registered only inside `is_admin()`, which is never true for `/wp-json/` requests, so every dashboard/lead/logs endpoint returned 404. Routes now register on every request; each still checks `btbi_view_stats` / `btbi_manage`.
- **Tested on LocalWP** with a fictional French CSV: match + recovery, phone booking, duplicate, cancelled and bad-date rows, price back-fill, manual channel kept after re-run, viewer masking, endpoint permissions (401 logged out, 403 viewer write, 400 bad channel).

### Phase 4: Search Console ✅ (commit `648cf3a`)

- **`class-btbi-gsc.php`** — no Google SDK. RS256 JWT signed with `openssl_sign`, exchanged at `oauth2.googleapis.com/token`; access token cached (encrypted) in a transient for ~55 min, cleared on 401.
- **Key storage** — moved out of the autoloaded `btbi_settings` into option `btbi_gsc_key` (encrypted with `BTBI_Crypto`, autoload off). Only `client_email` + `private_key` are kept. Legacy keys are migrated by `maybe_upgrade()` (DB version 3). Settings page never prints the key.
- **Sync** — `searchAnalytics.query` with `dataState: final`, two passes per range: `[date,page]` (stored with `query = ''`, exact page totals) and `[date,page,query]` (query rows; Google omits anonymised queries so these sum lower). Pages are stored as URL paths so they join with `sessions.landing_path`; variants such as `#:~:text=` fragments are summed per path, position is impression-weighted. Upsert on `row_hash` (re-sync updates, never duplicates). Paginates past 25,000 rows.
- **Schedule** — existing daily `btbi_cron_gsc_sync` now re-syncs the last 5 days. Backfill (16 months) runs as chained single cron events (`btbi_gsc_backfill_step`), one month per run, progress in option `btbi_gsc_backfill`; stops and reports on error.
- **Errors** — 403/404 from Google become a plain instruction naming the service-account email and property. Last sync, last error and stored date range are shown in Settings; all syncs logged under Logs → Search Console.
- **Settings** — key upload (validated as a service-account key), property field auto-normalised (`talpadent.lu` → `sc-domain:talpadent.lu`, URL prefixes get a trailing slash), status table, Sync now, Backfill, Remove key, setup steps when not connected.
- **Google Search screen** — trend chart (Google clicks, visits from search, appointment clicks, bookings; impressions on a hidden second axis), top queries (clicks, impressions, CTR, avg position), landing pages merging Google impressions/clicks with visits → appt clicks → bookings → revenue. Search Visits tile shows Google clicks, impressions, CTR, position. "Not connected" notice when no key.
- **Overview** — landing pages table gains a Google clicks column.
- **Tested** against a fake Google API (`pre_http_request`) with a throwaway key: JWT signature/claims, token caching, upsert, fragment merge, pagination, 403 message, full 16-step backfill, property normalisation, legacy migration, templates render clean, endpoints 401 when logged out. **Not yet tested against the real Google account** — needs the client's service-account key and access to the property.
- **Known limit** — paths must match exactly between Google and the tracker (e.g. trailing slash); WordPress's canonical URLs make this the normal case.

### Phase 6: Polish and reporting ✅ (commit `5719eb8`)

- **Monthly Report** (`class-btbi-report.php`, `templates/report.php`, menu "Monthly Report", viewers allowed) — month picker (18 months), print / Save-as-PDF via browser with print CSS that hides WP chrome. One HTML builder with inline styles serves both the page and the email. Aggregates only — tested that no patient data appears.
- **Monthly email** — settings `report_enabled`, `report_recipients` (validated). Daily summary cron calls `BTBI_Report::maybe_send_monthly()`: sends last month's report on days 1–3 only, once per month (`btbi_report_last_sent`). "Email this report to me" / "to recipients" buttons (admins). Uses `wp_mail` (WP Mail SMTP on the live site).
- **Performance** — every Overview stats filter used `DATE(col) BETWEEN`, which cannot use an index; now `col >= from AND col < to+1`. New `sessions.started_at` index (DB version 4). 5-minute transient cache on Overview endpoints, invalidated by `BTBI_Stats::bump_cache()` after imports, attribution, price changes and Search Console syncs. Measured with 50k sessions / 3k bookings / 100k events: index range scan reads ~4.4k rows instead of ~48k; full Overview 0.4 s (30 days) / 1.3 s (12 months) uncached, ~0 ms cached. `daily_summary` is still populated but not read (not needed at this scale).
- **Input hardening** — `parse_dates()` now validates `Y-m-d` and swaps reversed ranges; `group` restricted to day/week/month.
- **Cron time-zone fix** — lifecycle (24 h / 30 d), daily summary and purge cutoffs used UTC while stored times are WordPress local time; now `wp_date()`.
- **Accessibility** — `scope="col"` on all table headers, aria-labels on date pickers / filters / search, charts `role="img"` with labels, pagination as `<nav>`, Logs tabs with `role="tab"` + `aria-selected`, visible focus rings, darker green (#15803d) and orange (#c2410c) KPI tiles for 4.5:1 contrast.
- **i18n** — `load_plugin_textdomain()` added (was missing). Plain-text dropdown options wrapped for translation. `languages/btbi.pot` (341 strings) and complete French `btbi-fr_FR.po/.mo`, verified to load. Text generated in JavaScript was translated later, in 1.1.0 (see below). The French should be reviewed by a native speaker.
- **Client guide** — `docs/CLIENT-GUIDE.md`: screens, roles, monthly routine, Search Console setup, privacy, FAQ.

### Live-site fixes and 1.1.0 ✅ (commits `ebeca9b`, `ca2bb56`)

Found by testing on the LocalWP clone of the real site (theme, Elementor, CookieYes and Doctena as on talpadent.lu):

- **Booking window tracking** — TalpaDent does not open Doctena in an Elementor popup. An Elementor Custom Code snippet ("Doctena Booking Calendar (sitewide)") adds a hidden `#dc-modal` holding the Doctena calendar iframe (`booking-app.doctena.com`). It opens on `#doctena-trigger` / `.doctena-trigger` or appointment-text buttons, by adding class `dc-open` and `aria-hidden="false"`. The tracker now watches the element in the new setting **Booking window selector** (default `#dc-modal`) with a MutationObserver and sends `popup_open` / `widget_interact` / `popup_close` for it. Elementor popups are still tracked.
- **CookieYes consent** — `getCkyConsent()` returns `{categories: {analytics}}`; the tracker read the wrong field, so consent was never detected. Fixed, and the tracker now listens for `cookieyes_consent_update`.
- **One visit ID per page** — without consent, the tracker created a new ID on every send, splitting one page into many visits. Now there is one ID per page view, adopted as the visit ID (sessionStorage) once consent is given.
- **Late consent** — `/collect` sets `sessions.consent = 1` when a visitor accepts cookies after the visit started.
- **Logs never written** — `BTBI_Logger` compared `SHOW TABLES` output case-sensitively. MySQL on Windows/macOS returns lowercase names, so every log was dropped when the table prefix had capitals. Now `strcasecmp`, checked once per request.
- **Screen detection in French** — `screens.js` picked the screen from the `<h1>` text, which breaks once translated. It now uses the `?page=` slug.
- **JavaScript translations** — `dashboard.js` and `screens.js` use `wp.i18n` (`__`, `sprintf`, with a fallback), loaded with `wp_set_script_translations()`. `btbi.pot` now has 395 strings, all translated in `btbi-fr_FR.po/.mo`. The JSON files `btbi-fr_FR-{md5}.json` are generated with `wp i18n make-json --no-purge`.
- **Version 1.1.0** — bumped so browsers and LiteSpeed Cache load the new assets.
- **Site bug (not the plugin)** — the location-tabs widget (ElementsKit simple tab) on the French homepages "Accueil" and "Page d'accueil" had CSS ID `doctena-trigger`, so clicking a clinic tab opened the booking window. Fixed in the local copy only; **must be fixed by hand on the live site** (Elementor → tabs widget → Advanced → remove CSS ID).

**Tested (LocalWP, 1.1.0):**
- All 10 admin screens in English and French: no PHP or console errors, all API calls 200, charts draw.
- Visitor journey with cookies accepted: one visit (pageview → appointment click → booking window open → interact → close → second page), source Google organic, consent and intent recorded.
- Visitor journey with cookies rejected: one anonymous visit per page.
- Doctena wizard filled to the patient-details step and **not submitted**.
- 24 backend checks: re-import duplicates, encryption, viewer masking, permissions, bot filter, report has no patient data, translations.
- Search Console against a fake Google API.

**Still unknown (needs the client / Doctena):** real export column names (importer reports unrecognised layouts and lists the columns it found), whether the export includes the booking-created date (without it, nothing can be matched to website visits), service prices, and whether Doctena offers a booking-complete callback (Route A, not built).

### Admin redesign, 1.2.0 ✅

- **New look on all 10 screens** — `admin.css` and every template rebuilt; works on desktop, tablet and phone. Settings are grouped into cards with a side menu (field names unchanged).
- **Shared `assets/js/core.js`** — date range (kept when changing screen), filters, charts, tooltips, "Show as table", paging, and an error banner with retry. `dashboard.js` and `screens.js` are built on it.
- **New charts on the lead and booking screens** — `GET /btbi/v1/leads/trend/{abandoned|recovered|lost|direct|bookings}`. The overview compares with the previous period (`?compare=1`).
- **Changed figures:**
  - Conversion rate and the funnel's "Confirmed booking" exclude Staff / Phone, so they are lower than in 1.1.0.
  - Channels with bookings but no visits (phone) now appear in "Channels in detail".
  - Abandoned includes visits still at "started booking" (under 24 hours).
  - Recovered revenue counts each booking once.
  - Charts and the daily CSV include days with no activity; dates use the site's timezone.
- **Exports** — the bookings CSV follows the filters on screen.
- **Print** — other plugins' notices are left out of the printed report.
- **French** — 431 strings, all translated.

**Tested (LocalWP, demo data since removed):** screen figures compared with direct SQL for all date presets, filters, groupings and exports; French admin and viewer; 1440, 1024 and 390 px; empty database; printed report; 24 backend checks; Search Console against a fake Google API. The tracker did not change, so the visitor journey was not repeated.

---

## File Structure (current)

```
brandiv-talpa-booking-insights.php    — Main plugin bootstrap
uninstall.php                         — Clean uninstall handler

includes/
  class-btbi-install.php              — Table creation, roles, cron scheduling
  class-btbi-source.php               — Traffic source classification (13 rules)
  class-btbi-logger.php               — Logging system with query/purge
  class-btbi-settings.php             — Plugin settings with sanitization
  class-btbi-sessions.php             — Session CRUD and fingerprint matching
  class-btbi-tracker.php              — Front-end enqueue + REST /collect endpoint
  class-btbi-stats.php                — Aggregate stats queries (Phase 2)
  class-btbi-leads.php                — Lead screen queries (Phase 3)
  class-btbi-cron.php                 — Scheduled tasks (lifecycle, summary, purge)
  class-btbi-admin.php                — Menus, enqueue, 25+ REST endpoints
  class-btbi-crypto.php               — AES-256-GCM encryption, hashing, masking (Phase 5)
  class-btbi-import.php               — Doctena CSV import, price list (Phase 5)
  class-btbi-bookings.php             — Booking-to-visit attribution (Phase 5)
  class-btbi-gsc.php                  — Search Console auth and sync (Phase 4)
  class-btbi-report.php               — Monthly report page and email (Phase 6)

assets/
  css/admin.css                       — All admin styles
  js/tracker.js                       — Front-end visitor tracker
  js/dashboard.js                     — Overview dashboard (Chart.js)
  js/screens.js                       — Lead screens + logs (REST-powered)
  js/chart.umd.js                     — Chart.js 4.4.7 UMD bundle

templates/
  overview.php                        — Dashboard with charts
  abandoned.php                       — Abandoned bookings screen
  recovered.php                       — Recovered bookings screen
  lost-leads.php                      — Lost leads screen
  google-search.php                   — Google search leads screen
  direct-leads.php                    — Direct leads screen
  all-bookings.php                    — All bookings list screen
  logs.php                            — System/tracking logs screen
  settings.php                        — Plugin settings form
  report.php                          — Monthly report screen

languages/
  btbi.pot                            — Translation template (395 strings)
  btbi-fr_FR.po / .mo                 — French (PHP strings)
  btbi-fr_FR-{md5}.json               — French for dashboard.js and screens.js

docs/
  PLAN.md                             — Full 6-phase plan
  TECH-SPEC.md                        — Database schemas, REST endpoints, tracker spec
  DASHBOARD.md                        — All 8 screen specs with KPI/table/chart details
  BOOKING-FLOW.md                     — Doctena iframe analysis
  SEARCH-CONSOLE.md                   — GSC service account setup, JWT auth, sync strategy
  OPEN-QUESTIONS.md                   — Blocking questions by phase
  CLIENT-GUIDE.md                     — Guide for TalpaDent staff
```

---

## Remaining work

**Go-live (Brandiv):**
- Install 1.2.0 on talpadent.lu (staging first if available). Check that **Settings → Booking window selector** is `#dc-modal`.
- Remove CSS ID `doctena-trigger` from the location-tabs widget on "Accueil" and "Page d'accueil" (see above).
- After installing, visit the site as a visitor, click "Make an Appointment" and check that the visit appears on the dashboard and under Logs.
- If the live cache layer caches REST responses, exclude `/wp-json/btbi/v1/collect`.

**Needed from TalpaDent:**
- A real Doctena Pro CSV export: column names, booking-created date, price, "how did you hear about us". Only fictional files have been imported so far.
- The Search Console service-account key added to the property, and the property type (`sc-domain:talpadent.lu` or `https://talpadent.lu/`). Only tested against a fake Google API.
- Service prices and the average booking value, for revenue and "estimated lost revenue".
- A decision on visitors who reject cookies: each page they view after the first is a new anonymous "Direct" visit, which inflates Direct.
- Add `?utm_source=gbp&utm_medium=organic` to the Google Business Profile website link.
- A native-speaker review of the French admin text.

**Optional later:**
- Phase 7: Google Ads spend and return on ad spend.
- Returning-patient detection, if the export has a patient ID.
- Whether phone clicks count as bookings.
- A Doctena booking-complete callback (Route A), if Doctena offers one.

**Local test environment notes:**
- LocalWP site `https://talpadent.local` (PHP 8.2, MySQL 8.4). WPML is deactivated, so `/fr/` URLs do not work locally; test with `/` and `/contact-us/`.
- Headless browsers send "HeadlessChrome", which the bot filter ignores by design. Use a normal Chrome user agent when testing the tracker.
- The test machine is slowed by antivirus scanning (pages take 12–40 s). This is not the plugin.

## Original phase briefs (kept for reference)

### Phase 4: Search Console Integration ✅ (original brief, kept for reference — see "Completed Phases" for what was built)

**Goal:** Pull Google Search Console data (clicks, impressions, CTR, position by date × page × query) and display it on the Google Search Leads screen.

**New file needed:** `includes/class-btbi-gsc.php`

**What to build:**

1. **JWT authentication** (no Google SDK):
   - Read the service account JSON key from `btbi_settings['gsc_key_json']` (already stored by Settings page)
   - Create a JWT with `iss` = client_email, `scope` = `https://www.googleapis.com/auth/webmasters.readonly`, `aud` = `https://oauth2.googleapis.com/token`
   - Sign with RS256 using the private_key from the JSON
   - Exchange JWT for access token via `POST https://oauth2.googleapis.com/token`
   - Cache the access token in a transient (expires in ~1 hour)
   - See `docs/SEARCH-CONSOLE.md` for full details

2. **Search Console API calls:**
   - Endpoint: `POST https://www.googleapis.com/webmasters/v3/sites/{property}/searchAnalytics/query`
   - Property URL from `btbi_settings['gsc_property']` (e.g. `sc-domain:talpadent.lu`)
   - Request body: `{ startDate, endDate, dimensions: ["date","page","query"], rowLimit: 25000 }`
   - Parse response rows into `btbi_gsc` table: day, page, query, clicks, impressions, position
   - Deduplicate using `row_hash` = md5(day + page + query)

3. **Daily sync cron** (already scheduled as `btbi_cron_gsc_sync`):
   - Sync the last 5 days of data daily (GSC data is delayed 2-3 days)
   - Log sync results to the sync log type
   - Handle API errors gracefully, log and retry next run

4. **Backfill button** in Settings:
   - Add a "Backfill 16 months" button to the Settings page
   - Fetches data month by month going back 16 months
   - Shows progress or runs via AJAX with status updates
   - Rate limit: respect GSC API quotas

5. **Update Google Search Leads screen:**
   - Add "Top Search Queries" table from `btbi_gsc`: query, clicks, impressions, CTR (clicks/impressions), avg position
   - Merge GSC clicks into the existing "Top Landing Pages" table (add GSC clicks + GSC impressions columns)
   - Add "Search Traffic Trend" line chart: GSC clicks vs plugin organic visits vs bookings over time
   - New REST endpoints needed: `/leads/search-queries`, `/leads/search-trend-gsc`
   - Update `screens.js` to load and render the new data sections

6. **Update Overview landing pages table:**
   - Merge GSC impressions/clicks into the existing landing pages data in `class-btbi-stats.php`

**Database:** The `btbi_gsc` table already exists (created in Phase 1):
```sql
CREATE TABLE btbi_gsc (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    day date NOT NULL,
    page varchar(255) NOT NULL,
    query varchar(255) DEFAULT '' NOT NULL,
    clicks smallint(5) unsigned DEFAULT 0 NOT NULL,
    impressions int(10) unsigned DEFAULT 0 NOT NULL,
    position decimal(5,1) DEFAULT 0.0 NOT NULL,
    row_hash char(32) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY row_hash (row_hash),
    KEY day_page (day, page)
);
```

**Cron hook:** Already registered as `btbi_cron_gsc_sync` (daily at 05:00), but the callback in `class-btbi-cron.php` currently does nothing — needs to call `BTBI_GSC::sync()`.

**Settings:** GSC key upload and property field already exist in the settings form (`templates/settings.php`) and are saved/sanitized by `class-btbi-settings.php`.

**Reference:** See `docs/SEARCH-CONSOLE.md` for the full JWT auth flow, API request format, and sync strategy.

---

### Phase 5: Doctena Bookings & All Bookings Screen ✅ (original brief, kept for reference — see "Completed Phases" for what was built)

**Goal:** Import real booking data from Doctena (CSV or API), match bookings to tracked sessions for channel attribution, and populate the All Bookings screen with real data.

**New files needed:** `includes/class-btbi-import.php`

**What to build:**

1. **Doctena CSV import:**
   - Add a CSV upload area to Settings page (a file input + "Import" button)
   - Parse CSV columns: date, patient name, email, phone, service, service category, practitioner, value, online/offline, "how did you hear about us"
   - **PII encryption:** Encrypt `customer_name`, `customer_email`, `customer_phone` with `openssl_encrypt` using a key derived from `wp_salt('auth')` before storing in `btbi_bookings`
   - Deduplicate by `external_id` (from Doctena appointment ID or generated hash)
   - Store `import_batch` identifier (timestamp or filename) for audit trail
   - Log import results: rows imported, skipped, errors → import log type

2. **Channel attribution matching** (match booking → session):
   - **Method 1 — Email match:** If the booking email matches a session that captured it (future: only if Doctena provides it)
   - **Method 2 — Time-window match:** Booking timestamp within 24h of a session with `booking_intent = 1` or `widget_interactions > 0`
   - **Method 3 — Manual attribution:** Admin can link a booking to a session from the UI
   - **Method 4 — Unmatched default:** Bookings with no session match default to channel_group = `staff_phone`, channel_sub = `staff_phone` (assumed phone/walk-in)
   - Store `attribution_method` on the booking: `email`, `time_window`, `manual`, `unmatched`
   - Store `session_id` FK when matched

3. **Service pricing lookup table:**
   - Add a UI section in Settings to manage `btbi_service_prices` table
   - Admin enters service name → default price in cents
   - Used as fallback when Doctena export has no value column
   - Already has a table: `btbi_service_prices` (service_name, default_value_cents)

4. **Update All Bookings screen:**
   - The template and REST endpoints already exist from Phase 3
   - They will work automatically once bookings are imported into `btbi_bookings`
   - The PII columns (customer_name, customer_email, customer_phone) are only returned when user has `btbi_manage` cap (already implemented in `class-btbi-leads.php`)

5. **Revenue roll-up:**
   - `class-btbi-stats.php` already queries `btbi_bookings` for KPIs and revenue — will work once data exists
   - The daily_summary cron already aggregates bookings + revenue by channel — will populate once data exists

6. **"Heard About Us" data:**
   - Already aggregated in `class-btbi-stats.php::heard_about_us()` from `btbi_bookings.heard_about_us`
   - Already displayed in the Overview dashboard chart
   - Will populate once Doctena imports include this field

7. **Import log:**
   - The logs screen already has an "Imports" tab (type = `import`)
   - Just call `BTBI_Logger::info('import', '...')` during import

**Database:** The `btbi_bookings` table already exists:
```sql
CREATE TABLE btbi_bookings (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    external_id varchar(100) DEFAULT '' NOT NULL,
    booked_at datetime NOT NULL,
    appointment_at datetime DEFAULT NULL,
    customer_name varchar(190) DEFAULT '' NOT NULL,     -- encrypted
    customer_email varchar(190) DEFAULT '' NOT NULL,     -- encrypted
    customer_phone varchar(50) DEFAULT '' NOT NULL,      -- encrypted
    service varchar(190) DEFAULT '' NOT NULL,
    service_category varchar(100) DEFAULT '' NOT NULL,
    practitioner varchar(100) DEFAULT '' NOT NULL,
    value_cents int(10) unsigned DEFAULT 0 NOT NULL,
    currency char(3) DEFAULT 'EUR' NOT NULL,
    channel_group varchar(20) DEFAULT '' NOT NULL,
    channel_sub varchar(40) DEFAULT '' NOT NULL,
    heard_about_us varchar(100) DEFAULT '' NOT NULL,
    session_id bigint(20) unsigned DEFAULT NULL,
    landing_path varchar(255) DEFAULT '' NOT NULL,
    attribution_method varchar(20) DEFAULT '' NOT NULL,
    source varchar(20) DEFAULT '' NOT NULL,
    import_batch varchar(50) DEFAULT '' NOT NULL,
    created_at datetime NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY external_id (external_id),
    KEY booked_at (booked_at),
    KEY channel_booked (channel_group, booked_at),
    KEY session_id (session_id)
);
```

**Open questions (must resolve before building):**
- Does Doctena support Route A (JS callback/postMessage)? Ask support@doctena.com
- Can the client export CSV from Doctena Pro? What columns are available?
- Does Doctena capture "how did you hear about us" and export it?
- What are the service prices at TalpaDent?

---

### Phase 6: Polish and Reporting ✅ (original brief, kept for reference — see "Completed Phases" for what was built)

**Goal:** Production-ready polish, reporting, performance, i18n.

**What to build:**

1. **Printable / PDF monthly report:**
   - A "Print Report" button on Overview that generates a clean print-friendly view
   - Or use a PHP PDF library (TCPDF or Dompdf) to generate a downloadable PDF
   - Include: KPI summary, revenue by channel, top landing pages, funnel, lost leads count

2. **Email scheduled report:**
   - Monthly email to admin/viewer with key metrics summary
   - Use `wp_mail()` with HTML template
   - Add settings: enable/disable, recipient emails, send day of month
   - Hook into the daily cron or add a monthly schedule

3. **Performance optimisation:**
   - The `btbi_daily_summary` table is already created and the cron to populate it exists
   - Update `class-btbi-stats.php` queries to read from daily_summary instead of raw sessions/bookings for period aggregations
   - Add database indexes if any slow queries are found
   - Consider caching heavy queries with transients (5-minute TTL)

4. **Accessibility audit:**
   - Ensure all tables have proper `<caption>`, `<th scope>` attributes
   - Check colour contrast on badges and KPI tiles
   - Add ARIA labels to date controls and filters
   - Keyboard navigation for tabs and pagination

5. **Internationalisation (i18n):**
   - All user-facing strings already use `__()` / `esc_html_e()` with text domain `btbi`
   - Create `languages/` directory
   - Generate `.pot` file: `wp i18n make-pot . languages/btbi.pot`
   - Translate to French: `languages/btbi-fr_FR.po` and `.mo`
   - The site's main languages are French and English

6. **Documentation:**
   - Write a client-facing guide: how to install, configure settings, read the dashboard, import bookings
   - In-plugin help tabs or a "Getting Started" notice on first activation

---

## Technical Reference (for the next developer)

### Key conventions
- **Plugin prefix:** `btbi_` for functions/options/tables, `BTBI_` for classes/constants
- **Table helper:** `btbi_table('sessions')` returns `{wp_prefix}btbi_sessions`
- **Settings:** `BTBI_Settings::get('key')` reads from `btbi_settings` option with defaults
- **Logging:** `BTBI_Logger::info('type', 'message')`, `::warning()`, `::error()`
- **REST base:** `btbi/v1/` — all admin endpoints require `btbi_view_stats` capability
- **JS:** No build tools, no npm. Vanilla JS with IIFE pattern. Chart.js bundled as UMD
- **CSS:** Single file `admin.css`, no preprocessor. BEM-ish naming: `.btbi-kpi`, `.btbi-badge--seo_organic`

### Admin page routing
- Each menu page slug maps to a template via `BTBI_Admin::load_template()`
- JS screen detection uses the `?page=` slug (e.g. `btbi-abandoned`), never translated text
- `dashboard.js` loads only on the overview page, `screens.js` loads on all other btbi pages

### Channel sub values used in badges
`seo_organic`, `maps`, `direct`, `direct_wom`, `direct_returning`, `staff_phone`, `paid_google`, `paid_microsoft`, `social`, `email`, `ai`, `referral`

### Lead status lifecycle
`visitor` → `intent` (popup + interact) → `abandoned` (24h no booking) → `recovered` (returns and books) or `lost` (30d no return)

### REST endpoints (full list)
**Phase 2 (overview):**
- `GET /stats/overview-quick` — quick counts (no date filter)
- `GET /stats/overview?from=&to=&compare=` — KPIs by channel group
- `GET /stats/trend?from=&to=&group=` — time series
- `GET /stats/funnel?from=&to=` — funnel steps
- `GET /stats/channels?from=&to=` — sub-channel breakdown
- `GET /stats/heard?from=&to=` — heard-about-us
- `GET /stats/heatmap?from=&to=` — weekday × hour
- `GET /stats/landing-pages?from=&to=` — landing page stats
- `GET /stats/conversion?from=&to=&group=` — conversion trend
- `GET /export/csv?from=&to=` — CSV download
- `GET /stats/recent-events?limit=` — raw events

**Phase 3 (leads):**
- `GET /leads/abandoned?from=&to=&channel=&status=&page=&per_page=`
- `GET /leads/abandoned-kpis?from=&to=`
- `GET /leads/recovered?from=&to=&page=&per_page=`
- `GET /leads/recovered-kpis?from=&to=`
- `GET /leads/lost?from=&to=&channel=&page=&per_page=`
- `GET /leads/lost-kpis?from=&to=`
- `GET /leads/search?from=&to=&page=&per_page=`
- `GET /leads/search-kpis?from=&to=`
- `GET /leads/search-pages?from=&to=`
- `GET /leads/direct?from=&to=&channel=&page=&per_page=`
- `GET /leads/direct-kpis?from=&to=`
- `GET /leads/direct-breakdown?from=&to=`
- `GET /leads/bookings?from=&to=&channel=&search=&page=&per_page=`
- `GET /leads/bookings-kpis?from=&to=`

**Other:**
- `GET /logs?type=&severity=&from=&to=&page=&per_page=`
- `POST /collect` — public tracker endpoint (no auth, rate limited)

### Security notes
- PII columns in bookings are encrypted with AES-256-GCM (`BTBI_Crypto`), key derived from `wp_salt('auth')`
- GSC key is stored encrypted in option `btbi_gsc_key` (autoload off) and never printed back in the UI (only `client_email` shown)
- Tracker strips query strings from paths (no personal data in URLs)
- Click-id presence only sent, never values
- PII in All Bookings is visible in full only to administrators; viewers get initials and `•••• 1234`, masked server-side
- Bot filtering: 30+ UA patterns checked before processing events
- Rate limiting: 10 events/minute per session ID via transient

### Open questions to resolve
See `docs/OPEN-QUESTIONS.md` and "Remaining work" above. The key blockers are the real Doctena export, Search Console access and service prices.
