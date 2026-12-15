# Popup field guide

Open the demo and select **Open a popup** or the mountain photo. Both use the same CSS selector, `.open-demo`. Close the dialog with Escape or the close button.

- **Hover** over the hint button or tab to it and press Enter or Space. Move the pointer away or press Escape to dismiss the hint.
- **Wait** 15 seconds after the page loads to see a fixed banner. Dismiss it before trying the next popup.
- **Open a note** and scroll. Compare the attached note with the fixed banner and the modal dialog.
- **Go to photo** to bring the forest into view. The scroll trigger fires once per page load.

Use **Edit Page** in the WordPress toolbar to change a popup block, save the page and test the result. The guide includes examples of customizing the close button in JavaScript and PHP.

## How the Blueprint works

1. Install MakeITeasy Popup and MakeITeasy Back to Top from WordPress.org. Install Twenty Twenty-Four and activate its [bundled child theme](assets/twentytwentyfour-child.zip).
2. Extract [the media archive](assets/2024.zip) into `/wordpress/wp-content/uploads`. Keep the year and month directories intact so the file paths match the WordPress export.
3. Replace the child theme’s front-page template in Playground so the guide supplies its own heading. Load [the guide stylesheet](assets/guide.css) as the theme’s custom CSS.
4. Copy the [WordPress export](assets/makeiteasypopupblock.WordPress.2024-06-20.xml) to Playground’s temporary filesystem. Resolve image sources against the current site’s uploads URL before importing the file with `importWxr`. This lets the front end and block editor use the same media.
5. Find the imported page by its slug, `popup-field-guide`, and set it as the static front page. The importer can assign different IDs on different installations.
