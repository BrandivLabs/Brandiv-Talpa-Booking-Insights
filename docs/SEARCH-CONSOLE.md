# Google Search Console integration

## Why
Google does not pass the search keyword to websites, so per-visit keywords are impossible. Search Console gives queries, clicks, impressions and position **per page per day**, which we show next to appointment clicks from the same landing pages.

## Setup (once)
1. Google Cloud Console → create a project (e.g. "Talpa Tracking") → **APIs & Services → Library → enable "Google Search Console API"**.
2. **IAM & Admin → Service Accounts → Create**. Then **Keys → Add key → JSON** (downloads a key file).
3. Search Console → talpadent.lu property → **Settings → Users and permissions → Add user**: the service account email (`...@...iam.gserviceaccount.com`), permission **Restricted**.
4. Plugin → Settings → upload the JSON key and set the property (`sc-domain:talpadent.lu` for a domain property, or `https://talpadent.lu/` for a URL-prefix property).

**Keep the JSON key private.** Store it in a non-autoloaded option; never print it back in the UI (only show the client_email). Do not commit it to git.

## Auth (no Google SDK needed)
- Build a JWT (RS256, signed with the key's `private_key` via `openssl_sign`): `iss` = client_email, `scope` = `https://www.googleapis.com/auth/webmasters.readonly`, `aud` = `https://oauth2.googleapis.com/token`, `exp` = now + 3600.
- POST `grant_type=urn:ietf:params:oauth:grant-type:jwt-bearer&assertion=<jwt>` to `https://oauth2.googleapis.com/token`. Cache the access token in a transient (~55 min).

## Sync
- `POST https://searchconsole.googleapis.com/webmasters/v3/sites/{urlencoded site}/searchAnalytics/query`
- Body: `{ startDate, endDate, dimensions: ["date","page","query"], rowLimit: 25000, startRow, dataState: "final" }`; page through with `startRow`.
- Daily cron: re-sync the last 5 days (GSC data lags 2-3 days). Settings button: backfill the last 16 months (API maximum).
- Upsert into `btbi_gsc` by hash of (day, page, query).
- Note: query-level rows omit anonymised queries, so totals by query are lower than totals by page. Also sync `["date","page"]` for exact page totals if needed.

## Dashboard use
- Search clicks & impressions trend vs appointment clicks
- Top queries and pages
- Per landing page: GSC clicks → our organic visits → appointment clicks → started bookings
