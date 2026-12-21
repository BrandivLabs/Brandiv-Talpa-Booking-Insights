# Booking flow on talpadent.lu (inspected 2026-12-19)

## Entry points
- Every **"Make an Appointment"** button (header, hero, location tabs, About section, CTA sections, mobile menu) opens the same **Elementor popup**.
- The popup contains an iframe: `https://booking-app.doctena.com/fr/practice/593e58a5-322f-44d6-87c9-2cae1a50506e?countryIso=...`
- Public Doctena profile also exists: `https://www.doctena.lu/fr/cabinet/cabinet_dr_talpa-429836`
- Phone: `tel:+352 20 29 64 00` (header / floating call button / footer)

## Steps inside the Doctena widget
1. **Patient status:** Nouveau patient / Déjà patient
2. **Reason for visit:** Nouveau patient (Adulte), Nouveau patient (Enfant), Nouveau patient (Examen grossesse), Urgence (list differs for existing patients)
3. **Practitioner:** Tous les praticiens, Dr. Miguel Soares, Dr. Danu Talpa, Dr. Viorel Talpa, then **date + time slot**
4. Booking form (4 sub-steps):
   1. Détails de la réservation: Doctena account yes/no, reason, message to practitioner
   2. Détails du patient: first name, last name, sex, date of birth, email, phone...
   3. Vérification (one-time code)
   4. Terminé ! (confirmation)

## What the website can see
The iframe is on another domain, so browser security hides its contents from WordPress.
During the inspection, a `message` listener on the parent page received **no postMessage events** through steps 1-4.2.

| Signal | Trackable by plugin? | How |
|---|---|---|
| Appointment button click (which button, which page) | Yes | click listener |
| Popup opened / closed, time open | Yes | Elementor `elementor/popup/show` / `hide` events |
| Visitor started using the widget | Yes | window `blur` while `document.activeElement` is the Doctena iframe |
| Which step inside Doctena | No | cross-origin |
| Booking confirmed | No (without Doctena) | needs Doctena tracking support or CSV import |
| Source, landing page, pages viewed | Yes | referrer / UTM / page views |

## Notes
- Doctena blocks VPN / datacenter IPs ("Access blocked for security reasons"), so test from a normal connection.
- Doctena shows its own cookie banner inside the iframe.
