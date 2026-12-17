#!/usr/bin/env bash
# Idempotent: safe to re-run. Executed inside the wp-cli container.
set -euo pipefail

cd /var/www/html
URL="${WP_URL:-http://localhost:8888}"

echo "› waiting for WordPress files"
for _ in $(seq 1 60); do [ -f wp-config.php ] && break; sleep 2; done
[ -f wp-config.php ] || { echo "wp-config.php never appeared"; exit 1; }

if ! wp core is-installed 2>/dev/null; then
  echo "› installing WordPress"
  wp core install --url="$URL" --title="Kenya Locations Dev" \
    --admin_user=admin --admin_password=admin --admin_email=admin@example.test --skip-email
fi

wp option update home "$URL" >/dev/null
wp option update siteurl "$URL" >/dev/null
printf 'apache_modules:\n  - mod_rewrite\n' > /tmp/wp-cli.yml
export WP_CLI_CONFIG_PATH=/tmp/wp-cli.yml
wp rewrite structure '/%postname%/' --hard >/dev/null

echo "› WooCommerce"
wp plugin is-installed woocommerce || wp plugin install woocommerce ${WC_VERSION:+--version="$WC_VERSION"}
wp plugin is-active woocommerce || wp plugin activate woocommerce
# WooCommerce queues an onboarding redirect on activation. WP-CLI loads the admin
# context for plugin commands, hits that redirect and exits 0 without running the
# command, which silently swallowed the next `wp plugin activate`.
wp transient delete _wc_activation_redirect >/dev/null 2>&1 || true

echo "› store defaults (Kenya, KES, COD)"
wp option update woocommerce_default_country "KE:KE30"   # Nairobi
wp option update woocommerce_currency KES
wp option update woocommerce_allowed_countries specific
wp option update woocommerce_specific_allowed_countries '["KE"]' --format=json
wp option update woocommerce_calc_taxes no
wp option update woocommerce_cod_settings '{"enabled":"yes","title":"Cash on delivery"}' --format=json
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json >/dev/null || true
wp option update woocommerce_task_list_hidden yes >/dev/null 2>&1 || true

wp option update woocommerce_coming_soon no >/dev/null
wp option update woocommerce_store_pages_only no >/dev/null
echo "› sample product"
if [ -z "$(wp post list --post_type=product --name=sample-product --format=ids)" ]; then
  wp wc product create --name="Sample product" --slug=sample-product --type=simple \
    --regular_price=1000 --status=publish --user=admin >/dev/null
fi

echo "› classic checkout page (/classic-checkout/)"
if [ -z "$(wp post list --post_type=page --name=classic-checkout --format=ids)" ]; then
  wp post create --post_type=page --post_status=publish --post_title="Classic checkout" \
    --post_name=classic-checkout --post_content='[woocommerce_checkout]' >/dev/null
fi

echo "› Kenya Locations plugin"
if [ ! -f wp-content/plugins/kenya-locations/vendor/autoload.php ]; then
  echo "  vendor/ missing — run: composer dev:deps"; exit 1
fi
# `wp plugin is-active` can report success on a fresh install while the plugin is
# inactive, so activate unconditionally (a no-op when already active) and verify.
wp plugin activate kenya-locations
wp plugin list --status=active --field=name | grep -qx kenya-locations \
  || { echo "  kenya-locations is not active"; exit 1; }

echo "› shipping zone: Kenya, delivery by location"
# Needs the plugin active: WooCommerce only adds methods that are registered.
wp eval '
foreach (WC_Shipping_Zones::get_zones() as $z) {
  if ($z["zone_name"] !== "Kenya") { continue; }
  if ($z["shipping_methods"]) { echo "  zone exists\n"; return; }
  (new WC_Shipping_Zone($z["id"]))->delete(); // left empty by a run before the plugin was active
}
$zone = new WC_Shipping_Zone();
$zone->set_zone_name("Kenya");
$zone->add_location("KE", "country");
$zone->save();
$id = $zone->add_shipping_method("kenya_locations");
if (! $id) { fwrite(STDERR, "  could not add the kenya_locations method\n"); exit(1); }
update_option("woocommerce_kenya_locations_" . $id . "_settings", [
  "title" => "Delivery",
  "tax_status" => "none",
  "fallback" => "cost",
  "fallback_cost" => "1000",
  "rates" => "county: Nairobi = 300\nlocality: Karen = 250\narea: Karen/Hardy = free\ncounty: Mombasa = 800\ncounty: Lamu = unavailable",
]);
echo "  created zone " . $zone->get_id() . " with method instance " . $id . "\n";
'

echo "› versions: WordPress $(wp core version), WooCommerce $(wp plugin get woocommerce --field=version), PHP $(php -r 'echo PHP_VERSION;')"

echo "› sample customer (shopper / shopper, dev only)"
wp user get shopper >/dev/null 2>&1 \
  || wp user create shopper shopper@example.test --role=customer --user_pass=shopper >/dev/null

echo
echo "✔ Ready: $URL  (admin / admin → $URL/wp-admin)"
echo "  Shop: $URL/shop   Checkout: $URL/checkout   REST: $URL/wp-json/kenya-locations/v1/counties"
