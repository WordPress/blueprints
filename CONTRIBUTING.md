# Contribution Guidelines

We encourage you to contribute your own Blueprints to this repository!

## Build your first Blueprint

Not sure how? Check out the [Blueprints 101](./docs/index.md).

## Submit your Blueprint to this repository

To keep the submission process smooth, please follow these guidelines:

Submit [a Pull Request (PR)](https://github.com/adamziel/blueprints/pulls) with your Blueprint. Consult this page [Creating a pull request](https://docs.github.com/en/pull-requests/collaborating-with-pull-requests/proposing-changes-to-your-work-with-pull-requests/creating-a-pull-request) if you need a refresher on the process.

The PR should contain:

-   A single `blueprint.json` file under the path `blueprints/your-blueprint-name/blueprint.json` (like [the examples here](https://github.com/wordpress/blueprints/tree/trunk/blueprints)).
-   All the static files (WXR, ZIP, JPG, etc.) your Blueprint references. Load each file from the pull request's repository and branch with a URL following the `https://raw.githubusercontent.com/${user}/${repo}/${branch}/${path}` pattern. For a pull request from a fork, `${user}/${repo}` is the fork—not `WordPress/blueprints`—because the branch and file do not exist upstream until the pull request is merged. Use `raw.githubusercontent.com`, not a `github.com/.../blob/...` page, which returns HTML instead of the file.

For example, to load `content-export.xml`, create a `blueprints/woocommerce-subscriptions` directory containing:

-   A `blueprints/woocommerce-subscriptions/blueprint.json` file
-   A `blueprints/woocommerce-subscriptions/content-export.xml` file

If the pull request comes from `example-contributor/blueprints` on the `feature/woo-subscription` branch, reference the file as follows:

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

Pull request validation checks that raw URLs use the exact head repository and branch, or upstream `trunk`, and can be fetched. URLs from the pull request branch must point to files inside the same Blueprint directory. Fetchable GitHub release assets are also allowed, using either `https://github.com/OWNER/REPO/releases/download/TAG/ASSET` or `https://github.com/OWNER/REPO/releases/latest/download/ASSET`, so plugins can install built releases with their runtime dependencies. After a pull request is merged, repository automation rewrites fork and feature-branch attachment URLs to the upstream `trunk` form.

By submitting a Blueprint, you agree to license it under [GPLv2 or later license](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html).

Make sure to correctly indent your Blueprints using tabs using a code formatter like [Prettier](https://prettier.io/). This repository ships a `.prettierrc` file you could use. This is mostly to help the reviewers understand your Blueprint better. Every accepted and merged Blueprint will automatically be re-formatted using the `.prettierrc` file.

## Blueprint metadata

Each Blueprint should include metadata within the top-level "meta" key of the `blueprint.json` file. Note that metadata is not required for all Blueprints, only for Blueprints submitted to this gallery.

Here's what's required:

-   **Title:** a clear and concise name for your Blueprint.
-   **Author:** your GitHub username, to let others know who created the Blueprint.

Optionally, you can add:

-   **Description:** a brief explanation of what the Blueprint offers.
-   **Categories:** put the primary gallery category first in `meta.categories`. Add topics such as `WooCommerce`, `Education` or `WP-CLI` after it. Visitors can search for these topics and follow existing topic links.

Choose the primary category based on what a visitor can do with the Blueprint.

| Category | Use it for |
| --- | --- |
| Websites & Stores | Explore a finished site, portfolio, blog or shop. |
| Apps | Use WordPress for a task such as planning a trip or reading feeds. |
| Getting Started | Learn to use Playground or build a first Blueprint. |
| WordPress Setup | Reuse a site configuration, such as a language, user role or shipping method. |
| Developer Examples | Study and adapt code, commands or individual Blueprint steps. |
| Testing & Debugging | Test a release, review a theme or diagnose a problem. |

If the main purpose is to preview one plugin, submit `plugins-user-contributed/<plugin-slug>.json` and a matching `<plugin-slug>.jpg` for the [Community Plugin Library](https://wordpress.github.io/blueprints/plugins.html). Run `npm run build-plugins` to update its index. Examples that teach a technique using a plugin belong in the main gallery. For example, a Gutenberg preview goes in the plugin library, while a Blueprint that enables a Gutenberg experiment belongs in Testing & Debugging.

Here's an example:

```json
{
	"meta": {
		"title": "WooCommerce Developer Environment",
		"description": "A local development environment for WooCommerce that includes WP-CLI.",
		"author": "zieladam",
		"categories": ["WordPress Setup", "WooCommerce", "developer environment"]
	}
}
```

Pull request validation also checks that:

-   `meta.title` and `meta.author` are present and not empty.
-   The Blueprint is not a copy of another one in the gallery: its title must be unique, and its content outside of `meta` must differ.
-   `meta.author` of a new Blueprint matches the GitHub username of the person who opened the pull request. A mismatch only produces a warning, because you may be submitting on behalf of someone else.

## Featured Blueprints

Maintainers choose which Blueprints to highlight by editing the folder names in `FEATURED_BLUEPRINTS` in [reindex_postprocess.py](./reindex_postprocess.py). The index builder puts those entries first in [index.json](./index.json), sets `featured` to `true`, and appends `Featured` to their categories. The [Featured tab](https://wordpress.github.io/blueprints/gallery.html?filter=featured) uses the same selection.

Choose a primary category for your Blueprint as usual. The index builder manages the `Featured` label, so adding it to a submission has no effect.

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

To help your Blueprint stand out in the gallery, include a screenshot alongside `blueprint.json`:

-   Add a JPEG named `screenshot.jpg` inside your Blueprint directory (for example, `blueprints/my-blueprint/screenshot.jpg`). JPEG keeps file sizes small and matches the automation that builds the site.
-   Shoot in a landscape aspect ratio (≈16:9) at about 1600–2000px wide so the preview stays sharp on Retina displays, and try to keep it under ~500 KB.
-   If you don't provide a screenshot, a CI job will generate one for you automatically. A blank install often makes for a poor screenshot; if your Blueprint directory also contains a `demo.json` — a Blueprint that installs the app and seeds it with sample content — the CI job runs that instead of `blueprint.json` so the screenshot shows the app in use.
-   The same CI job also takes a phone-width screenshot (390px wide, 2× scale) and saves it as `screenshot-mobile.jpg`. It's published in `index.json` as `screenshot_mobile_url`. To supply your own, add a JPEG with that name next to `blueprint.json`.

## Need help?

If you have questions or comments, [open a new issue](https://github.com/wordpress/blueprints/issues) in this repository.
