# Booking Insights — Guide for TalpaDent

Booking Insights shows how people find the TalpaDent website, how many of them book an appointment, and which channels bring in revenue. Everything is inside WordPress, under **Booking Insights** in the left-hand menu.

The plugin follows your WordPress language setting, so it appears in French if your WordPress profile is set to French.

---

## Who can see what

| Role | What they can do |
|---|---|
| **Administrator** | Everything: all screens, Settings, importing bookings, changing a booking's channel, seeing patient names, emails and phone numbers. |
| **Booking Insights Viewer** | All report screens, read-only. Patient details are hidden: they see initials and the last 4 digits of the phone number only. |

To give someone read-only access, create a WordPress user with the role **Booking Insights Viewer**.

---

## The screens

**Overview** — the main dashboard. Pick a date range at the top; it stays the same when you move to another screen. Total revenue comes first, compared with the period before. The four tiles below it show revenue and bookings for each channel group:

- **SEO & Maps** — people who found you on Google search or Google Maps
- **Direct** — people who typed the address, used a bookmark or came back on their own
- **Staff / Phone** — bookings made by phone or at reception, and online bookings we could not link to a website visit
- **Other** — social media, ads, other websites, AI assistants, email

Below are charts (each has a **Show as table** link): revenue, bookings or visits over time, the booking funnel (visit → clicked "appointment" → opened the booking window → started booking → confirmed), conversion rate (both count website bookings only, not phone bookings), channels in detail, "how did you hear about us", busiest days and hours, and the top pages people arrive on.

**Abandoned** — visitors who opened the Doctena booking window and started filling it in, but have not booked. For the first 24 hours they show as "started booking", then as "abandoned".

**Recovered** — abandoned visitors who came back on the same device and booked.

**Lost Leads** — abandoned visitors who did not come back within 30 days, with an estimate of the revenue this represents.

**Google Search** — everything from Google search: Google clicks and impressions, the search terms people used, and which pages turn searches into bookings.

**Direct Leads** — the same for direct visits.

**All Bookings** — every imported booking with patient, service, practitioner, value, channel, "how did you hear about us" and landing page. Administrators can correct a booking's channel with the dropdown in the Channel column. **Export CSV** downloads the bookings that match your current dates, channel and search.

**Monthly Report** — a one-page summary of any month compared with the month before. Use **Print / Save as PDF** to keep a copy or share it.

**Logs** — technical history (tracking, imports, Google sync, system messages). Useful if something looks wrong.

---

## Monthly routine (about 5 minutes)

1. **Import last month's bookings from Doctena.** In Doctena Pro, export the appointment list as a CSV file (if you only get Excel, open it and use *Save as → CSV*). In WordPress go to **Booking Insights → Settings → Doctena bookings import**, choose the file and click **Import bookings**.
   - Uploading the same appointments twice is safe: duplicates are skipped.
   - Cancelled appointments are skipped.
   - The result box tells you how many bookings were imported and how many were matched to a website visit.
2. **Check new services have a price.** Under **Service prices**, any service from the import without a price is highlighted. Enter a price and save; tick the box to fill it in on bookings that have no value.
3. **Read the Monthly Report**, or let it arrive by email (see below).

---

## Monthly email

In **Settings → Monthly email report**, tick **Send automatically** and enter one or more email addresses. On the 1st of each month WordPress emails last month's report. It contains totals only, never patient details.

On the **Monthly Report** page an administrator can also click **Email this report to me** to test it.

---

## Connecting Google Search Console (once)

This adds Google clicks, impressions and search terms to the Google Search screen. Your web agency normally does this:

1. In Google Cloud Console, create a project and enable the **Google Search Console API**.
2. Create a **service account**, then download a **JSON key** for it.
3. In Search Console, open the talpadent.lu property → **Settings → Users and permissions** → add the service account's email address with **Restricted** access.
4. In **Booking Insights → Settings**, upload the JSON key, enter the property (`talpadent.lu`), save, then click **Sync now**.
5. Click **Backfill last 16 months** to load the history. It runs in the background; refresh the page to see progress.

After that it updates every day by itself. Google's data always arrives 2–3 days late, so the last few days look empty. That is normal.

---

## Privacy

- Website visitors are not identified. The plugin stores which page they landed on, where they came from and what they clicked — never names, emails or the content of the Doctena form.
- With the default **Consent required** setting, a visitor's pages are only linked together when they accept analytics cookies in the cookie banner.
- Patient name, email and phone come only from your Doctena import. They are encrypted in the database and shown only to administrators. They never appear in logs or in the monthly report.
- Website visit data older than the retention period in Settings (25 months by default) and logs older than 90 days are deleted automatically. Imported bookings are kept until you delete them.

---

## Common questions

**Why do many bookings show as Staff / Phone?**
Phone and reception bookings always do. An online booking also does when we cannot find the matching website visit, for example if the patient declined cookies, used another device, or the Doctena export has no "booking created" date. If you know the real channel, an administrator can change it in **All Bookings**.

**Why don't the numbers match Google Analytics?**
Each tool counts differently (cookie consent, ad blockers, how a "visit" is defined). Booking Insights is built to connect visits to bookings and revenue, not to replace Google Analytics.

**Why is Google Search empty?**
Search Console is not connected yet (see above), or the date range only covers the last 2–3 days.

**Are the revenue figures exact?**
They use the price from the Doctena export when there is one, otherwise the price you set for the service, otherwise the default value in Settings. "Estimated lost revenue" uses the average booking value from Settings.

**Something looks wrong.**
Check **Logs** for errors, then contact your web agency with a screenshot.
