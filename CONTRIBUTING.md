# Contribute a Blueprint

[Blueprints 101](./docs/index.md) explains how to build your first Blueprint. To share it, [open a pull request](https://github.com/WordPress/blueprints/compare).

## Where to submit your Blueprint

Choose one gallery based on what visitors come to do. Blueprints in either gallery can install plugins.

The file location determines which gallery lists your Blueprint. Changing `meta.categories` alone won't move it.

### Blueprints Gallery

Use the [Blueprints Gallery](https://wordpress.github.io/blueprints/gallery.html) for sites, apps, WordPress setups, and techniques that others in the community can use or adapt. For example, the [Theme Review Environment](./blueprints/theme-review-environment/blueprint.json) installs several plugins so contributors can review a theme.

Add `blueprints/<folder-name>/blueprint.json` and its assets. After your pull request is merged, automation builds [index.json](./index.json) from [blueprints/](./blueprints/). The Blueprints Gallery and WordPress Playground both use this index.

### Community Plugin Library

Use the [Community Plugin Library](https://wordpress.github.io/blueprints/plugins.html) when visitors come to try a particular plugin. A demo can include sample content, a custom page, or other plugins to show how it works. For example, the [WPForms demo](./plugins-user-contributed/wpforms-lite.json) opens the form builder.

1. Check the plugin slug. The library links the card title to `https://wordpress.org/plugins/<plugin-slug>/`. For [WPForms](https://wordpress.org/plugins/wpforms-lite/), the slug is `wpforms-lite`. If the plugin has no page there, the link won't work. Mention that in your pull request.
2. Add your Blueprint as `plugins-user-contributed/<plugin-slug>.json` and a screenshot as `plugins-user-contributed/<plugin-slug>.jpg`. CI doesn't create screenshots for this library. Put any other files your demo uses in `plugins-user-contributed/<plugin-slug>/`. [Include your Blueprint's files](#include-your-blueprints-files) shows how to load them.
3. If you started under `blueprints/`, move every file your Blueprint uses and delete the old folder in the same pull request.
4. From the repository root, run `npm ci` and then `npm run build-plugins`.
5. Include the generated change to [plugins-data/user-contributed.json](./plugins-data/user-contributed.json) in your pull request. After merge, your demo appears under **Community**.

## Include your Blueprint's files

For the Blueprints Gallery, keep the files your Blueprint uses in the same folder as `blueprint.json`. Reference them with raw URLs in the form `https://raw.githubusercontent.com/<owner>/<repo>/<branch>/<path>`. If you submit from a fork, use the fork's owner, repository, and branch so reviewers can load the files before merge. GitHub's `/blob/` links return HTML.

For example, put `content-export.xml` next to `blueprint.json` in `blueprints/woocommerce-subscriptions/`. This step loads the file from the `feature/woo-subscription` branch of `example-contributor/blueprints`.

```json
{
	"steps": [
		{
			"step": "importWxr",
			"file": {
				"resource": "url",
				"url": "https://raw.githubusercontent.com/example-contributor/blueprints/feature/woo-subscription/blueprints/woocommerce-subscriptions/content-export.xml"
			}
		}
	]
}
```

Validation checks that each file loads from the pull request's repository and branch or from upstream `trunk`. Files on the pull request branch must be in the same folder as the Blueprint. After merge, automation updates those URLs in `blueprints/` to point to upstream `trunk`.

For a plugin demo, put the files in `plugins-user-contributed/<plugin-slug>/`. Validation and the library index treat every JSON file directly in `plugins-user-contributed/` as a demo.

Load the files as `bundled` resources. Each path is relative to the Blueprint. Don't link to your branch, because automation doesn't update URLs in plugin demos. The link would break when the branch is deleted.

```json
{
	"steps": [
		{
			"step": "importWxr",
			"file": {
				"resource": "bundled",
				"path": "./example-forms/content.xml"
			}
		}
	]
}
```

To install a plugin with its runtime dependencies, you can also link to a GitHub release asset. Validation accepts both of these formats.

-   `https://github.com/OWNER/REPO/releases/download/TAG/ASSET`
-   `https://github.com/OWNER/REPO/releases/latest/download/ASSET`

By submitting a Blueprint, you agree to license it under [GPLv2 or later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html).

Indent JSON with tabs. The repository includes a [Prettier](https://prettier.io/) configuration and formats Blueprints after merge.

## Blueprint metadata

Both galleries require a title in `meta.title` and your GitHub username in `meta.author`. If you submit a new Blueprint on behalf of someone else, use their GitHub username. The username mismatch triggers a warning but does not block the pull request.

In the Blueprints Gallery, each Blueprint needs a unique title and must differ from the others outside `meta`. Use `meta.description` to explain what someone can try. The Community Plugin Library doesn't show descriptions.

## Choose a Blueprints Gallery category

The Blueprints Gallery uses the first entry in `meta.categories` for the card label and category filter. If you include categories, put the visitor's main activity first. Add searchable topics after it.

| Category | Main activity | Example |
| --- | --- | --- |
| Websites & Stores | Explore a finished site, its design or its content. | [Coffee Shop](./blueprints/brewcommerce/blueprint.json) |
| Apps | Use WordPress to do a task, such as editing slides or reading feeds. | [Slide Deck Studio](./blueprints/slide-deck/blueprint.json) |
| Getting Started | Learn to use Playground or build a first Blueprint. | [Playground Builder](./blueprints/playground-builder/blueprint.json) |
| WordPress Setup | Start with specific settings, sample data or a user role already in place. | [Login as an editor](./blueprints/login-as-editor/blueprint.json) |
| Developer Examples | Inspect and adapt code, commands or individual Blueprint steps. | [Create posts with WP-CLI](./blueprints/posts-via-wp-cli/blueprint.json) |
| Testing & Debugging | Test a release or experiment, review a theme or reproduce an issue. | [Theme Review Environment](./blueprints/theme-review-environment/blueprint.json) |

Slide Deck Studio belongs in Apps because visitors create and present slides. Someone searching for `Education` or `Block Editor` can still find it through its topics.

```json
{
	"meta": {
		"title": "Slide Deck Studio",
		"author": "fellyph",
		"categories": ["Apps", "Education", "Content", "Block Editor"]
	}
}
```

## Featured Blueprints

Maintainers add or remove folder names in [`FEATURED_BLUEPRINTS` in reindex_postprocess.py](./reindex_postprocess.py). For example, the entry for Soraia Yoga is `yoga-school`.

The index builder lists these Blueprints first in [index.json](./index.json), sets `featured` to `true` and adds the `Featured` label after the existing categories. The [Featured tab](https://wordpress.github.io/blueprints/gallery.html?filter=featured) uses this selection. Adding `Featured` to `blueprint.json` has no effect.

## App icons

The My Apps catalog includes any Blueprint with `Apps` anywhere in `meta.categories`. It can declare an icon for the My Apps App Store in an `app-meta.json` file next to `blueprint.json`. The `icon` is either a Dashicon name (`"dashicons-book"`), a short emoji, or a URL.

A Dashicon or emoji on its own sits on a plain white tile. Give it a look of its own with `icon_background` (a CSS colour or gradient), `icon_color` (the glyph colour) and `icon_shadow` (`true` for a soft glyph shadow, or a CSS `text-shadow` value):

```json
{
	"icon": "dashicons-food",
	"icon_background": "linear-gradient(135deg, #f7971e, #ffd200)",
	"icon_color": "#fff",
	"icon_shadow": true
}
```

Use the same values the plugin passes to the launcher (wp-app's `app_icon_background` / `app_icon_color` / `app_icon_shadow`), so the App Store tile and the installed app's tile match.

When the icon really lives in the plugin's own repository, point `icon` at it there — you don't need to vendor the file yourself:

```json
{
	"icon": "https://raw.githubusercontent.com/my-org/my-plugin/main/assets/icon.svg"
}
```

When your pull request touches a Blueprint whose `icon` names an upstream repository, a CI job fetches it and commits a local copy to your branch, the same way missing screenshots are filled in. Only the Blueprints your branch touches are synced. The catalog (`apps.json`) always serves that local copy, never the upstream URL directly, so the App Store isn't exposed to an upstream rename or deletion.

After that, a weekly workflow refetches every such `icon` and opens a pull request when the vendored copy has fallen behind, so the plugin repository stays the source of truth while this repository keeps serving the file. Run `npm run sync:app-icons` to do the same locally, or `npm run sync:app-icons -- --check` to report drift without writing.

If the icon has no upstream copy — it was drawn just for this repository — vendor it yourself and point `icon` directly at your own Blueprint directory on this repository's trunk instead:

```json
{
	"icon": "https://raw.githubusercontent.com/wordpress/blueprints/trunk/blueprints/my-app/icon.svg"
}
```

Design the icon with its own padding. Both the launcher and the App Store draw it at the full size of a rounded tile, and the App Store crops with `object-fit: cover`, so artwork that reaches the edge of its canvas loses its corners.

## Blueprint screenshots

For the Blueprints Gallery, include a screenshot alongside `blueprint.json`. For plugin demos, follow the [Community Plugin Library instructions](#community-plugin-library).

-   Add a JPEG named `screenshot.jpg` inside your Blueprint directory (for example, `blueprints/my-blueprint/screenshot.jpg`). JPEG keeps file sizes small and matches the automation that builds the site.
-   Shoot in a landscape aspect ratio (≈16:9) at about 1600–2000px wide so the preview stays sharp on Retina displays, and try to keep it under ~500 KB.
-   If you don't provide a screenshot, a CI job will generate one for you automatically. A blank install often makes for a poor screenshot; if your Blueprint directory also contains a `demo.json` — a Blueprint that installs the app and seeds it with sample content — the CI job runs that instead of `blueprint.json` so the screenshot shows the app in use.
-   The same CI job also takes a phone-width screenshot (390px wide, 2× scale) and saves it as `screenshot-mobile.jpg`. It's published in `index.json` as `screenshot_mobile_url`. To supply your own, add a JPEG with that name next to `blueprint.json`.

## Need help?

If you have questions or comments, [open a new issue](https://github.com/wordpress/blueprints/issues) in this repository.
