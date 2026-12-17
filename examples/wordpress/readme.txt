=== Kenya Locations ===
Contributors: davidamunga
Donate link: https://davidamunga.com
Tags: kenya, counties, localities, areas, woocommerce
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 8.2
Stable tag: 0.2.1
License: MIT
License URI: https://opensource.org/licenses/MIT

Kenyan County → Locality → Area fields for WordPress and WooCommerce, from the same dataset as kenya-locations.

== Description ==

This plugin ships a copy of `davidamunga/kenya-locations`. It does not copy the JSON itself.

* REST drill-down under `/wp-json/kenya-locations/v1/`
* Shortcode `[kenya_location]`
* Post / page metabox
* WooCommerce → Settings → General → Store Address: Locality and Area
* WooCommerce Checkout block: State is the county; Location and Area appear for it
* WooCommerce classic checkout: County, Location, and Area when the country is Kenya
* WooCommerce My Account: County, Location, and Area on saved billing and shipping addresses, reused at checkout
* WooCommerce shipping method **Delivery by location**: rates per county, locality, or area

== Installation ==

1. Download `kenya-locations-wordpress-*.zip` from the [GitHub release](https://github.com/davidamunga/kenya-locations/releases).
2. In WordPress go to **Plugins → Add New → Upload Plugin**.
3. Choose the zip and click **Install Now**, then **Activate**.
4. PHP 8.2+ is required. In Local, set the site PHP version to 8.2 or newer.

Alternatively, unzip the folder into `wp-content/plugins/kenya-locations/` so that `kenya-locations.php` sits in that directory, then activate **Kenya Locations**.

Do not unzip only the inner files into `plugins/`. WordPress expects one plugin folder.

== After you activate ==

* **Store address:** WooCommerce → Settings → General. Keep Country / State as Kenya, then set Locality and Area.
* **Checkout block:** State is the county. Location and Area selects appear for the chosen county and are saved to the order.
* **Classic checkout:** Country must be Kenya. County, Location, and Area cascade; WooCommerce’s State field is hidden for Kenya.
* **Content:** edit a post or page for the Kenya location metabox, or add `[kenya_location]`.

== Frequently Asked Questions ==

= Is this on WordPress.org? =

Not yet. Install from the GitHub release zip.

= Do I need Composer on the server? =

No. The release zip already contains `vendor/`.

= Does it work with the Checkout block? =

Yes. The plugin adds Location and Area fields to the Checkout block using WooCommerce’s additional checkout fields. The classic checkout is supported as well.

= Which WooCommerce versions does the Checkout block support? =

The Location and Area fields use WooCommerce's additional checkout fields, so they need WooCommerce 8.9 or later. The plugin is tested on the latest WooCommerce and on 9.9.

= Do addresses saved by earlier versions keep their Location and Area? =

Yes. Version 0.2.0 stored one pair of fields per county for the Checkout block, and the plugin still reads those.

= How do I charge delivery by place? =

Add **Delivery by location** to a shipping zone and list one rule per line, for example `county: Nairobi = 300`, `locality: Karen = 250` or `area: Karen/Hardy = free`. The most specific rule wins. Use `free` or `unavailable` instead of a number where needed.

= Why is Nairobi listed as “Nairobi County”? =

That label comes from WooCommerce’s Kenya states. The plugin maps it to the Nairobi county in the shared dataset.

== Changelog ==

= 0.2.1 =

* The Checkout block uses two fields, Location and Area, instead of 94. Checkout on WooCommerce older than 11.2 no longer times out.
* Area narrows to the chosen Location, and Location to the chosen county.
* My Account and saved addresses keep the county, Location and Area. Addresses saved by 0.2.0 are still read.
* Dev stack: Mailpit for order emails, and selectable WordPress and WooCommerce versions.

= 0.2.0 =

* New shipping method **Delivery by location**: set delivery rates per county, locality, or area. The most specific rule wins; a rule can be free or unavailable.
* The Checkout block now works natively: State is the county, and Location and Area appear for it. Both show on the order confirmation page.
* The Checkout block is no longer swapped for classic checkout, and the `kenya_locations_replace_checkout_block` filter is gone.
* Classic checkout updates totals when the county, location, or area changes.
* REST: an unknown county returns 404 on the localities and constituencies routes.

= 0.1.7 =

* Checkout section title is Location.

= 0.1.6 =

* Checkout title is “The names locals use”, not “Delivery place”.

= 0.1.5 =

* Checkout place path: County → Location → Area as one civic picker, not three loose fields.

= 0.1.4 =

* Checkout shows County, Location, and Area. WooCommerce State is hidden for Kenya.

= 0.1.3 =

* Checkout block pages show Location and Area for the chosen county.

= 0.1.2 =

* Store address and checkout use County → Locality → Area.
