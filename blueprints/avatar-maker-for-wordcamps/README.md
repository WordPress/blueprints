# Avatar Maker for WordCamps

Make a square profile image with your photo, event artwork and role. Start with [WordCamp Europe in Málaga](https://europe.wordcamp.org/2027/) or [WordCamp Asia in Penang](https://asia.wordcamp.org/2027/), or choose **My own event…**. Both sample designs are unofficial. The role is self-reported.

![Avatar Maker with the Málaga sample and Attendee selected](screenshot.jpg)

1. Choose **Attendee**, **Speaker**, **Organizer** or **Volunteer**.
2. Select **Choose photo**, then zoom in and drag the image or use the position sliders. The sample portrait works too.
3. Keep the sample pattern or choose your own background. A square image with the details near the edges works best. The editor crops rectangular images to a centered square.
4. Turn on **Round crop** to check how a profile service might display the image. **Download PNG** always saves a 1080 × 1080 square.

## Share a background

Use **Download background only** to save the artwork without a portrait, event name or role. Send that PNG to other participants and ask them to pick the same event and load the file with **Choose background**. They can add their own photos and roles.

## What stays on the device

The editor accepts PNG, JPEG and WebP files up to 12 MB and 50 megapixels each. It processes them in the browser without uploading them to WordPress. Switching events keeps your images. **Use demo art** restores the pattern for the selected event.

Download your PNG before reloading or leaving. A reload clears your images and adjustments. When session storage is available, the tab remembers the event selection and one custom event's name, city and dates.

## Run locally

From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/avatar-maker-for-wordcamps --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/avatar-maker-for-wordcamps/index.html` at the local address the CLI prints. Keep the bundled `plugin` directory next to `blueprint.json` when copying this example.

With the plugin active, use **Open tool** on the WordPress Plugins screen or add `[wp_event_avatar_maker_for_wordcamps]` to a Shortcode block. The plugin leaves the site’s theme and home page unchanged.

## Credits

The code and original geometric patterns are GPL-2.0-or-later. The AI-generated sample portrait comes from [Slide Deck Studio](../slide-deck/README.md#add-a-speaker-photo). The bundled [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
