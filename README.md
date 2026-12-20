# Memphis e-shop

A bilingual (Greek / English) WooCommerce shop for **Memphis Slippers**, a shoe and slipper shop in Larisa, Greece.
It is built as a custom WordPress block theme plus a companion plugin, so the shop's look and its shop logic live in version-controlled code rather than in page-builder settings.

*Ηλεκτρονικό κατάστημα για το κατάστημα υποδημάτων Memphis στη Λάρισα: WooCommerce, ελληνικά και αγγλικά.*

<!-- Screenshots: put images in docs/screenshots/ and uncomment
![Home page](docs/screenshots/home.png)
![Product page with colour and size buttons](docs/screenshots/product.png)
![Size guide pop-up](docs/screenshots/size-guide.png)
-->

## Features

**Shopping**
- Colour and size chosen with buttons instead of drop-downs; sizes that are sold out in the chosen colour are disabled
- The colour shown on the shop card opens first on the product page, with its own photo gallery
- "Available in N colours" with colour dots on product cards
- Clear messages when something isn't picked ("Please pick a size") and an added-to-cart message that names the size and colour
- Size guide pop-up on every product page: size tables per category (the product's own one opens first), how to measure, printable foot measure
- 3D view for selected products (`<model-viewer>`)
- Courier choice in the cart (ACS, ELTA Courier, Geniki Taxydromiki, BOX NOW, pickup from the shop) with prices shown before checkout
- Products with lifestyle photos can be shown uncropped, next to the cut-out packshots

**Managed from wp-admin, no code needed**
- Opening hours, home page carousel and category tiles, shop details (address, phone, social links)
- Size tables, intro text and the size guide PDF
- Every editable text has Greek and English fields

**Content and SEO**
- Greek / English with TranslatePress, including the checkout's background requests
- `ShoeStore` structured data (JSON-LD) with address and opening hours, meta descriptions, image alt-text fallbacks
- Contact form with a reason drop-down, privacy consent and spam protection (honeypot, timing, rate limit)
- Seasonal snow and gentle scroll effects that respect `prefers-reduced-motion`

## Tech

- WordPress block theme (`wp-content/themes/memphis`) and plugin (`wp-content/plugins/memphis-shop`)
- WooCommerce variable products with `pa_colour` / `pa_size` attributes
- PHP 8, vanilla JavaScript + jQuery where WooCommerce expects it, no build step
- Local environment with [`@wordpress/env`](https://www.npmjs.com/package/@wordpress/env) (Docker)
- Tests: a small plain-PHP unit test runner, Node's built-in test runner for the JavaScript logic, Playwright for end-to-end checks

## Run it locally

Needs Docker and Node.js 18+.

```bash
npm install
npm run env:start        # WordPress at http://localhost:8888  (admin / password, local only)
```

Then activate WooCommerce and TranslatePress if they aren't already, and add a few variable products with `Χρώμα` (colour) and `Μέγεθος` (size) attributes.

## Tests

```bash
npx wp-env run tests-cli php wp-content/plugins/memphis-shop/tests/unit/run.php   # PHP unit tests
node --test wp-content/plugins/memphis-shop/tests/js/                              # JavaScript tests
npm run test:e2e                                                                   # Playwright
```

## Project layout

```
wp-content/themes/memphis/
  templates/, parts/        block templates (header, footer, shop, product …)
  inc/                      hours, carousel, home tiles, SEO, size guide, contact form
  assets/                   CSS and the scroll / snow effects
wp-content/plugins/memphis-shop/
  src/                      colour count, variation buttons, default colour, cart message, full-photo cards …
  assets/                   front-end JavaScript and CSS
  content/tools/            one-off WP-CLI scripts used to set up and update the catalogue
  tests/                    unit/ (PHP) and js/ (Node)
```

Product photos, uploads and database exports are not part of this repository.

## License

GPL-2.0-or-later, like WordPress and WooCommerce. See [LICENSE](LICENSE).
`<model-viewer>` is © Google, Apache-2.0.
