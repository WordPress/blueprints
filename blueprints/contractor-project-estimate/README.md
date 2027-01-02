# Contractor Project Estimate

Oakline Construction is a fictional residential contractor in Denver, Colorado. This WordPress Playground Blueprint opens the home page and signs you in as the sample administrator. Compare kitchen, bathroom and roofing projects, browse services and read client reviews. Send a project brief and follow it through the contractor's inbox.

[Desktop preview](screenshot.jpg) · [Mobile preview](screenshot-mobile.jpg)

## Try a roof repair request

1. Drag the divider across the kitchen photo or focus it and use the arrow keys. Use the project controls to switch to **Berkeley bungalow**. You can also choose **Before & after** from a project story.
2. Select **Request an Estimate** or **Plan a similar project**. Check that the selected service is **Roofing**. Choose **Roof repair** or **Roof replacement**.
3. Enter `99999` and choose **Check ZIP code**. The form explains the coverage limit before collecting contact information. Try `80211` to continue.
4. Describe the work, choose a timeline and enter a sample name. Pick **Email** or **Phone call** and enter a fictional address such as `alex@example.org` or the sample number `(303) 555-0137`.
5. Choose **Send request**. Follow **View requests in WordPress** or open **Estimates** in the dashboard. Verify the reference, matching project, ZIP code, work type, scope, timing and contact preference. Change the status to **Visit scheduled** and click **Update**. Reopen **Estimates** in the same Playground. Look for a single request with that reference and the updated status.

The contractor sets a price after a site visit. The form records an inquiry and does not calculate a quote, schedule a visit automatically or send messages. Use fictional contact information. Requests live in a private table in this Playground's WordPress database. Save the Playground to retain changes.

## Make it your own

- **Estimates → Company Settings** controls the company name, phone, email, service descriptions and ZIP codes served. Separate five-digit codes with commas or spaces. The server checks coverage again when a request is saved.
- **Estimates → Projects** lets you add a title and project story, choose a service and select a before and after photo from the Media Library. Use landscape photos from the same viewpoint and add alternative text. Publish the project with both images to add it to the gallery. The latest published pair appears first.
- **Estimates → Client Reviews** uses the client name and neighborhood as the title and the quote as the content. Publish client names and reviews only with permission.
- **Pages → Planning a renovation?** controls the opening headline and introduction. Update the city in the introduction if you change the service area.

## Run locally

From the repository root, run the following command and open [the local home page](http://127.0.0.1:9400/).

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/contractor-project-estimate/ --blueprint-may-read-adjacent-files --port=9400
```

To share the bundle, keep `blueprint.json` and `plugin/` at the archive root. If you have the ZIP, run only the second command from its directory.

```sh
(cd blueprints/contractor-project-estimate && zip -X -r ../../contractor-project-estimate.zip blueprint.json plugin -x '*.DS_Store')
npx @wp-playground/cli@latest server --blueprint=./contractor-project-estimate.zip --port=9400
```

## Verify the workflow

Use a fresh, disposable Playground. With the repository dependencies and Playwright Chromium or Google Chrome installed, run the following command in another terminal once the server is ready.

Let the test open the site first so it can use the initial administrator sign-in. It creates a separate visitor session.

```sh
node blueprints/contractor-project-estimate/smoke.mjs http://127.0.0.1:9400
```

The test uses separate homeowner and administrator sessions. It checks photo comparison, review navigation, ZIP coverage, project selection, phone links, coverage changes in another tab, retries after a lost response, status updates and visitor privacy. It leaves two sample requests in the inbox.

If a response is lost, rechecking the ZIP code and submitting the same details returns the original reference. If you change the details, the form explains that the changes were not saved. Choose **Use these details for a new request** to submit a separate brief.

## Assets

The company, service area, projects, reviews and contact information are illustrative. The six project photos were generated as three matching pairs. Small details can vary between images. The bundled [Cardo](plugin/fonts/cardo-license.txt) and [Instrument Sans](plugin/fonts/instrument-license.txt) fonts use the SIL Open Font License.
