# Plan

## Goal

Show the client (TalpaDent Clinic) how website visitors, especially those from search engines, move towards booking an appointment, and how many bookings happen per day / month, inside a WordPress plugin dashboard.

## What we already have

- WordPress site built with Elementor: https://talpadent.lu/
- Booking handled by **Doctena** in an Elementor popup (iframe), see [BOOKING-FLOW.md](BOOKING-FLOW.md)
- Google Tag Manager (`GTM-5DBCK4BX`) and Google Site Kit already installed
- Google Search Console access for the property
- Cookie banner already on the site ("We value your privacy", Customize / Reject All / Accept All)

## Phases

### Phase 1: Tracking core
- Lightweight front-end script (vanilla JS, no dependencies) loaded on every page.
- Captures per visit: referrer host, UTM tags, click-id presence (gclid/msclkid/fbclid), landing page, device, language.
- Captures events: page views, appointment button clicks, popup open, interaction with the Doctena widget, popup close (time open), outbound Doctena links, phone and email clicks.
- Public REST endpoint stores visits and events in custom tables.
- Respects cookie consent (see TECH-SPEC, "Consent").
- Bot filtering, admin exclusion, data retention.

**Done when:** visiting the site from a Google search and opening the booking popup produces one visit with source "Organic search / Google" and the matching events in the database.

### Phase 2: Dashboard
- WP Admin menu "Booking Insights" with KPIs, trend chart, funnel, sources, landing pages and recent journeys.
- Day / week / month grouping and date range presets.
- CSV export.
- "Booking Insights Viewer" role so the client can log in and see stats only.

**Done when:** a Viewer user can log in, sees only the dashboard, and the numbers match the raw tables.

### Phase 3: Search Console
- Service-account connection to the Search Console API (key uploaded in plugin settings).
- Daily sync of clicks, impressions, CTR, position by date x page x query.
- Dashboard section: top queries, top pages, and search clicks vs appointment clicks per landing page.

**Done when:** synced numbers match the Search Console UI for the same date range.

### Phase 4: Confirmed bookings from Doctena
- Route A: ask Doctena support whether the widget supports GTM / GA4 events, a JS callback, or a "booking complete" redirect URL. If yes, listen for it and record `booking_complete`.
- Route B: CSV import of the Doctena Pro appointment list (date, practitioner, reason, online/offline). Dashboard shows bookings per day/month next to website activity and a conversion rate.

**Done when:** the dashboard shows confirmed bookings per day/month from one of the two routes.

## Out of scope (for now)
- Tracking inside the Doctena iframe without Doctena's cooperation (not technically possible: cross-origin).
- Per-visitor keywords (Google does not pass them to websites; keywords are only available per page via Search Console).
- Storing any patient personal data.
