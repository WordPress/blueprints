# WordPress Blueprints Community Gallery

> [!IMPORTANT]
> Search the gallery by keyword or category, browse individual plugin demos, or [view the gallery in Markdown](./GALLERY.md).
>
> [<kbd> <br> Browse the Blueprints Gallery <br> </kbd>](https://wordpress.github.io/blueprints/gallery.html) [<kbd> <br> Browse the Community Plugin Library <br> </kbd>](https://wordpress.github.io/blueprints/plugins.html)

[![Blueprints Gallery](./gallery-screenshot.jpg)](https://wordpress.github.io/blueprints/gallery.html)

## What are Blueprints?

A Blueprint is a JSON file that tells [WordPress Playground](https://wordpress.org/playground/) how to set up a WordPress site. It can install plugins and themes, configure site settings, and import starter content.

This Blueprint installs the Hello Dolly and Gutenberg plugins, logs you in automatically, and opens the **Plugins** screen in the WordPress dashboard.

```json
{
	"plugins": ["hello-dolly", "gutenberg"],
	"login": true,
	"landingPage": "/wp-admin/plugins.php"
}
```

<a href="https://playground.wordpress.net/#%7B%22plugins%22:%5B%22hello-dolly%22,%22gutenberg%22%5D,%20%22login%22:%20true,%20%22landingPage%22:%20%22/wp-admin/plugins.php%22%20%7D"><img src="playground-preview-button.svg" alt="Try it in Playground" width="220"></a>

Follow [Blueprints 101](https://developer.wordpress.org/playground/blueprints/tutorial/) to learn how to build and run your first Blueprint.

## Why use Blueprints?

-   **Try new themes and plugins** in Playground without changing your live site.
-   **Save time** by reusing a Blueprint to set up a new site with your favorite themes and plugins.
-   **Learn WordPress** by running a community Blueprint, editing its settings, and comparing the results.

## Gallery categories

Choose a category in the [Blueprints Gallery](https://wordpress.github.io/blueprints/gallery.html) based on what you want to do.

| Category | What you can do |
| --- | --- |
| [Websites & Stores](https://wordpress.github.io/blueprints/gallery.html?categories=Websites%20%26%20Stores) | Explore a finished site, portfolio, blog or online store. |
| [Apps](https://wordpress.github.io/blueprints/gallery.html?categories=Apps) | Use WordPress as a tool. For example, create and present slides with [Slide Deck Studio](./blueprints/slide-deck/). |
| [Getting Started](https://wordpress.github.io/blueprints/gallery.html?categories=Getting%20Started) | Learn how Playground works or build your first Blueprint. |
| [WordPress Setup](https://wordpress.github.io/blueprints/gallery.html?categories=WordPress%20Setup) | Start with WordPress configured for a language, user role or other setting. |
| [Developer Examples](https://wordpress.github.io/blueprints/gallery.html?categories=Developer%20Examples) | Study and reuse a technique, such as creating posts with WP-CLI. |
| [Testing & Debugging](https://wordpress.github.io/blueprints/gallery.html?categories=Testing%20%26%20Debugging) | Try a beta release, review a theme or diagnose a problem. |

[Featured](https://wordpress.github.io/blueprints/gallery.html?filter=featured) shows the maintainers' picks across all six categories.

## How to contribute your Blueprint

Submit reusable sites, apps, WordPress setups, and techniques to the [Blueprints Gallery](https://wordpress.github.io/blueprints/gallery.html). If the main goal is to try a particular plugin, submit the demo to the [Community Plugin Library](https://wordpress.github.io/blueprints/plugins.html).

[Choose where to submit your Blueprint](./CONTRIBUTING.md#where-to-submit-your-blueprint) before opening a pull request. Each gallery uses different filenames and a separate index.

## Need help?

[Open an issue](https://github.com/wordpress/blueprints/issues) to ask a question, report a problem, or suggest an improvement to the gallery.
