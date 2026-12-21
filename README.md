# Brandiv Talpa Booking Insights

WordPress plugin for **talpadent.lu** that tracks the full appointment booking journey — from first visit through to confirmed booking — attributes revenue by channel, identifies abandoned and lost leads, and shows everything in a client-facing analytics dashboard inside WP Admin.

> Status: **planning**. This repo contains the plan and specs. Development happens locally.

## Screens

| Screen | What it shows |
|---|---|
| **Overview** | KPI tiles (revenue by SEO & Maps / Direct / Staff & Phone / Other), revenue trend, bookings trend, funnel, conversion rate, heatmap, landing pages, channel breakdown, "how did you hear about us" |
| **Abandoned Bookings** | Visitors who started booking but didn't complete (popup + widget interaction, no booking within 24h) |
| **Recovered Bookings** | Previously abandoned visitors who came back and booked |
| **Lost Leads** | Abandoned visitors who never returned (30 days, no recovery) with estimated lost revenue |
| **Google Search Leads** | Organic search traffic, queries from Search Console, bookings and revenue from search |
| **Direct Leads** | Direct traffic breakdown (typed URL, word of mouth, returning) with bookings and revenue |
| **All Bookings** | Full booking list with customer, service, practitioner, value, channel attribution, landing page — searchable and exportable |
| **Logs** | Tracking events, Doctena import history, Search Console sync, system events |

## Docs

| File | What it covers |
|---|---|
| [docs/PLAN.md](docs/PLAN.md) | Goal, scope, 6 phases and acceptance criteria |
| [docs/BOOKING-FLOW.md](docs/BOOKING-FLOW.md) | How booking works on talpadent.lu today (Doctena popup in Elementor), what can and can't be tracked |
| [docs/TECH-SPEC.md](docs/TECH-SPEC.md) | Plugin architecture, 7 database tables, events, REST endpoints, source classification, lead lifecycle, channel attribution |
| [docs/DASHBOARD.md](docs/DASHBOARD.md) | All 8 dashboard screens with columns, KPIs, charts and filters |
| [docs/SEARCH-CONSOLE.md](docs/SEARCH-CONSOLE.md) | Google Search Console API setup, auth, sync |
| [docs/OPEN-QUESTIONS.md](docs/OPEN-QUESTIONS.md) | Decisions and inputs still needed |

## Key constraint

The Doctena booking iframe is cross-origin and sends **no postMessage events**, so the plugin tracks everything *around* the widget (clicks, popup open/close, interaction, time spent, source, journey) but **not the steps inside it or the final confirmation**. Completed bookings come from Doctena (tracking callback if supported, or CSV import from Doctena Pro).

## Architecture

- **7 custom tables:** sessions, events, bookings, GSC data, service prices, daily summary, logs
- **Lead lifecycle:** visitor → intent → abandoned → recovered/lost/converted
- **Channel attribution:** matches Doctena bookings to website sessions by time window, email, or manual assignment
- **4 channel groups:** SEO & Maps (blue), Direct (grey), Staff/Phone (orange), Other (purple) — each with sub-channels
- **Source classification:** 13-rule priority engine (paid > UTM > maps > direct > organic > AI > social > referral)
- **Front-end tracker:** vanilla JS < 5 KB, sendBeacon, Elementor popup hooks, GDPR consent-aware
- **Charts:** Chart.js bundled, no CDN
- **PII:** patient data from imports encrypted at rest, viewers see redacted fields
