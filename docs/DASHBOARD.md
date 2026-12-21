# Dashboard

WP Admin → **Booking Insights**. Visible to users with the `btbi_view_stats` capability (administrators and the new **Booking Insights Viewer** role).

## Filters
- Date range presets: Today, Last 7 days, Last 30 days, This month, Last month, Last 90 days, This year, Custom
- Group by: Day / Week / Month
- Source filter: All, Organic search, Paid, Maps, Social, AI, Referral, Direct
- Compare with previous period (shows % change on KPIs)

## Sections

1. **KPI tiles**: Visits, Search engine visits, Appointment clicks, Popup opens, Started booking (widget interaction), Confirmed bookings (phase 4), Click rate (clicks / visits)
2. **Trend chart**: visits vs appointment clicks vs bookings per day/week/month
3. **Booking funnel**: Visits → Clicked appointment → Popup opened → Started booking in Doctena → Confirmed booking (phase 4), with drop-off %
4. **Sources table**: source type and name, visits, appointment clicks, started bookings, rate
5. **Landing pages**: page, visits, organic visits, appointment clicks, rate; plus Search Console clicks/impressions for that page (phase 3)
6. **Top search queries** (phase 3): query, clicks, impressions, CTR, avg position
7. **Buttons**: which appointment button/page gets the most clicks
8. **Recent journeys**: last 50 visits with source → pages → events timeline (e.g. "Google → /implants/ → /about-us/ → clicked Make an Appointment → popup 2m 10s, interacted")
9. **Calendar heatmap**: appointment clicks by weekday x hour

## Export
- CSV export for the selected range (daily summary, sources, landing pages)
- Optional: printable/PDF monthly report view for sending to the client

## Client access
- Create a user with role **Booking Insights Viewer**: logs in and only sees the dashboard (no other admin menus).
- Hide settings and the Search Console key from viewers.
