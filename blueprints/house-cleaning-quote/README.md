# House Cleaning Quote

Sundrop House Cleaning is a fictional residential cleaning business in Austin, Texas. Compare services, see the price and duration change as you customize a visit, then reserve a time for the cleaning team to confirm. Playground opens the home page and signs you in as the sample administrator.

[Desktop preview](screenshot.jpg) · [Mobile preview](screenshot-mobile.jpg)

## Try a cleaning request

1. Select **Standard**, one bedroom and one bathroom. Use the markers on the miniature house to check what the team cleans in each room. Choose **Deep** or **Move-out** to compare tasks, then switch back to **Standard**.
2. Select **Every two weeks**. The $120 base rate drops to $108. Open **Add extras** and choose **Inside oven**. Check **Price breakdown**. The 10% discount applies only to the base rate. The oven adds $30 and 30 minutes, bringing the visit to **$138 for 2 hours 30 minutes**. Removing the oven restores the $108 estimate.
3. With the oven selected, click **Choose a time**. Pick ZIP code `78704`, a date and 10 AM. Enter a sample address, name and email such as `alex@example.org`. Choose **Request this clean** and note the reference.
4. Follow **Review requests in WordPress** or open **Cleanings** in the dashboard. Verify the estimate, the 10 AM to 12:30 PM visit and its **Pending** status. Choose **Visit site** in the same Playground and rebuild the same estimate for that date. 10 AM and noon are unavailable. 12:30 PM is the first opening after the visit.
5. Use **Manage cleanings** in the footer. Choose **Confirm** to accept the appointment, then **Cancel** to release it. Return to the same date and verify that 10 AM is available again.

## How scheduling works

One crew works Monday through Saturday, 8 AM to 6 PM Austin time. The calendar shows the next 14 days starting tomorrow, excluding Sundays. A start time is offered only when the entire visit fits. Both pending and confirmed requests reserve the crew. WordPress checks coverage, price, duration and availability again when the request arrives.

Each booking holds one visit. A weekly or every-two-weeks choice sets the discount and records the preferred frequency. The team arranges later visits separately. Move-out cleaning is a one-time service.

## Customize the demo

Use **Cleanings → Rates & Coverage** to change service prices, additional room rates, discounts, extra names and prices, and covered ZIP codes. Prices are in whole US dollars. Savings round to the nearest dollar. Saved requests keep their original itemized estimates.

The demo stores requests in a private table in the Playground database. Use fictional contact information. It sends no email and collects no payments. Save the Playground if you want to keep changes.

## Run locally

From the repository root, start a disposable Playground and open [the home page](http://127.0.0.1:9400/).

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/house-cleaning-quote/ --blueprint-may-read-adjacent-files --port=9400
```

For a portable ZIP, keep `blueprint.json` and `plugin/` at the archive root.

```sh
(cd blueprints/house-cleaning-quote && zip -X -r ../../house-cleaning-quote.zip blueprint.json plugin -x '*.DS_Store')
npx @wp-playground/cli@latest server --blueprint=./house-cleaning-quote.zip --port=9400
```

## Verify the workflow

Use a fresh instance with the repository dependencies and Playwright Chromium or Google Chrome installed. Run the test in a second terminal.

Let the test open the site first so it can use the initial administrator sign-in. It creates a separate visitor session.

```sh
node blueprints/house-cleaning-quote/smoke.mjs http://127.0.0.1:9400
```

The test uses separate household and administrator sessions. It checks pricing, duration, conflicts, ZIP coverage, changed rates, privacy, confirmation and cancellation. It restores the original rate and leaves a cancelled sample booking.

## Assets

The company, service area and prices are examples. The miniature home and cleaning photograph were generated for this demo. The bundled [Bricolage Grotesque](plugin/fonts/bricolagegrotesque-license.txt) and [Figtree](plugin/fonts/figtree-license.txt) fonts use the SIL Open Font License.
