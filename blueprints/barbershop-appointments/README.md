# Barbershop Appointments

Union Cut is a fictional barbershop in Portland, Oregon. This WordPress Playground Blueprint opens the shop in English and signs you in as the sample administrator. Explore four cuts, compare prices, add a beard trim and choose a barber or **First available**.

[Desktop preview](screenshot.jpg) · [Mobile preview](screenshot-mobile.jpg)

## Try a booking

1. Open a photo in **Cuts & prices**. Swipe, use the arrows or press the left and right arrow keys. Choose **Book this cut** on the Classic Cut. The form suggests Leo Cruz, the barber credited in the gallery.
2. Select the last Tuesday in the date list at **11:30 AM**. The $35 cut takes 30 minutes and ends when Leo leaves for lunch at noon.
3. Check **Add Beard Trim**. The total changes to **45 minutes and $50**. The next start that fits is **1:00 PM**. Select **11:15 AM** to finish both services by noon instead.
4. Choose **Continue**, review the appointment and enter fictional details such as Alex Sample and `alex@example.org`. Select **Send request** and follow **Review appointments in WordPress**.
5. Choose **Confirm**, then **Visit shop** in the same Playground. Try booking another Classic Cut on the same Tuesday. Leo is busy from 11:15 AM to noon. James Reed can still take an 11:15 AM appointment. Use **Appointments** in the footer to cancel the first booking. Return to the same date and verify that Leo's 11:15 AM opening is available again.

## Run the shop

- **Appointments** lists requests, contact details, service totals and status. Pending and confirmed requests both hold time. The server checks the price, duration and availability again when a visitor submits the form.
- **Appointments → Shop Settings** lets you edit the shop details, cover photo, service names, prices, durations, gallery photos, credits, staff portraits and weekly shifts. Each barber offers every service. The gallery credit sets the initial suggestion.
- Enter shifts in local time, such as `09:00-12:00,13:00-18:00`. Leave a day blank for a day off. Use 15-minute increments. A visit must fit entirely inside one shift. The calendar covers today and the next 13 days in the WordPress time zone, initially Pacific time.
- Menu edits apply to new requests. Existing appointments keep their original price and duration. Resolve conflicting appointments before shortening shifts.
- Edit the reviews as Quote blocks under **Pages → Union Cut Barbershop**. Use **Media → Library** to edit the alternative text for each image.

Use sample contact information. Appointments live in the current Playground database. Separate Playground instances have separate schedules. Save the Playground to retain changes. Confirmation updates the dashboard only. The demo sends no email or SMS and does not sync to an external calendar.

## Run locally

From the repository root, run the following command and open [the local shop](http://127.0.0.1:9400/).

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/barbershop-appointments/ --blueprint-may-read-adjacent-files --port=9400
```

For a portable bundle, keep `blueprint.json` and `plugin/` together at the root of the ZIP. If you already have the ZIP, run only the second command from its directory.

```sh
(cd blueprints/barbershop-appointments && zip -X -r ../../barbershop-appointments.zip blueprint.json plugin -x '*.DS_Store')
npx @wp-playground/cli@latest server --blueprint=./barbershop-appointments.zip --port=9400
```

## Verify the booking flow

Start a fresh, disposable Playground. After installing this repository's dependencies, run the test in another terminal with Playwright Chromium or Google Chrome available.

Let the test open the site first so it can use the initial administrator sign-in. It creates a separate visitor session.

```sh
node blueprints/barbershop-appointments/smoke.mjs http://127.0.0.1:9400
```

The test uses separate guest and administrator sessions. It checks lunch and closing times, combined services, overlapping requests, staff availability, confirmation, cancellation and settings changes. It leaves one cancelled appointment and modifies the sample menu and Tuesday hours.

## Assets

The shop, team, customer reviews and contact details are illustrative. All eight photos were generated for this example. The local [Anton](plugin/fonts/anton-license.txt) and [Instrument Sans](plugin/fonts/instrument-license.txt) fonts use the SIL Open Font License.
