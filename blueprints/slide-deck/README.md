# Slide Deck Studio

Pick an **Example deck** and click a thumbnail. Try different **Deck styles** on that slide. For example, open Developer Talk, select the code slide and switch between Terminal and Minimal. The text, image and slide order stay the same.

Choose **Expand** for a larger preview. Swipe or use the arrow keys to browse. Home and End take you to the first and last slides. **Close** or Escape returns to the same slide in the gallery. You can try all six decks and five styles before creating a draft.

Choose **Use template** to edit a copy in WordPress. **New blank deck** starts with a single title slide. Both use the selected style.

The **Quick guide** link jumps to the instructions below the gallery. Open **How to save locally** there for Playground storage and backup steps.

![Slide Deck Studio with the current slide, a strip of thumbnails and five style choices](screenshot.jpg)

## Practice your first talk

Select **First Lightning Talk** for a six-slide example inspired by [speaker training on Learn WordPress (Portuguese)](https://learn.wordpress.org/lesson-plan/treinamento-de-palestrantes/). Introduce the problem, demonstrate one change and ask the audience how they could apply it. Open **Quick guide** for a rehearsal exercise.

### Bring in a Talk Rehearsal plan

1. Open [Talk Rehearsal in Playground](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2FWordPress%2Fblueprints%2Ff441f0f706bb20daa78a8ebcf323a49b3eef5160%2Fblueprints%2Ftalk-rehearsal%2Fblueprint.json). In **Timing**, choose **Export plan (.json)**. Keep your separate **Save file** backup private.
2. In Slide Deck Studio, choose **Import plan**. Select the JSON file (up to 32 KB), check the outline and timing, then choose a deck style.
3. Choose **Create draft from plan**. You get a cover, an optional learning objectives slide and one editable slide per section. The original deck and file stay unchanged. The draft keeps the plan fields in private post metadata. They are excluded from the REST response.

## Edit and present

1. Rename the presentation and edit its blocks. The presentation title identifies the draft in **My presentations**. Edit the heading on the first slide to change what the audience sees.
2. Open **List View**. Each named Group is a slide. Duplicate, reorder or remove whole groups here.
3. In the block inserter, open **Patterns → Slides**. Insert a layout beside the other top-level groups. Keep text, images and other blocks inside a slide. A nested group belongs to the slide that contains it.
4. Save the draft. In the editor’s options menu, choose **Slide Deck Studio** to return to the gallery. You can also use **Presentations → Template gallery** in the dashboard.
5. The gallery shows your ten most recently edited decks. Use **View all presentations** for older work. Choose **Preview** to scroll through a deck. Select **Present** for one slide at a time. Select the slide counter to jump to a heading, use the arrow buttons, swipe left or right, or use the keyboard.

### Reuse a layout or an entire talk

Insert **Patterns → Slides → Five-slide talk** to add five independent Groups. Each layout is also available on its own.

| Pattern | What to edit |
| --- | --- |
| Opening slide | Event, title and speaker name |
| Speaker introduction | Photo, name and short bio |
| Title and text | One idea and a short explanation |
| Questions and discussion | A question to get the audience talking |
| Closing and contact | Name, sign-off, email and a link to a resource or social profile |

For two more layouts, open **Minimal** in the gallery and try slides 5 and 7, or insert either pattern from **Patterns → Slides**.

- **Text and photo** pairs a heading and short paragraph with a replaceable Image block. Choose **Replace** on the photo and update its alternative text. The sample photo comes from Twenty Twenty-Four.
- **Bullet points** uses a WordPress List block. Press Enter to add a point or use List View to move individual items.

Select each sample link and edit both its text and destination. The example email addresses are placeholders. Keep the `mailto:` prefix for email links.

In the editor’s presentation settings, expand **Slide Deck Studio** and change **Deck style**. Existing slides and newly inserted patterns share the design. Save the draft to keep it. **Original slide styles** removes the deck-wide setting and shows any styling saved in the Groups themselves.

### Slide transitions

In the block editor, open the presentation settings, expand **Slide Deck Studio**, choose **Slide transition** and save the deck. The default is **None**. **Fade** crossfades the slides, **Slide** follows the navigation direction and **Zoom** brings the next slide into focus.

To try an effect without changing the saved setting, use **Transition** beside **Present** in the preview. It applies to button, keyboard and swipe navigation. With reduced motion enabled, in browsers without the View Transitions API or with a single slide, the picker stays hidden and navigation is instant. Scrolling and PDF export stay static.

### Presentation shortcuts

| Key | Action |
| --- | --- |
| Right arrow or Page Down | Next slide |
| Left arrow or Page Up | Previous slide |
| Home or End | First or last slide |
| Escape | Exit to the current slide in the scrolling preview |

Fullscreen appears when supported by the browser and the embedding page. You can collapse the Playground Dock to give the slides more room. Choose **Save as PDF** in the scrolling preview to open the print dialog. Use landscape orientation, background graphics, no margins or headers, and check the page breaks. The starters use a 16:9 canvas. Split long content across slides if it overflows.

## Add a speaker photo

Every starter includes a speaker introduction. **Speaker Spotlight** opens with it. In the other examples, choose **Next slide** to preview it after the cover. For a blank or existing deck, insert **Patterns → Slides → Speaker introduction**.

Select the portrait, choose **Replace** in the image toolbar and upload your photo or pick one from the Media Library. Use a centered, square headshot. Update the alternative text, name and bio, then edit the cover separately if it also lists the speaker. The starters share an AI-generated sample portrait and use fictional speakers.

## Reuse and share a template

Select a slide group in List View, open its three-dot menu, choose **Create pattern**, give it a name and turn off **Synced**. Insert your saved layout from the pattern inserter. Editing an inserted copy leaves the original intact.

Select two or more adjacent slide groups together to save a deck. Your published, unsynced patterns made entirely of top-level slide groups appear under **My templates** on the homepage. Pick one to create a fresh draft with the gallery’s selected style. The pattern stores your blocks and the draft stores its own design. A single slide stays available in the inserter.

To share a layout, open the pattern manager in **Appearance → Editor → Patterns** and use the pattern’s **Export as JSON** action. Import that JSON in another Slide Deck Studio Playground using the pattern manager. Include any media separately. The pattern file holds the blocks, while the plugin supplies the presentation styles and controls.

## Keep your work

Save edits in WordPress first. **Save locally** opens a guide to [Playground’s storage controls](https://developer.wordpress.org/playground/handbook/troubleshooting/). The Dock belongs to the Playground website.

- **Browser** — Click **Autosaved** or **Unsaved** in the Dock, choose **Save in browser storage**, and save. Use **Your Playgrounds** in the same browser profile to reopen the saved site. Launching the original Blueprint again creates a fresh site. Browser data can be cleared or evicted.
- **Folder** — Where supported, choose **Save in a local directory** instead. Select a dedicated empty folder and grant write access. Files with matching names can be overwritten.
- **Backup** — Choose **Export → Download as .zip**. This includes the site database, drafts, templates, media and plugins. Keep it private. To restore, use **New Playground → Import zip**. If the gallery asks you to sign in, reopen the imported site from **Your Playgrounds** and use the WordPress account for that site.

A PDF is a presentation copy. Keep a ZIP if you want to resume editing on a different device.

## Run locally

From the repository root with Node.js 20.18 or later, run the following command and open the URL the CLI prints.

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/slide-deck --blueprint-may-read-adjacent-files
```

The CLI serves a disposable WordPress site. Test the Dock and storage options on the Playground website. Keep the plugin directory next to `blueprint.json` when copying the Blueprint. The bundled resources resolve relative to it.

## Contribute a design

- Add a starter to `starters()` in `plugin/patterns.php`. Each slide lists its layout identifier followed by its fields in the order shown in `layouts()`. The gallery renders the first slide as the cover.
- Add a style to `designs()` and group its rules in `plugin/slides.css`. The editor and presentation use `data-design` on each Group. The gallery swatch uses `pg-<slug>`. Styles work with every starter.
- For a new layout, add the label and example fields in `layouts()`. The shared `slide()` function generates the named Group and inner core blocks. Keep the `pg-slide` class and make sure the markup round-trips through the block editor. The gallery reuses the static HTML without block delimiters. Use the same HTML for the gallery and editor.
- Keep the gallery, preview and editor changes scoped to the studio. If you add a runtime file, include its bundled resource in the Blueprint.
- Check every starter and the blank deck in a fresh Playground. Change the style on a middle slide, save and reopen the deck. Check that the selected design persists and the slide content stays intact. Verify the block editor shows no invalid blocks, create an unsynced multi-slide pattern, reuse it and confirm the source stays unchanged. Test keyboard and touch navigation, print page counts, and reopening a saved site.

Inspired by [WordPress/blueprints issue #46](https://github.com/WordPress/blueprints/issues/46) and the [Playground for Site Builders presentation](https://github.com/adamziel/playground-sites) by Anne McCarthy and Adam Zieliński. This Blueprint uses original sample decks, Twenty Twenty-Four and native WordPress blocks. Licensed under GPL-2.0-or-later. The gallery bundles the [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) under the [SIL Open Font License](plugin/OFL.txt).
