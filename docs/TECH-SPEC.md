# Technical spec

## Plugin layout

```
brandiv-talpa-booking-insights/
  brandiv-talpa-booking-insights.php   bootstrap, constants, hooks
  uninstall.php                        drop tables/options (opt-in)
  includes/
    class-btbi-install.php             tables (dbDelta), roles, cron, upgrades
    class-btbi-settings.php            options page, sanitizing, service pricing
    class-btbi-source.php              traffic source classification engine
    class-btbi-tracker.php             enqueue tracker.js, POST /collect endpoint
    class-btbi-sessions.php            session management, fingerprinting
    class-btbi-stats.php               aggregate queries for overview + admin REST
    class-btbi-charts.php              chart data formatters (trend, funnel, heatmap)
    class-btbi-leads.php               abandoned / recovered / lost lead lifecycle
    class-btbi-bookings.php            booking management, channel attribution
    class-btbi-gsc.php                 Search Console API client + sync
    class-btbi-import.php              Doctena CSV import + validation
    class-btbi-export.php              CSV / PDF export
    class-btbi-logger.php              logging system (tracking, import, sync, system)
    class-btbi-admin.php               menus, screen routing, enqueue assets
    class-btbi-cron.php                scheduled tasks (retention, lead lifecycle, GSC sync)
  assets/
    js/tracker.js                      front-end tracker (vanilla, < 5 KB)
    js/dashboard.js                    overview charts + interactions (Chart.js bundled)
    js/screens.js                      shared table/filter/export logic for all screens
    css/admin.css                      all admin styles
  templates/
    overview.php                       Overview screen
    abandoned.php                      Abandoned Bookings screen
    recovered.php                      Recovered Bookings screen
    lost-leads.php                     Lost Leads screen
    google-search.php                  Google Search Leads screen
    direct-leads.php                   Direct Leads screen
    all-bookings.php                   All Bookings screen
    logs.php                           Logs screen
    settings.php                       Settings page
```

Prefix everything `btbi_` / `BTBI_`. Requires WP 6.0+, PHP 7.4+.

## Database tables

### `{prefix}btbi_sessions` — one row per visit

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| session_key | CHAR(32) UNIQUE | random hex from browser |
| fingerprint | VARCHAR(64) | hashed browser fingerprint for cross-session matching |
| started_at | DATETIME | site timezone |
| last_seen | DATETIME | updated on each event |
| landing_path | VARCHAR(255) | path only, no query string |
| referrer_host | VARCHAR(190) | host only |
| source_type | VARCHAR(20) | organic, paid, maps, social, ai, email, referral, direct |
| source_name | VARCHAR(60) | Google, Bing, Facebook, etc. |
| channel_group | VARCHAR(20) | seo_maps, direct, staff_phone, other |
| channel_sub | VARCHAR(40) | seo_organic, maps, direct, direct_wom, direct_returning, paid_google, social, etc. |
| utm_source | VARCHAR(190) | |
| utm_medium | VARCHAR(190) | |
| utm_campaign | VARCHAR(190) | |
| device | VARCHAR(10) | mobile / tablet / desktop |
| lang | VARCHAR(10) | site language |
| consent | TINYINT(1) | 1 if analytics consent given |
| pageviews | SMALLINT UNSIGNED DEFAULT 0 | denormalised counter |
| appt_clicks | SMALLINT UNSIGNED DEFAULT 0 | |
| popup_opens | SMALLINT UNSIGNED DEFAULT 0 | |
| widget_interactions | SMALLINT UNSIGNED DEFAULT 0 | |
| popup_ms | INT UNSIGNED DEFAULT 0 | total time popup was open |
| booking_intent | TINYINT(1) DEFAULT 0 | 1 if popup_open + widget_interact |
| lead_status | VARCHAR(20) DEFAULT 'visitor' | visitor, intent, abandoned, recovered, lost, converted |
| lead_status_at | DATETIME | when status last changed |

Indexes: `(source_type, started_at)`, `(channel_group, started_at)`, `(lead_status, started_at)`, `(fingerprint)`, `(landing_path, started_at)`.

### `{prefix}btbi_events` — one row per action

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| session_key | CHAR(32) | INDEX |
| created_at | DATETIME | |
| type | VARCHAR(30) | see event types below |
| path | VARCHAR(255) | |
| label | VARCHAR(190) | button text, link host, etc. |
| value | INT | ms for popup_close, cents for booking |

Index: `(type, created_at)`, `(session_key, created_at)`.

### `{prefix}btbi_bookings` — confirmed bookings (from Doctena import or tracking)

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| external_id | VARCHAR(100) UNIQUE | Doctena appointment ID, for dedup |
| booked_at | DATETIME | when the booking was made |
| appointment_at | DATETIME | when the appointment is scheduled |
| customer_name | VARCHAR(190) | from Doctena import (encrypted at rest) |
| customer_email | VARCHAR(190) | encrypted at rest |
| customer_phone | VARCHAR(50) | encrypted at rest |
| service | VARCHAR(190) | e.g. "Nouveau patient (Adulte)" |
| service_category | VARCHAR(100) | e.g. "Consultation" |
| practitioner | VARCHAR(100) | Dr. name |
| value_cents | INT UNSIGNED DEFAULT 0 | booking value in EUR cents |
| currency | CHAR(3) DEFAULT 'EUR' | |
| channel_group | VARCHAR(20) | attributed: seo_maps, direct, staff_phone, other |
| channel_sub | VARCHAR(40) | attributed sub-channel |
| heard_about_us | VARCHAR(100) | patient self-report from Doctena form |
| session_id | BIGINT UNSIGNED | FK to btbi_sessions.id (nullable) |
| landing_path | VARCHAR(255) | from matched session |
| attribution_method | VARCHAR(20) | auto_time, auto_email, manual, unmatched |
| source | VARCHAR(20) | online, phone, walkin, import |
| import_batch | VARCHAR(50) | which CSV import added this row |
| created_at | DATETIME | row creation |

Indexes: `(booked_at)`, `(channel_group, booked_at)`, `(session_id)`, `(customer_email)`.

PII columns (customer_name, customer_email, customer_phone) encrypted with `openssl_encrypt` using a key derived from `wp_salt('auth')`. Never displayed in logs or exports without explicit admin action.

### `{prefix}btbi_gsc` — Search Console data

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| day | DATE | |
| page | VARCHAR(255) | full URL |
| query | VARCHAR(255) | search query (nullable for page-only rows) |
| clicks | SMALLINT UNSIGNED | |
| impressions | INT UNSIGNED | |
| position | DECIMAL(5,1) | average position |
| row_hash | CHAR(32) UNIQUE | MD5 of day+page+query for upsert |

Index: `(day, page)`.

### `{prefix}btbi_service_prices` — service pricing lookup

| Column | Type | Notes |
|---|---|---|
| id | INT UNSIGNED AUTO_INCREMENT PK | |
| service_name | VARCHAR(190) UNIQUE | must match Doctena service name exactly |
| default_value_cents | INT UNSIGNED | |

### `{prefix}btbi_daily_summary` — pre-aggregated daily stats

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| day | DATE | |
| channel_group | VARCHAR(20) | |
| channel_sub | VARCHAR(40) | |
| visits | INT UNSIGNED DEFAULT 0 | |
| pageviews | INT UNSIGNED DEFAULT 0 | |
| appt_clicks | INT UNSIGNED DEFAULT 0 | |
| popup_opens | INT UNSIGNED DEFAULT 0 | |
| widget_interactions | INT UNSIGNED DEFAULT 0 | |
| bookings | INT UNSIGNED DEFAULT 0 | |
| revenue_cents | BIGINT UNSIGNED DEFAULT 0 | |
| abandoned | INT UNSIGNED DEFAULT 0 | |
| recovered | INT UNSIGNED DEFAULT 0 | |
| lost | INT UNSIGNED DEFAULT 0 | |

Unique: `(day, channel_group, channel_sub)`. Rebuilt nightly by cron; Overview reads this table, not raw sessions.

### `{prefix}btbi_logs` — system/activity logs

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED AUTO_INCREMENT PK | |
| created_at | DATETIME | |
| type | VARCHAR(20) | tracking, import, sync, system |
| severity | VARCHAR(10) | info, warning, error |
| message | TEXT | |
| context | TEXT | JSON blob with extra data |

Index: `(type, created_at)`. Auto-purge > 90 days.

## Event types

| Type | When | Label | Value |
|---|---|---|---|
| pageview | each page load | | |
| appt_click | click on appointment button | button text | |
| popup_open | Elementor popup with Doctena iframe shown | popup ID | |
| widget_interact | first focus into Doctena iframe per popup open | | |
| popup_close | popup hidden or pagehide while open | | ms open |
| booking_outbound | click on link to doctena.* | link URL | |
| phone_click | click on tel: link | phone number | |
| email_click | click on mailto: link | email address | |
| booking_complete | Doctena callback (phase 5) or import match | | value cents |

## Front-end tracker (tracker.js)

Same as before (see [BOOKING-FLOW.md](BOOKING-FLOW.md) for what can be tracked):

- Config via `wp_localize_script`: endpoint, button text regex, button selector, booking hosts, consent mode
- Send with `navigator.sendBeacon(endpoint, JSON)` as `text/plain`. Fallback `fetch(..., {keepalive:true})`
- Payload: `{ sid, fp, consent, ctx: {ref, landing, utm_*, gclid:bool, msclkid:bool, fbclid:bool, device, lang}, events: [{t, p, l, v}] }`
- `fp` = lightweight browser fingerprint (screen size + timezone + language + platform, hashed) for cross-session matching. No canvas/WebGL fingerprinting.
- Elementor hooks: `jQuery(document).on('elementor/popup/show')` and `'elementor/popup/hide'`
- Widget interaction: `window` `blur` → check `document.activeElement` is Doctena iframe
- Default button text regex: `appointment|rendez-vous|termin|afspraak|prendre rdv|book`

## Consent

Luxembourg (GDPR + ePrivacy). Two modes:

- **consent (default):** with analytics consent → `sessionStorage` session ID + fingerprint for journey linking. Without consent → fresh ID per page load, no fingerprint, anonymous counts only.
- **always:** sessionStorage ID + fingerprint always (no cookies). Only if legal basis allows.

Detection: CookieYes (`getCkyConsent()`), Complianz (`cmplz_has_consent('statistics')`), Cookiebot (`Cookiebot.consent.statistics`), WP Consent API (`wp_has_consent('statistics')`).

## Source classification

Priority order:
1. `gclid` → paid / Google Ads → group: other
2. `msclkid` → paid / Microsoft Ads → group: other
3. `utm_medium` in cpc/ppc/paid/display → paid → group: other
4. `utm_medium` = email/newsletter → email → group: other
5. `utm_medium` = social + `fbclid` → social → group: other
6. `utm_medium` = organic → organic / utm_source → group: seo_maps
7. `utm_source` = gmb/gbp → maps / Google Business Profile → group: seo_maps
8. No referrer or own host → direct → group: direct
9. `maps.google.*` referrer → maps → group: seo_maps
10. Search engine hosts → organic → group: seo_maps
11. AI hosts (chatgpt, perplexity, gemini, copilot, claude.ai) → ai → group: other
12. Social hosts → social → group: other
13. Anything else → referral → group: other

## Channel attribution (booking ↔ session matching)

When a booking is imported or recorded, match it to a session:

1. **Email match:** if import has email, find the most recent session within 7 days where the same email was captured (from a form submission event, if tracked) → `auto_email`
2. **Time-window match:** find sessions with `booking_intent = 1` within 24h before `booked_at` → `auto_time`. If multiple, pick the one with the longest `popup_ms`.
3. **Manual:** admin assigns a session via the UI → `manual`
4. **Unmatched:** no session found → `channel_group = staff_phone`, `channel_sub = staff_phone`, `attribution_method = unmatched`

## Lead lifecycle

```
visitor → (popup_open + widget_interact) → intent
intent → (no booking within 24h) → abandoned
abandoned → (same fingerprint returns + books) → recovered
abandoned → (30 days, no return) → lost
intent → (booking_complete or matched import) → converted
```

Cron job (`btbi_lead_lifecycle`) runs every 6 hours:
- Sessions with `booking_intent = 1` and `lead_status = intent` and `last_seen < now - 24h` → abandoned
- Sessions with `lead_status = abandoned` and `lead_status_at < now - 30d` → lost

Recovery detection: when a new session's `fingerprint` matches an `abandoned` session and the new session gets `booking_intent`, link them. If a booking completes, mark the original as `recovered`.

## Admin REST endpoints

All require capability `btbi_view_stats`, nonce via `wp_rest`.

| Endpoint | Returns |
|---|---|
| `GET /btbi/v1/overview?from=&to=&group=&compare=` | KPI tiles, all chart data |
| `GET /btbi/v1/channels?from=&to=` | Channel breakdown with counts + revenue |
| `GET /btbi/v1/funnel?from=&to=` | Funnel step counts |
| `GET /btbi/v1/abandoned?from=&to=&page=&per_page=` | Abandoned sessions list |
| `GET /btbi/v1/recovered?from=&to=&page=&per_page=` | Recovered bookings list |
| `GET /btbi/v1/lost?from=&to=&page=&per_page=` | Lost leads list |
| `GET /btbi/v1/leads/search?from=&to=&channel=&page=` | Google Search leads |
| `GET /btbi/v1/leads/direct?from=&to=&channel=&page=` | Direct leads |
| `GET /btbi/v1/bookings?from=&to=&channel=&search=&page=&per_page=` | All bookings list |
| `GET /btbi/v1/logs?type=&severity=&from=&to=&page=` | Logs |
| `GET /btbi/v1/gsc/queries?from=&to=&page=` | Top search queries |
| `GET /btbi/v1/gsc/pages?from=&to=&page=` | Top pages from GSC |
| `POST /btbi/v1/collect` | Public, tracking endpoint |
| `POST /btbi/v1/import` | Doctena CSV import (admin only) |
| `POST /btbi/v1/bookings/{id}/attribute` | Manual channel attribution (admin only) |
| `POST /btbi/v1/gsc/backfill` | Trigger GSC backfill (admin only) |

## Collect endpoint

`POST /wp-json/btbi/v1/collect`, public (`permission_callback => __return_true`).

- Reject bots by user agent, invalid `sid` (must be 32 hex), unknown event types, max 25 events per request
- First request for a sid: insert session, classify source, set channel_group/channel_sub
- Later requests: update counters, `last_seen`, set `booking_intent` if popup_open + widget_interact
- Strip query strings from paths (no PII in URLs)
- Rate limiting: max 10 requests per sid per minute via transient

## Cron jobs

| Hook | Frequency | Does |
|---|---|---|
| `btbi_lead_lifecycle` | Every 6 hours | Move intent → abandoned (24h), abandoned → lost (30d) |
| `btbi_daily_summary` | Daily at 03:00 | Rebuild yesterday's summary row |
| `btbi_gsc_sync` | Daily at 05:00 | Sync last 5 days of Search Console data |
| `btbi_purge` | Daily at 04:00 | Delete sessions/events older than retention, logs older than 90d |

## Charts

Chart.js 4.x, bundled in `dashboard.js` (no CDN). Responsive, dark-mode ready via `prefers-color-scheme`.

| Chart | Type | Data source |
|---|---|---|
| Revenue trend | Stacked bar | daily_summary (revenue_cents by channel_group) |
| Bookings trend | Line (multi-series) | daily_summary (bookings by channel_group) |
| Funnel | Horizontal bar / funnel | overview endpoint (visits → clicks → popups → interactions → bookings) |
| Conversion rate | Line | daily_summary (bookings / visits) |
| Heatmap | Matrix (plugin) | events (appt_click by weekday × hour) |
| Channels detail | Horizontal bar | daily_summary (bookings + revenue by channel_sub) |
| Heard about us | Horizontal bar | bookings (heard_about_us aggregation) |
| Search trend | Line | gsc (clicks) vs daily_summary (organic visits, bookings) |

## Housekeeping

- Daily cron purges data older than retention (default 25 months)
- Logs auto-purge at 90 days
- Exclude logged-in editors/admins from tracking (setting)
- Uninstall: drop all tables and options only if "delete data on uninstall" is ticked
- PII from Doctena imports encrypted at rest; export requires admin role
