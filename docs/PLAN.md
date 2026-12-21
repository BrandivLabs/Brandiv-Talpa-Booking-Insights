# Brandiv Talpa Booking Insights — Plan

## Goal

A WordPress plugin that gives TalpaDent Clinic (talpadent.lu) full visibility into how website visitors become bookings, which channels drive revenue, and where leads are lost — all inside WP Admin.

The reference is a Brandiv booking-analytics dashboard (see screenshots) that shows revenue by channel, channel breakdown, "how did you hear about us" data, and a searchable booking list with customer, service, value, channel, landing page and source attribution.

## What we already have

- WordPress site built with Elementor: talpadent.lu
- Booking handled by **Doctena** in an Elementor popup (iframe), see [BOOKING-FLOW.md](BOOKING-FLOW.md)
- Google Tag Manager (`GTM-5DBCK4BX`) and Google Site Kit installed
- Google Search Console access
- Cookie banner on the site (GDPR, Luxembourg)

## Product: 8 screens

The plugin adds a top-level WP Admin menu: **Booking Insights**, with these sub-pages:

### 1. Overview (home)

The main dashboard. Date range filter (Today / 7d / 30d / This month / Last month / 90d / This year / Custom) and Compare toggle.

**KPI tiles** (top row, colour-coded like the reference):
| Tile | Colour | Shows |
|---|---|---|
| SEO & Maps | Blue (highlighted) | Revenue + booking count from organic search and Google Maps |
| Direct | Dark/grey | Revenue + count from direct visits, word of mouth, returning |
| Staff / Phone | Orange | Revenue + count from phone calls and staff-entered bookings |
| Other | Purple | Revenue + count from social, campaigns, other |

**Charts section:**
- **Revenue trend** — line/bar chart: total revenue per day/week/month, stacked or split by channel group
- **Bookings trend** — line chart: bookings per day/week/month by channel
- **Funnel** — Visit → Clicked appointment → Popup opened → Started booking → Confirmed booking, with drop-off % at each step
- **Conversion rate over time** — line chart: (confirmed bookings / visits) %
- **Bookings by day-of-week × hour** — calendar heatmap
- **Top landing pages** — table: page, visits, organic visits, appointment clicks, bookings, revenue, conversion rate

**Channels in detail** (card, like reference):
- Horizontal bar chart: each sub-channel (Staff/phone, Direct, SEO Organic, Direct - word of mouth, Other Campaign, Direct - returning, Social, AI, Maps, Paid, Email, Referral) with booking count and revenue

**What customers told us** (card, like reference):
- Horizontal bar chart from the "How did you hear about us?" field on bookings: Internet Search, Family/Friend referral, Social Media, Other, etc. with count and revenue

### 2. Abandoned Bookings

Visitors who started the booking process but did not complete it.

**Definition:** A session that reached `popup_open` + `widget_interact` (started using Doctena) but has no matching `booking_complete` within 24 hours.

**Table columns:** Date, Visitor ID (anonymised), Source/Channel, Landing page, Pages visited, Time in popup, Last seen, Status (Abandoned / Recovered / Lost)

**KPI tiles:** Total abandoned (period), Recovery rate %, Avg time in popup before abandoning, Top abandoning page

**Actions:**
- Mark as "contacted" (manual)
- Filter by channel, date, status

### 3. Recovered Bookings

Abandoned visitors who came back and completed a booking.

**Definition:** A visitor (matched by session fingerprint or cookie) who was previously marked Abandoned and later has a `booking_complete` event, or whose details appear in a Doctena import within 7 days.

**Table columns:** Original visit date, Recovery date, Days to recover, Source (original), Source (return), Service, Value, Landing page (original), Landing page (return)

**KPI tiles:** Recovered count, Recovered revenue, Avg days to recover, Recovery rate %

### 4. Lost Leads

Visitors who showed booking intent but never converted and did not return within 30 days.

**Definition:** Abandoned sessions older than 30 days with no recovery.

**Table columns:** Date, Source/Channel, Landing page, Pages visited, Time in popup, Engagement score (pageviews + time + interactions)

**KPI tiles:** Lost leads count, Estimated lost revenue (avg booking value × lost count), Top losing channel, Top losing landing page

**Filters:** Channel, date range, landing page, engagement score threshold

### 5. Google Search Leads

All traffic and conversions from organic search engines.

**KPI tiles:** Search visits, Search bookings, Search revenue, Conversion rate, vs previous period %

**Sections:**
- **Top search queries** (from Search Console): query, clicks, impressions, CTR, avg position
- **Top landing pages** (from Search Console + plugin data): page, GSC clicks, GSC impressions, plugin visits, appointment clicks, bookings, revenue, conversion rate
- **Search traffic trend** — line chart: GSC clicks vs plugin organic visits vs bookings over time
- **Bookings from search** — table: date, customer (if from import), service, value, landing page, matched query (if available)

### 6. Direct Leads

All traffic and conversions from direct visits (no referrer, word of mouth, returning customers, typed URL).

**KPI tiles:** Direct visits, Direct bookings, Direct revenue, Conversion rate

**Sub-channels:** Direct (typed/bookmarked), Direct - word of mouth, Direct - returning customer

**Table:** Same as Google Search Leads but for direct channel

### 7. All Bookings

The full booking list, like the reference screenshot.

**Search bar:** name, email, phone, service, source
**Filters:** Channel dropdown (All channels), per-page count (25/50/100), Export CSV

**Table columns:**
| Column | Source |
|---|---|
| Booked (date + time) | Doctena import or booking_complete event |
| Customer (name, email, phone) | Doctena import (not stored from tracking — no PII in sessions) |
| Service (+ sub-type) | Doctena import |
| Practitioner | Doctena import |
| Value (EUR) | Doctena import or manual entry |
| Channel | Attributed from matched session (SEO, Direct, Staff/phone, Social, Other Campaign, etc.) |
| Heard About Us | Doctena import field or manual |
| Landing Page | Matched session's landing path |

**Channel attribution logic:** Match a Doctena booking to a website session by:
1. Email/phone match against a session that captured it (only if Doctena provides it and consent allows)
2. Time-window match: booking timestamp within 24h of a session with `widget_interact`
3. Manual attribution by admin
4. Unmatched bookings default to "Staff / phone booking" (assumed phone/walk-in)

**Colour-coded channel badges** (like reference): green for SEO, dark for Direct, orange for Staff/phone, purple for Other Campaign, etc.

### 8. Logs

Activity and system log for debugging and audit.

**Sections:**
- **Tracking log:** recent raw events received (last 500), with session key, event type, path, timestamp, IP country (not full IP)
- **Import log:** Doctena CSV imports — date, file name, rows imported, rows skipped, errors
- **Sync log:** Search Console sync history — date, rows synced, date range covered, errors
- **System log:** plugin activation, cron runs, settings changes, errors

**Filters:** Log type, date range, severity (info/warning/error)
**Auto-purge:** logs older than 90 days

## Settings page

Separate from the 8 screens, accessible only to administrators (not Viewers).

| Setting | Default | Notes |
|---|---|---|
| Consent mode | consent | consent (session per consent) or always (session always) |
| Button text regex | `appointment\|rendez-vous\|termin\|afspraak\|prendre rdv\|book` | Multilingual |
| Button CSS selector | (empty) | Additional selectors |
| Booking hosts | `doctena.com,doctena.lu` | For outbound link detection |
| Exclude logged-in admins | Yes | |
| Data retention | 25 months | Auto-purge older sessions/events |
| Log retention | 90 days | |
| Default booking value | 0 EUR | Used when Doctena import has no value |
| Average booking value | 80 EUR | For "estimated lost revenue" calculation |
| Search Console key | (upload JSON) | Service account key file |
| Search Console property | (text) | `sc-domain:talpadent.lu` or URL prefix |
| Doctena CSV import | (upload area) | Phase 4 |
| Delete data on uninstall | No | |

## Roles

| Role | Sees | Cannot |
|---|---|---|
| Administrator | Everything | — |
| Booking Insights Viewer | All 8 screens (read-only) | Settings, import, delete, other admin menus |

## Revenue model

Revenue per booking comes from:
1. **Doctena CSV import** — the `value` column per appointment
2. **Manual entry** — admin can set value on individual bookings
3. **Default value** — settings fallback when no value is provided
4. **Service-based pricing** — optional lookup table: service name → default price (admin configurable)

Revenue on the Overview tiles is the sum of booking values attributed to each channel for the selected period.

## Channel taxonomy

Channels are grouped into 4 top-level groups (matching the KPI tiles) with sub-channels:

| Group | Sub-channels |
|---|---|
| **SEO & Maps** | SEO (Organic Search), Maps (Google Business Profile) |
| **Direct** | Direct, Direct - word of mouth, Direct - returning customer |
| **Staff / Phone** | Staff / phone booking (manual/unmatched) |
| **Other** | Paid (Google Ads, Microsoft Ads), Social, Other Campaign, AI, Email, Referral |

Sub-channel classification uses the source-classification rules from [TECH-SPEC.md](TECH-SPEC.md). "How did you hear about us?" is a separate dimension from channel (channel = how they arrived on the website; heard-about-us = what the patient self-reports on the Doctena form).

## Phases

### Phase 1: Tracking core

- Plugin skeleton, activation, tables, roles, settings page
- Front-end tracker (vanilla JS, < 5 KB): visits, events, Elementor popup hooks
- REST endpoint `/btbi/v1/collect`
- Source classification engine
- Cookie consent detection
- Bot filtering, admin exclusion, rate limiting, data retention cron
- Logs screen (tracking log + system log)

**Done when:** visiting the site from Google and opening the booking popup produces one session with source "SEO (Organic Search)" and matching events in the database. Logs screen shows the raw events.

### Phase 2: Dashboard and Overview

- Overview page: KPI tiles, all charts (revenue trend, bookings trend, funnel, conversion rate, heatmap, landing pages, channels detail, heard-about-us)
- Chart library: Chart.js (no CDN, bundled, < 60 KB gzipped)
- Date range picker, grouping, source filter, compare toggle
- Admin REST endpoints for aggregated stats
- CSV export
- Viewer role and capability check

**Done when:** a Viewer user logs in, sees only Booking Insights, the Overview numbers match the raw tables, and CSV exports correctly.

### Phase 3: Lead tracking screens

- Abandoned Bookings screen: detection logic (popup + interact, no booking within 24h), status lifecycle (Abandoned → Recovered / Lost)
- Recovered Bookings screen: matching logic, recovery attribution
- Lost Leads screen: 30-day expiry from abandoned, estimated revenue
- Google Search Leads screen: source-filtered view of organic traffic + bookings
- Direct Leads screen: source-filtered view of direct traffic + bookings
- Daily cron: re-evaluate abandoned → lost (older than 30 days)

**Done when:** an abandoned session appears on the Abandoned screen within 24h, and if the same visitor returns and books, it moves to Recovered.

### Phase 4: Search Console integration

- Service-account auth (JWT, no Google SDK)
- Daily sync of clicks/impressions/CTR/position by date × page × query
- Backfill button (last 16 months)
- Google Search Leads screen: top queries, top pages, search clicks vs bookings per landing page
- Overview: search data merged into landing pages table

**Done when:** synced data matches Search Console UI for the same range, and Google Search Leads page shows query data alongside booking conversions.

### Phase 5: Doctena bookings and All Bookings screen

- **Route A:** Ask Doctena support for widget JS callback / postMessage / redirect. If available, capture `booking_complete` with appointment details.
- **Route B:** Doctena CSV import — upload in Settings, parse columns (date, patient name, email, phone, service, practitioner, value, online/offline), deduplicate by external ID.
- All Bookings screen: full table with search, channel filter, per-page, Export CSV, colour-coded channel badges
- Channel attribution matching (session ↔ booking by time window, email, or manual)
- Revenue calculation and roll-up to Overview KPI tiles
- "Heard About Us" aggregation from import data
- Import log in Logs screen
- Service-based pricing lookup table in Settings

**Done when:** imported bookings appear in All Bookings with correct channel attribution, and Overview KPI tiles show accurate revenue by channel group.

### Phase 6: Polish and reporting

- Printable / PDF monthly report view
- Email scheduled report (monthly summary to admin/viewer)
- Performance optimisation: pre-aggregated daily summary table, indexed queries
- Accessibility audit
- Internationalisation (English + French, the site's main languages)
- Documentation for the client

**Done when:** monthly PDF matches the Overview for the same period, and the plugin handles 50k+ sessions without slow queries.

## Out of scope

- Tracking inside the Doctena iframe (cross-origin, technically impossible without Doctena cooperation)
- Per-visitor search keywords (Google does not pass them; available only per page via Search Console)
- Storing patient personal data from website tracking (PII only from Doctena imports, stored encrypted)
- Native mobile app
- Real-time live visitor view
- A/B testing
- Google Ads spend import (could be Phase 7)

## Open questions

See [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md) for the full list. Key blockers:

- **Doctena tracking support** — determines whether Phase 5 uses Route A or B
- **Cookie banner plugin** — needed for consent detection in Phase 1
- **Average service prices** — for estimated lost revenue calculation
- **"How did you hear about us" field** — confirm Doctena captures this and exports it
- **Staging site** — where to develop and test before going live
