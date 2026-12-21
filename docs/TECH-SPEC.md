# Technical spec

## Plugin layout (suggested)

```
brandiv-talpa-booking-insights/
  brandiv-talpa-booking-insights.php   bootstrap, constants, hooks
  uninstall.php                        drop tables/options (opt-in)
  includes/
    class-btbi-install.php             tables (dbDelta), roles, cron
    class-btbi-settings.php            options + sanitizing
    class-btbi-source.php              traffic source classification
    class-btbi-tracker.php             enqueue tracker.js, POST /collect
    class-btbi-stats.php               aggregate queries + admin REST
    class-btbi-gsc.php                 Search Console API client + sync
    class-btbi-import.php              Doctena CSV import (phase 4)
    class-btbi-admin.php               menus, dashboard, settings, CSV export
  assets/js/tracker.js                 front-end tracker (vanilla, < 5 KB)
  assets/js/dashboard.js               dashboard rendering (no CDN)
  assets/css/admin.css
```
Prefix everything `btbi_` / `BTBI_`. Requires WP 6.0+, PHP 7.4+.

## Database tables

**`{prefix}btbi_sessions`**: one row per visit
| column | type | notes |
|---|---|---|
| id | BIGINT PK | |
| session_key | CHAR(32) UNIQUE | random hex from browser |
| started_at, last_seen | DATETIME | site timezone |
| landing_path | VARCHAR(255) | path only, no query string |
| referrer_host | VARCHAR(190) | host only |
| source_type | VARCHAR(20) | organic, paid, maps, social, ai, email, referral, direct |
| source_name | VARCHAR(60) | Google, Bing, Facebook... |
| utm_source / utm_medium / utm_campaign | VARCHAR | |
| device | VARCHAR(10) | mobile / tablet / desktop |
| lang | VARCHAR(10) | site language (EN/FR/DE...) |
| consent | TINYINT | 1 if analytics consent given |
| pageviews, appt_clicks, popup_opens, widget_interactions | SMALLINT | denormalised counters for fast stats |
| popup_ms | INT | total time popup was open |

**`{prefix}btbi_events`**: one row per action
| column | type |
|---|---|
| id | BIGINT PK |
| session_key | CHAR(32) index |
| created_at | DATETIME |
| type | VARCHAR(30) (see events) |
| path | VARCHAR(255) |
| label | VARCHAR(190) (button text / link host) |
| value | INT (ms for popup_close) |

Index `(type, created_at)`.

**`{prefix}btbi_gsc`**: Search Console rows: `day, page, query, clicks, impressions, position`, unique hash of (day, page, query).

**`{prefix}btbi_bookings`** (phase 4): `booked_at, appointment_at, practitioner, reason, channel, external_id (unique)`. No patient names.

## Events

| type | when | value |
|---|---|---|
| pageview | each page load | |
| appt_click | click on element matching button text regex or selector | |
| popup_open | Elementor popup containing Doctena iframe shown | |
| widget_interact | first focus into the Doctena iframe per popup open | |
| popup_close | popup hidden or page unload while open | ms open |
| booking_outbound | click on link to doctena.* | |
| phone_click / email_click | tel: / mailto: links | |
| booking_complete | phase 4, only if Doctena provides a signal | |

## Front-end tracker (tracker.js)
- Config via `wp_localize_script`: endpoint, button text regex, button selector, booking hosts, consent mode.
- Send with `navigator.sendBeacon(endpoint, JSON)` as `text/plain` (no preflight, survives navigation). Fallback `fetch(..., {keepalive:true})`.
- Payload: `{ sid, consent, ctx: {ref, landing, utm_*, gclid:bool, msclkid:bool, fbclid:bool, device, lang}, events: [{t, p, l, v}] }`. Send click-id *presence* only, never the values.
- Elementor hooks: `jQuery(document).on('elementor/popup/show', (e, id) => ...)` and `'elementor/popup/hide'`. Check the popup (`#elementor-popup-modal-{id}`) contains an iframe whose src host is in booking hosts.
- Widget interaction: on `window` `blur`, `setTimeout(0)` then check `document.activeElement` is the Doctena iframe.
- On `pagehide` while popup open, send `popup_close` with elapsed ms.
- Default button text regex: `appointment|rendez-vous|termin|afspraak|prendre rdv|book` (site is multilingual).

## Consent
Site is in Luxembourg (GDPR + ePrivacy). Two modes in settings:
- **consent (default):** with analytics consent, the session id is kept in `sessionStorage` so pages link into a journey. Without consent, a fresh id per page load (no storage), giving anonymous counts only.
- **always:** sessionStorage id always (no cookies). Only if the client's legal basis allows it.

Consent detection should support: CookieYes (`getCkyConsent()`, `cookieyes_consent_update` event), Complianz (`cmplz_has_consent('statistics')`), Cookiebot (`Cookiebot.consent.statistics`) and the WP Consent API (`wp_has_consent('statistics')`). Confirm which banner plugin the site uses.

## Collect endpoint
`POST /wp-json/btbi/v1/collect`, public (`permission_callback => __return_true`; no nonce because of page caching).
- Reject bots by user agent, invalid `sid` (must be 32 hex), unknown event types; max 25 events per request.
- First request for a sid inserts the session and classifies the source; later requests update counters and `last_seen`.
- Store paths only (strip query strings) so no personal data from URLs.
- Consider simple rate limiting per IP via transient.

## Source classification (server side)
Order of rules:
1. `gclid` → paid / Google Ads; `msclkid` → paid / Microsoft Ads
2. `utm_medium` in cpc/ppc/paid/display → paid; email/newsletter → email; social → social; `fbclid` → social
3. `utm_medium=organic` → organic / utm_source
4. `utm_source` gmb/gbp → maps / Google Business Profile (recommend tagging the GBP website link with `?utm_source=gbp&utm_medium=organic`)
5. No referrer or own host → direct
6. `maps.google.*` → maps
7. Search engine hosts (google, bing, yahoo, duckduckgo, ecosia, qwant, yandex, baidu, brave, startpage) → organic, excluding mail/docs/drive/accounts.google
8. AI hosts (chatgpt, openai, perplexity, gemini, copilot, claude.ai) → ai
9. Social hosts → social
10. Anything else → referral (host)

## Admin REST
`GET /wp-json/btbi/v1/stats?from=YYYY-MM-DD&to=YYYY-MM-DD&group=day|week|month`, capability `btbi_view_stats`, nonce `wp_rest`.

## Housekeeping
- Daily cron `btbi_daily`: purge data older than retention (default 25 months), sync Search Console.
- Exclude logged-in editors/admins from tracking (setting).
- Uninstall: drop tables and options only if "delete data on uninstall" is ticked.
