# Open questions

## Blocking Phase 1

- [ ] **Cookie banner plugin:** which one is installed on talpadent.lu? Looks like CookieYes. Needed for consent detection.
- [ ] **Consent mode:** does the client want journey linking only with analytics consent (default), or is anonymous sessionStorage tracking acceptable for all visitors?
- [ ] **Staging site:** where to develop and test before installing on live. WordPress and PHP versions.
- [ ] **Languages:** the site has a language switcher. Confirm which languages (FR, EN, DE, LU?) and their appointment button texts.

## Blocking Phase 4

- [ ] **Search Console property type:** domain property (`sc-domain:talpadent.lu`) or URL-prefix property (`https://talpadent.lu/`)?
- [ ] **Google Business Profile link:** recommend adding `?utm_source=gbp&utm_medium=organic` to the GBP website URL so Maps traffic is correctly identified.

## Blocking Phase 5

- [ ] **Doctena tracking support:** ask Doctena (support@doctena.com) whether the booking widget supports GTM/GA4 events, a JS callback/postMessage, or a redirect URL after a confirmed booking. This determines Route A vs Route B.
- [ ] **Doctena Pro export:** can the client export the appointment list as CSV/Excel from Doctena Pro? Does it include: date, patient name, email, phone, service, practitioner, value, online/offline flag, "how did you hear about us" field? Get a sample file.
- [ ] **"How did you hear about us" field:** does Doctena capture this on the booking form and export it? The reference dashboard relies on this data.
- [ ] **Service pricing:** what does each service type cost at TalpaDent? Needed for revenue calculation and the service pricing lookup table. Or does Doctena include value in the export?

## Non-blocking (can decide later)

- [ ] **Average booking value:** what is the typical appointment value in EUR? Used for "estimated lost revenue" on the Lost Leads screen.
- [ ] **Client reporting:** dashboard login only, or also a monthly emailed/PDF report?
- [ ] **Phone call tracking:** should phone clicks on the website be treated as bookings or just as leads? Currently tracked as events only.
- [ ] **Google Ads spend:** does TalpaDent run Google Ads? If so, Phase 7 could import spend data to show ROAS.
- [ ] **Returning customer detection:** beyond fingerprint matching, is there a way to identify returning patients (e.g. Doctena patient ID in export)?
