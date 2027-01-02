# Real Estate Open House

Explore Casa Amália, a fictional three-bedroom villa in Porto de Mós, Lagos, Portugal. Switch rooms, enlarge the floor plan and request an open house visit or private showing. The Blueprint opens the property page and signs you in as the sample administrator.

## Try a visit

1. Choose **View gallery**. Use the arrows, swipe or select a room below the main photo. Press Escape to return. Open **Floor plan** to see how the rooms connect.
2. Select **Request a Tour**, choose **Open house** and pick Saturday at **11:00 AM**. Try Alex Sample and `alex@example.org`. The time zone is Europe/Lisbon.
3. Choose **Send request**. Follow **Review tour requests in WordPress** to find the pending request with its address, time and contact details. Click **Confirm**.
4. Return to the property in the same Playground. The open house still accepts other email addresses. Request a **Private showing** and note its date and time. That slot disappears while the request is pending or confirmed. Choose **Cancel** in **Tour Requests**, then revisit the property to verify the slot is available again.
5. In **Property Settings**, set **Status** to **Sold** and save. Public booking closes immediately, including requests from older open tabs. Existing requests stay in the inbox for the agent to review.

This is a local demo. Requests live in the current Playground database. Use fictional contact information. Confirmation changes the status in WordPress. No messages are sent, and there is no external calendar or shared booking service. Save your Playground to retain changes.

## Make it your own

Use the admin links in the footer or open **Property Settings** in the dashboard.

- **Edit name and description** opens the normal WordPress page editor. The name is the page title and the description uses paragraph blocks.
- Change the address, price, property reference, measurements, features, neighbourhood and agent in **Property Settings**.
- Under **Tour times**, enter local starts, one per line in `YYYY-MM-DD HH:MM` format. A fresh Playground starts with two upcoming Saturdays plus private appointments. Use distinct starts for group and private visits. Cancel active requests before removing a time. Add new dates when the original ones expire.
- **Edit gallery** opens the WordPress Media Library. The first photo is the cover. Image titles serve as room names. Update alternative text in the Media Library. You can also replace the agent portrait or choose another floor plan.
- **Duplicate as draft** copies the last saved listing and reuses the images. Edit the new page and its settings before publishing. The new property has a separate schedule and empty request history. To return to its settings, use **Pages → Property settings** on the copied page's row.

## Run locally

From the repository root, with a recent Node.js and npm installed, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/real-estate-open-house/ --blueprint-may-read-adjacent-files --port=9400
```

Open [the local property page](http://127.0.0.1:9400/). Keep the `plugin/` directory alongside `blueprint.json`. To distribute the [Blueprint bundle](https://wordpress.github.io/wordpress-playground/blueprints/bundles/), zip those two entries at the archive root.

```sh
(cd blueprints/real-estate-open-house && zip -X -r ../../real-estate-open-house.zip blueprint.json plugin -x '*.DS_Store')
npx @wp-playground/cli@latest server --blueprint=./real-estate-open-house.zip --port=9400
```

## Verify the tour workflow

Start a fresh instance with either command above. Install the repository dependencies and have Playwright Chromium or Google Chrome available. Run the test in another terminal once Playground is ready. The test creates sample requests and a draft and restores the listing to **Available**.

Let the test open the site first so it can use the initial administrator sign-in. It creates a separate visitor session.

```sh
node blueprints/real-estate-open-house/smoke.mjs http://127.0.0.1:9400
```

## Listing research and assets

The English pages of three Lagos agencies informed the layout. [Casas do Barlavento](https://casasdobarlavento.com/property-for-sale/exceptional-algarve-living-with-private-leisure-facilities/5715/) puts the price, reference and facts near the top. [B&P Real Estate](https://www.bpaproperty.com/en/property/villa/lagos-5805/) gives photographs priority and includes the energy rating. [LiveAlgarve](https://livealgarve.com/property/newly-built-modern-t3-1-villa-with-pool-at-toraltinha-for-sale-lagos-1033) separates built and plot areas and presents the floor plan and a named adviser. This example adds a choice of available dates and times to the enquiry process.

The listing, agency, agent and contact details are illustrative. The five property images and the portrait were generated for this example. The SVG floor plan is illustrative and not to scale. The bundled [Cardo](plugin/fonts/cardo-license.txt) and [Instrument Sans](plugin/fonts/instrument-license.txt) fonts come from Twenty Twenty-Four and use the SIL Open Font License.
