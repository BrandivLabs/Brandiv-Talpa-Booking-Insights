# Open questions

> **Last updated:** 2026-12-24 (plugin version 1.1.0). Answered items are ticked with what was found.

## Before go-live

- [ ] **Live install:** install 1.1.0 on talpadent.lu (staging first, if one exists). Confirm the live WordPress and PHP versions (tested locally on PHP 8.2).
- [ ] **Location-tabs bug on the live site:** the tabs widget on "Accueil" and "Page d'accueil" has CSS ID `doctena-trigger`, so clicking a clinic tab opens the booking window. Remove the ID in Elementor (tabs widget → Advanced → CSS ID). Fixed on the local copy only.

## Tracking and consent

- [x] **Cookie banner plugin:** CookieYes, confirmed. The tracker reads `getCkyConsent().categories.analytics` and listens for `cookieyes_consent_update`.
- [ ] **Consent mode:** default is journey linking only with analytics consent. Visitors who reject cookies get one anonymous visit per page, so their later pages count as extra "Direct" visits. Does the client accept this, or prefer another approach?
- [x] **Staging site:** a LocalWP copy of talpadent.lu (`https://talpadent.local`) is used for development and testing.
- [ ] **Languages:** the site has a language switcher. Confirm which languages are live (FR, EN, DE, LU?) and their appointment button texts. The tracker already matches "make/book an appointment", "prendre (un) rendez-vous", "Termin", "programare" and the Russian "записа". WPML is off on the local copy, so other languages were not tested.

## Search Console

- [ ] **Search Console property type:** domain property (`sc-domain:talpadent.lu`) or URL-prefix property (`https://talpadent.lu/`)?
- [ ] **Service-account access:** the client must add the service-account email as a user on the property and give us the key. Only tested against a fake Google API so far.
- [ ] **Google Business Profile link:** recommend adding `?utm_source=gbp&utm_medium=organic` to the GBP website URL so Maps traffic is correctly identified.

## Doctena bookings

- [ ] **Doctena tracking support:** ask Doctena (support@doctena.com) whether the booking widget supports GTM/GA4 events, a JS callback/postMessage, or a redirect URL after a confirmed booking (Route A). Finding so far: the calendar runs in an iframe from `booking-app.doctena.com` inside the site's `#dc-modal` window, with no completion signal visible to the page. The plugin uses Route B (CSV import + time matching).
- [ ] **Doctena Pro export:** get a real CSV/Excel export. Does it include: booking-created date (needed to match visits), appointment date, patient name, email, phone, service, practitioner, value, online/offline flag, "how did you hear about us"? Only fictional files have been imported so far.
- [ ] **"How did you hear about us" field:** does Doctena capture this on the booking form and export it? It was not seen in the first two steps of the booking form.
- [ ] **Service pricing:** what does each service type cost at TalpaDent? Needed for revenue (Settings → service price list), unless the export includes the value.

## Non-blocking (can decide later)

- [ ] **Average booking value:** what is the typical appointment value in EUR? Used for "estimated lost revenue" on the Lost Leads screen.
- [x] **Client reporting:** both. Dashboard login, plus the Monthly Report screen (print / save as PDF) and an optional monthly email.
- [ ] **French review:** a native speaker should review the French admin text (395 strings).
- [ ] **Phone call tracking:** should phone clicks on the website be treated as bookings or just as leads? Currently tracked as events only.
- [ ] **Google Ads spend:** does TalpaDent run Google Ads? If so, Phase 7 could import spend data to show ROAS.
- [ ] **Returning customer detection:** beyond fingerprint matching, is there a way to identify returning patients (e.g. Doctena patient ID in export)?
