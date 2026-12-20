# Memphis Slippers e-shop

WooCommerce shop for Memphis Slippers, Larisa: the `memphis` block theme and the `memphis-shop` plugin.

## Run it on your computer (Windows)

You need **Docker Desktop** (running) and **Node.js 20+**.

```powershell
npm install
npx playwright install chromium
npm run env:start          # WordPress at http://localhost:8888  (admin / password)
npm run setup              # categories, sizes, shipping methods, cash on delivery, shop pages
npm run seed               # two demo products for the tests (local only, never on the live shop)
```

## Tests

```powershell
npm run test:unit          # plain PHP + JS logic tests
npm run test:php:install   # once: installs PHPUnit inside the container
npm run test:php           # WordPress/WooCommerce integration tests
npm run test:e2e           # browser tests, phone (390 px) and desktop (1280 px)
```

Send the output of any failing run to Claude.

## What lives where

| Path | What it does |
| --- | --- |
| `wp-content/themes/memphis/` | Look and layout: colours, self-hosted fonts, homepage, product and category pages, header, footer |
| `wp-content/plugins/memphis-shop/src/Setup.php` | `wp memphis setup`: store settings, categories, size/colour attributes, shipping zone Greece, COD, shop pages |
| `.../config/store.json` | The data setup uses: edit categories, sizes, colours, shipping names, page texts here |
| `.../src/PaymentRules.php` | WooCommerce → Κανόνες πληρωμής: which payment methods each delivery method allows |
| `.../src/ModelViewer.php` | 3D view: on a product, set "Μοντέλο 3D (.glb)" to the Media Library ID of the scan |
| `.../src/VariationButtons.php` + `assets/` | Size and colour as buttons, sold-out sizes crossed out |
| `.../src/Demo.php` | `wp memphis seed-demo`: test products |

## Still to do

- Translation plugin (WPML or Polylang + WooCommerce add-on) and English texts
- Payment provider (card + IRIS) and BOX NOW plugins with your account keys
- Shipping prices and the payment-rules grid, after the courier quotes
- Cookie banner, myDATA receipts (ask the accountant)
- Real texts on the shop pages (marked [ΚΕΙΜΕΝΟ]), photos, products
