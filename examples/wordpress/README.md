# WordPress plugin

A drop-in plugin that **consumes** the local PHP library (`packages/php`) — County → Locality → Area, REST drill-down, a post metabox, WooCommerce store address, and checkout meta.

This is **not** on WordPress.org. GitHub releases attach a self-contained zip (`kenya-locations-wordpress-*.zip`) with `vendor/` already inside. Installation steps are in [`readme.txt`](readme.txt).

## What it adds

- `GET /wp-json/kenya-locations/v1/counties`
- `GET /wp-json/kenya-locations/v1/counties/{codeOrName}/localities`
- `GET /wp-json/kenya-locations/v1/localities/{name}/areas?county=`
- `GET /wp-json/kenya-locations/v1/search?q=&type=&limit=`
- Shortcode `[kenya_location]`
- Metabox on posts and pages (county code + locality / area names)
- WooCommerce **Store Address** (Settings → General): locality + area under Country / State
- WooCommerce **Checkout block**: State is the county, and a Location and Area select narrow to it (WooCommerce's additional checkout fields plus a small filter script). Shown on the order confirmation page too.
- WooCommerce classic checkout (`[woocommerce_checkout]`): County → Location → Area when the country is Kenya (WooCommerce State is hidden)
- WooCommerce **My Account → Addresses**: County → Location → Area on the billing and shipping address forms. The choice is saved to the customer (the same storage the Checkout block uses), so the classic checkout and the Checkout block start from the saved address
- WooCommerce shipping method **Delivery by location**: rates per county, locality or area (see below)

The Checkout block is no longer replaced with the classic checkout. WooCommerce select options are static, so the block has one Location select and one Area select that list every place in Kenya; a small script (`assets/js/block-location-filter.js`) shows only those of the chosen County and Location and clears a choice that stops matching, and the server drops mismatched pairs. Electoral constituency/ward fields are not used here.

WooCommerce stores Kenya counties as `KE01`…`KE47`, which are **not** IEBC codes. The script reads the state **label** (the county name) when loading localities.

## Delivery by location

Add **Delivery by location** to a shipping zone (WooCommerce → Settings → Shipping → zone → Add shipping method). Rates are one rule per line; the most specific match wins (area, then locality, then county):

```
# comments start with #
county: Nairobi = 300
locality: Karen = 250                 # or locality: Nairobi/Karen = 250
area: Karen/Hardy = free              # or area: Nairobi/Karen/Hardy = free
county: Lamu = unavailable
Mombasa = 800                         # a bare name is a county
```

A cost is a number, `free` or `unavailable`. **Other places** decides what happens when no rule matches: offer no delivery, or charge the fallback cost. Lines that don't parse (unknown county, locality or area) are listed under the field when you reopen the method.

It works on both the Checkout block and the classic checkout. The block checkout waits a few seconds after a change before it saves the address, so the price can take a moment to update. `docker/setup.sh` seeds a Kenya zone with sample rates and a customer (`shopper` / `shopper`, dev only) for the account tests.

## Install from a release

1. Open the [GitHub release](https://github.com/davidamunga/kenya-locations/releases) and download `kenya-locations-wordpress-*.zip`.
2. WordPress → **Plugins → Add New → Upload Plugin**.
3. Activate **Kenya Locations**. Requires PHP 8.2+.

## Develop in this repo

From the monorepo root:

```bash
cd examples/wordpress
composer install
composer test
composer zip    # writes dist/kenya-locations-wordpress-{version}.zip
```

Symlink this folder into `wp-content/plugins/kenya-locations` on a local WordPress 6.4+ site (PHP 8.2+). Activate **Kenya Locations**.

```
[kenya_location]
```

```php
$nairobi = kenya_locations()->county('Nairobi');
$localities = kenya_locations()->localitiesInCounty('Nairobi');
$areas = kenya_locations()->areasInLocality('Karen', 'Nairobi');
```

Post meta keys: `_kenya_county`, `_kenya_county_name`, `_kenya_locality`, `_kenya_area`.

Store address options: `woocommerce_store_locality`, `woocommerce_store_area`. These appear on **WooCommerce → Settings → General** when Country / State is Kenya.

## Local WordPress + WooCommerce (Docker)

A throwaway stack in [`docker/`](docker/) for manual and exploratory testing. Needs Docker and Composer on the host.

```bash
cd examples/wordpress
composer dev:up      # installs deps, starts WordPress 7 + MariaDB, seeds WooCommerce
composer dev:down    # stop (data kept)
composer dev:reset   # stop and wipe the DB and WordPress volumes
composer dev:logs    # tail the WordPress container
```

Then open <http://localhost:8888> (admin: `admin` / `admin`). Set `WP_PORT` to change the port. The store is seeded for Kenya (KES, cash on delivery, Kenya only) with one product, so add it to the cart and go to `/checkout`.

The plugin folder is bind-mounted, so edits on the host show up on reload. `composer dev:up` is idempotent. Dev only: the credentials are public and the site is bound to `127.0.0.1`.

**Email** goes to [Mailpit](https://mailpit.axllent.org/) instead of the internet: open <http://localhost:8025> (`MAILPIT_PORT` to change it) to read order confirmations.

**Other versions.** `WP_IMAGE` picks the WordPress image and `WC_VERSION` the WooCommerce release, for example:

```bash
WP_IMAGE=wordpress:6.8-php8.3-apache WC_VERSION=9.9.8 composer dev:up
```

Use `composer dev:reset` first when switching, and a different `WP_PORT` (with `docker compose -p <name>`) to run two stacks side by side. `composer dev:up` prints the versions it ended up with.

### Which WooCommerce versions

The plugin is tested on the latest WordPress and WooCommerce, and on WordPress 6.8 with WooCommerce 9.9 (the Checkout block's additional fields need WooCommerce 8.9 or later). CI runs the same end-to-end tests on both.

The Checkout block has two fields, Location and Area, that each list every place in Kenya (938 Locations, 2,000 Areas). A script narrows them to the chosen County and Location (`assets/js/block-location-filter.js`). Each value starts with the State code (`KE30|Karen`, `KE30|Karen|Hardy`), because names repeat across counties. An earlier design registered a pair per county (94 fields), but WooCommerce 11.1 and older then took longer than PHP's 30 second limit to place an order. Two fields place one in under a second on both.

## Use the published package instead

In a real Bedrock or Composer-managed WordPress project, drop the path repository and depend on Packagist:

```bash
composer require davidamunga/kenya-locations
```

```php
use KenyaLocations\KenyaLocations;

$areas = KenyaLocations::getAreasInLocality('Karen');
```

You do not need this example plugin for that. See the [PHP README](../../packages/php/README.md).
