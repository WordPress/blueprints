# Personal Trainer Sessions

Maya Reed is a fictional personal trainer in Austin, Texas. This WordPress Playground Blueprint opens her studio page with a class gallery, two weeks of upcoming sessions, student reviews and a contact form. Playground signs you in as the sample administrator. Follow **Manage training** in the footer to open the dashboard.

[Desktop preview](screenshot.jpg) · [Mobile preview](screenshot-mobile.jpg)

| Class | Experience | Duration | Price | Capacity |
| --- | --- | ---: | ---: | ---: |
| Strength Basics | Beginner friendly | 50 min | $25 | 4 |
| One-on-One Training | All levels | 60 min | $85 | 1 |
| Conditioning Club | Intermediate | 45 min | $30 | 6 |

## Try the last spot

1. Open a photo in **Inside the studio**. Use the arrow buttons, keyboard or swipe to find **Strength Basics**. Select **Join a Class Like This**. The first 8 AM group starts with one spot left.
2. Enter Jamie Sample and `jamie@example.org`. Select **Request a spot**. The pending request holds the last spot.
3. Return to **Class schedule**. Choose **Join waitlist** for the same class and use Robin Sample and `robin@example.org`. Check the first day's Conditioning Club for another full group.
4. In the same Playground, follow **Manage training** in the footer and open **Training → Bookings**. Confirm Jamie. Robin stays on the waitlist while the class is full. Cancel Jamie to reopen the spot. Confirm Robin manually and use **Visit site** to check that the group is full again.
5. Book a private session. A second student cannot book that time or join a private waitlist.

Each email can have one active request per session. The server counts pending and confirmed requests in the database write. If two people request the last group spot simultaneously, only one holds it. The other joins the waitlist. The trainer decides whom to confirm when a spot opens.

## Manage classes and photos

- **Training → Sessions** sets the class type, local date, time, duration and capacity. Private training always has one spot. Overlapping classes are blocked. Only capacity can change while a class has active requests, and it must cover all held spots. Add dates as the original two weeks run out.
- **Training → Trainer Profile** controls the trainer's introduction, contact details, prices and experience levels. Replace the home page's featured image to update the portrait. The sample schedule uses Central time in `America/Chicago`.
- **Posts → Add Post** publishes a session photo. Write a caption as the post title, choose a featured image, add alt text in the Media Library and select one class category. Publish only images you have permission to share.
- The home page's Query Loop shows the six most recent class photos. Each photo leads to the next opening of that type. If there are no open spots, **Ask About the Next Class** prepares a question in the contact form.

## Reviews and messages

Choose **Write a review** and select a completed class. A fresh Playground includes three classes from yesterday. Add a rating and comment, then allow publication of the chosen display name and review. Use **Training → Reviews** to approve or reject it. Only approved reviews appear on the page. The initial reviews are marked as samples. The demo checks the class end time and leaves attendance verification to the trainer.

Send a question through **Ask the Trainer**, then open **Training → Messages** to read it. Contact messages and student email addresses stay out of public content.

This is a demo. Use fictional contact information. Bookings, feedback and messages live in the current Playground database. Separate Playground instances have independent calendars. Save your Playground to retain changes. There are no outbound email, text, payment or external calendar integrations.

## Run locally

From the repository root, run the following command and open [the studio](http://127.0.0.1:9400/).

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/personal-trainer-sessions/ --blueprint-may-read-adjacent-files --port=9400
```

To distribute the bundle, keep `blueprint.json` and `plugin/` at the root of the ZIP. If you have the ZIP, run only the second command from its directory.

```sh
(cd blueprints/personal-trainer-sessions && zip -X -r ../../personal-trainer-sessions.zip blueprint.json plugin -x '*.DS_Store')
npx @wp-playground/cli@latest server --blueprint=./personal-trainer-sessions.zip --port=9400
```

## Verify the workflow

Use a fresh, disposable Playground with the repository dependencies and Playwright Chromium or Google Chrome installed. Start the server, then run this test in another terminal. It creates a class, bookings, a review and a message.

Let the test open the site first so it can use the initial administrator sign-in. It creates a separate visitor session.

```sh
node blueprints/personal-trainer-sessions/smoke.mjs http://127.0.0.1:9400
```

The test uses separate visitor and trainer sessions. It checks gallery booking, simultaneous requests for one spot, private capacity, duplicate requests, stale session details, cancellation, waitlist promotion, review moderation and message privacy.

## Assets

The trainer, students, contact details and reviews are illustrative. All four photos were generated for this example. The local [Instrument Sans](plugin/fonts/instrument-license.txt) font uses the SIL Open Font License.
