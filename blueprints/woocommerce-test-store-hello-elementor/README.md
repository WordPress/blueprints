## WooCommerce Store (Hello Elementor)

Flipside is a Berlin record shop you can edit in Elementor and shop in
WooCommerce. It runs on Hello Elementor with just those two plugins. The
store opens on its homepage with the WordPress administrator signed in.
No Elementor account, Pro license or external audio service is required.

### Start editing

Select **Edit with Elementor** in the blue area of the WordPress toolbar.
On narrow screens, look for the Elementor icon. Open **Structure** to
find the three sections by name.

- **Featured record** — Select **Record details → Release title** to try
  changing the heading. Select the outer container and open **Style →
  Background** to change the orange. The sleeve links to the product.
- **Listening station** — Play the eight-second preview on the homepage.
  To switch tracks, upload an MP3 in **Media**, copy its file URL into the
  **Audio preview** shortcode and change the artwork, title and button link.
  Insert **Flipside listening station** from **My Templates** to reuse the
  section on another page in this store. Each copy can be edited separately.
- **Record catalog** — The WooCommerce Shortcode widget lists the first
  three products. Change prices and stock under **Products**. To feature
  a different record, also update the hero copy, sleeve, product link and
  product ID in **Live price and cart button**.

Select **Publish** in Elementor to save your edits, then preview the page.

### Try the store

- Select the sleeve to open **Phase Shift**, or add the LP to your cart
  directly from the homepage. Visit **Shop** to compare its regular price
  with the sale price on **After Hours**.
- Proceed to checkout using fictional details. Free shipping applies to
  physical records. **Test order** uses WooCommerce's offline bank transfer
  method. No payment is collected. Sign out to try guest checkout.
- **Loop Form** is a virtual product with a one-bar WAV loop. To test its
  download, order it while signed in, then mark the order **Completed** in
  **WooCommerce → Orders**. Open **My account → Downloads**.

### Run locally

From the repository root, run the following command on a fresh Playground.
Keep the PHP, CSS and assets alongside the JSON so Playground can resolve
the bundled files.

```sh
npx @wp-playground/cli server \
  --blueprint=blueprints/woocommerce-test-store-hello-elementor/blueprint.json \
  --blueprint-may-read-adjacent-files
```

The Blueprint configures the site title before activating Elementor, then
runs [setup.php](setup.php) once. It creates the products, pages, menu and
Elementor document, and installs [store.css](store.css) as the theme's
Additional CSS. The artwork and loop are original demo assets. Headings
use local Impact when available, with [Anton](https://github.com/google/fonts/tree/main/ofl/anton)
as the bundled [OFL-licensed fallback](assets/OFL.txt).

### Change the test configuration

Edit a copy of [blueprint.json](blueprint.json) and launch it in a fresh
Playground. The former Astra and US store can be tested independently or
together with these changes.

- **Theme** — Change `installTheme.themeData.slug` from `hello-elementor` to
  `astra`. Keep Elementor active. The theme controls the header, navigation
  and footer, so their appearance will differ.
- **Store locale** — In `setSiteOptions.options`, replace the values below
  for US dollars and US units. These options control store formatting and
  location. The WordPress interface remains in English.

| Option | Germany | United States |
| --- | --- | --- |
| `woocommerce_currency` | `EUR` | `USD` |
| `woocommerce_currency_pos` | `right_space` | `left` |
| `woocommerce_price_thousand_sep` | `.` | `,` |
| `woocommerce_price_decimal_sep` | `,` | `.` |
| `woocommerce_default_country` | `DE:BE` | `US:CA` |
| `woocommerce_store_address` | Torstrasse 1 | 660 4th Street |
| `woocommerce_store_city` | Berlin | San Francisco |
| `woocommerce_store_postcode` | `10119` | `94107` |
| `woocommerce_weight_unit` | `kg` | `lbs` |
| `woocommerce_dimension_unit` | `cm` | `in` |

WooCommerce installs from WordPress.org by default. To test a specific
release, replace its `pluginData` with a `url` resource pointing to
`https://downloads.wordpress.org/plugin/woocommerce.<version>.zip`.
For a nightly build, use
`https://github.com/woocommerce/woocommerce/releases/download/nightly/woocommerce-trunk-nightly.zip`.
