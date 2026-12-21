# Brandiv Talpa Booking Insights

WordPress plugin for **talpadent.lu** that tracks the appointment booking journey and search engine traffic, and shows the stats in a client-facing dashboard inside WP Admin.

> Status: **planning**. This repo contains the plan and specs only. Development happens locally (VS Code).

## Docs

| File | What it covers |
|---|---|
| [docs/PLAN.md](docs/PLAN.md) | Goal, scope, phases and acceptance criteria |
| [docs/BOOKING-FLOW.md](docs/BOOKING-FLOW.md) | How booking works on the site today (Doctena popup), what can and can't be tracked |
| [docs/TECH-SPEC.md](docs/TECH-SPEC.md) | Plugin architecture, database tables, events, REST endpoints, source classification |
| [docs/DASHBOARD.md](docs/DASHBOARD.md) | Dashboard screens, metrics and the client viewer role |
| [docs/SEARCH-CONSOLE.md](docs/SEARCH-CONSOLE.md) | Google Search Console API setup and how its data is used |
| [docs/OPEN-QUESTIONS.md](docs/OPEN-QUESTIONS.md) | Decisions and inputs still needed |

## Summary

- Every "Make an Appointment" button opens an **Elementor popup** containing the **Doctena booking iframe** (`booking-app.doctena.com`).
- The iframe is cross-origin and sends **no postMessage events**, so the plugin can track everything *around* the widget (clicks, popup open/close, interaction, time spent, source and journey) but **not the steps inside it or the final confirmation**.
- Completed bookings come from Doctena (support-provided tracking, or a Doctena Pro CSV export imported into the plugin).
- Search engine traffic is classified per visit (Google, Bing, etc., organic vs paid), and keyword data comes from the **Search Console API** per landing page.
