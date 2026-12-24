# Dashboard screens

> Original design spec. The screens were redesigned in 1.2.0; see PROGRESS.md for what changed.

WP Admin → **Booking Insights**. 8 sub-pages visible to users with the `btbi_view_stats` capability (Administrators and the **Booking Insights Viewer** role).

## Global controls (all screens)

- **Date range presets:** Today, Last 7 days, Last 30 days, This month, Last month, Last 90 days, This year, Custom
- **Compare with previous period:** toggle, shows % change on KPI tiles (green ↑ / red ↓)
- Sticky header with current date range and navigation tabs

## 1. Overview

### KPI tiles (top row)

4 cards, colour-coded like the reference:

| Tile | Colour | Shows |
|---|---|---|
| SEO & Maps | Blue (highlighted, filled background) | €X,XXX revenue + N bookings |
| Direct | Dark/grey dot | €X,XXX revenue + N bookings |
| Staff / Phone | Orange dot | €X,XXX revenue + N bookings |
| Other | Purple dot | €X,XXX revenue + N bookings |

Each tile shows the total revenue and booking count for that channel group in the selected period. Compare mode adds % change vs previous period.

### Charts

1. **Revenue trend** — stacked bar chart, one colour per channel group, grouped by day/week/month
2. **Bookings trend** — multi-line chart: total bookings + one line per channel group
3. **Booking funnel** — horizontal bars with drop-off percentages:
   - Visits → Clicked appointment → Popup opened → Started booking → Confirmed booking
4. **Conversion rate** — line chart: (confirmed bookings / visits) % over time
5. **Calendar heatmap** — appointment clicks by weekday × hour-of-day (colour intensity)
6. **Top landing pages** — table: page, visits, organic visits, appt clicks, bookings, revenue, conversion %

### Cards

7. **Channels in detail** — horizontal bar chart showing each sub-channel (Staff/phone, Direct, SEO Organic, Direct - word of mouth, Other Campaign, etc.) with booking count and revenue. Title: "Channels in detail", subtitle: "Everything that is not Google Ads."
8. **What customers told us** — horizontal bar chart from `heard_about_us` field: Internet Search, Family/Friend referral, Social Media, Other, etc. with count and revenue. Title: "What Direct and Staff customers told us", subtitle: "Answer to 'How did you hear about us?' on the booking form."

## 2. Abandoned Bookings

### KPI tiles
- Total abandoned (period)
- Recovery rate % (recovered / abandoned)
- Avg time in popup before abandoning
- Top abandoning landing page

### Table
| Column | Notes |
|---|---|
| Date | session started_at |
| Visitor ID | anonymised short hash of session_key |
| Source / Channel | channel badge (colour-coded) |
| Landing page | path |
| Pages visited | count |
| Time in popup | formatted mm:ss |
| Last seen | relative time |
| Status | badge: Abandoned (yellow), Recovered (green), Lost (red) |

Filters: channel, status, date range. Sortable columns.

## 3. Recovered Bookings

### KPI tiles
- Recovered count
- Recovered revenue (€)
- Avg days to recover
- Recovery rate %

### Table
| Column | Notes |
|---|---|
| Original visit | date of the abandoned session |
| Recovery date | date of the return session / booking |
| Days to recover | integer |
| Source (original) | channel badge |
| Source (return) | channel badge |
| Service | from booking |
| Value | € |
| Landing page (original) | |
| Landing page (return) | |

## 4. Lost Leads

### KPI tiles
- Lost leads count
- Estimated lost revenue (avg booking value × lost count)
- Top losing channel
- Top losing landing page

### Table
| Column | Notes |
|---|---|
| Date | session started_at |
| Source / Channel | channel badge |
| Landing page | |
| Pages visited | count |
| Time in popup | mm:ss |
| Engagement score | computed: pageviews × 1 + popup_ms/1000 × 2 + widget_interactions × 5 |

Filters: channel, landing page, engagement threshold, date range.

## 5. Google Search Leads

### KPI tiles
- Search visits
- Search bookings
- Search revenue (€)
- Conversion rate %

### Sections
1. **Search traffic trend** — line chart: GSC clicks, plugin organic visits, bookings
2. **Top search queries** — table: query, clicks, impressions, CTR, avg position (from GSC)
3. **Top landing pages** — table: page, GSC clicks, impressions, plugin visits, appt clicks, bookings, revenue, conversion %
4. **Search bookings** — table: date, customer, service, value, landing page

## 6. Direct Leads

### KPI tiles
- Direct visits
- Direct bookings
- Direct revenue (€)
- Conversion rate %

### Sub-channel breakdown
Bar chart: Direct, Direct - word of mouth, Direct - returning customer

### Table
Same as Google Search Leads but filtered to direct channel group.

## 7. All Bookings

The full booking list (reference screenshot 2).

### Controls
- **Search bar:** name, email, phone, service, source
- **Channel filter:** dropdown (All channels, SEO, Direct, Staff/phone, Social, Other Campaign, etc.)
- **Per page:** 25 / 50 / 100
- **Export CSV** button

### Table
| Column | Notes |
|---|---|
| Booked | date + time, sorted desc by default |
| Customer | name (bold), email (grey), phone (grey) — from Doctena import |
| Service | name + sub-type |
| Practitioner | Dr. name |
| Value | €XX.XX |
| Channel | colour-coded badge (green = SEO, dark = Direct, orange = Staff/phone, purple = Other, etc.) |
| Heard About Us | text from Doctena form |
| Landing Page | path from matched session, or "-" if unmatched |

Colour badges match the reference: green for SEO (Organic Search), dark grey for Direct variations, orange for Staff/phone, purple for Other Campaign, light purple for Social.

## 8. Logs

### Tabs
- **Tracking** — last 500 raw events: timestamp, session key (truncated), event type, path, label
- **Imports** — Doctena CSV import history: date, filename, rows imported, skipped, errors
- **Search Console** — sync history: date, rows synced, date range, status
- **System** — plugin events: activation, cron runs, settings changes, errors

Filters: log type (tab), severity (info/warning/error), date range.

## Export

- **CSV export** on Overview (daily summary, sources, landing pages for the selected range)
- **CSV export** on All Bookings (filtered list)
- **Printable monthly report** (Phase 6): a printer-friendly view with KPI tiles, charts as images, and key tables

## Client access

- **Booking Insights Viewer** role: sees all 8 screens read-only. No access to Settings, Import, manual attribution, or any other WP admin menus.
- Settings and Search Console key hidden from viewers.
- PII columns in All Bookings visible only to administrators (viewers see initials + last 4 digits of phone).
