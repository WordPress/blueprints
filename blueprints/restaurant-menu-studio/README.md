# Restaurant Menu Studio

Choose one of six designs, edit it in the WordPress block editor and download a standalone HTML menu. The Blueprint installs the Menu Studio block theme and creates six draft Pages. It installs no plugins.

![Six restaurant menus in the studio](screenshot.jpg)

## Edit a menu

1. Open a design to preview it, or select **Edit** in the gallery.
2. Replace the restaurant heading, dishes, descriptions, prices and hours. The Page title labels the document in WordPress. The first heading names the restaurant on the menu.
3. In List View, duplicate or move a **Menu item** group to keep its dish, price and description together.
4. Save the draft. Choose **Preview menu** in the editor notice to check the layout.
5. Save the Playground in your browser or export a backup to keep your drafts.

To create another menu, open a new Page and choose **Patterns → Restaurant menus** in the block inserter. Insert one pattern, name the Page and save it. The saved menu appears in the gallery. The six patterns remain available even after you edit the starter drafts.

| Pattern | Example | Design |
| --- | --- | --- |
| Pub | The Stag | Dark green, gilt frame and a stag crest |
| Brunch | Sunny Side | Red checkerboard, yellow paper and a smiling sunrise |
| Coffee house | Daybreak | Blue type, condensed lettering and a coffee cup |
| Vegan | Wildleaf | Leaf print, curved masthead and lime green paper |
| Classic | Bellini | Italian serif lettering and an inset wine-red border |
| Modern | Forma | Oversized type, numbered sections and a geometric mark |

## Download and share a static menu

Choose **Download HTML** in the editor, on the preview or beside a design in the gallery. On smaller screens the gallery button says **Download**. Each file contains the last saved version of one menu, so save your edits first.

- Open the downloaded file in a browser to read or print it offline. Its layout, fonts and illustrations are embedded.
- Share the file directly or upload it to your website. Downloading a menu leaves your WordPress draft private.
- After editing the menu, download a fresh copy and replace the old file wherever you shared it.

The export supports the starter text layouts and basic text formatting. It omits added images, interactive blocks and scripts. Keep your Playground or a backup for future block editing.

## Run locally

From the repository root, start a disposable Playground with the bundled files.

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/restaurant-menu-studio --blueprint-may-read-adjacent-files --login
```

With the repository dependencies and Playwright Chromium installed, run the browser checks against that local instance.

```sh
node blueprints/restaurant-menu-studio/tests/smoke.mjs http://127.0.0.1:9400/
```

The test validates the blocks and patterns, exercises all three download locations and compares all six offline menus with their previews. Set `CHROMIUM_PATH` to use a specific Chromium executable.

## Assets and licensing

- The theme and starter menus are GPLv2 or later.
- The Latin WOFF2 fonts use the SIL Open Font License. [Rye](https://fontsource.org/fonts/rye), [Bricolage Grotesque](https://fontsource.org/fonts/bricolage-grotesque), [Fraunces](https://fontsource.org/fonts/fraunces) and [DM Serif Display](https://fontsource.org/fonts/dm-serif-display) come from Fontsource. Anton comes from the repository's [Stylish Press theme](../stylish-press/stylish-press-theme/assets/). Each license is included in `menu-studio/fonts/`.
