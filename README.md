# WordPress Blueprints Community Gallery

> [!IMPORTANT]
> Search the Blueprints Gallery by keyword or category to find a WordPress setup to try in Playground. For individual plugin demos, visit the Community Plugin Library. You can also [browse the gallery in Markdown](./GALLERY.md).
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

## How to contribute your Blueprint

To share your setup with the community, submit a pull request with your `blueprint.json` file and any assets it uses. The [contribution guidelines](./CONTRIBUTING.md) explain where to put your files and what metadata to include.

## Need help?

[Open an issue](https://github.com/wordpress/blueprints/issues) to ask a question, report a problem, or suggest an improvement to the gallery.
