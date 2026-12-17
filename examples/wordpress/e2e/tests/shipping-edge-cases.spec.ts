import { expect, type Page, test } from "@playwright/test";
import { addSampleProductToCart, wpEval } from "./helpers";

// Delivery by location in the situations a store actually runs into: a separate shipping
// address, tax on the delivery fee, and a shipping zone that covers only some counties.
// The tests that change store settings put them back in `afterAll`.

async function fillClassicBilling(page: Page) {
  await page.fill("#billing_first_name", "Edge");
  await page.fill("#billing_last_name", "Case");
  await page.fill("#billing_address_1", "3 Test Street");
  await page.fill("#billing_city", "Nairobi");
  await page.fill("#billing_postcode", "00100");
  await page.fill("#billing_phone", "0712345678");
  await page.fill("#billing_email", "edge@example.test");
}

async function openClassicCheckout(page: Page) {
  await addSampleProductToCart(page);
  await page.goto("/classic-checkout/");
  await fillClassicBilling(page);
}

test.describe("Classic checkout, ship to a different address", () => {
  test("prices delivery by the shipping address, not the billing one", async ({ page }) => {
    await openClassicCheckout(page);
    const shipping = page.locator("tr.woocommerce-shipping-totals");

    await page.selectOption("#billing-kenya-county", "047"); // Nairobi
    await expect(shipping).toContainText("300.00");

    await page.locator("#ship-to-different-address-checkbox").check();
    await page.fill("#shipping_first_name", "Other");
    await page.fill("#shipping_last_name", "Recipient");
    await page.fill("#shipping_address_1", "9 Beach Road");
    await page.fill("#shipping_city", "Mombasa");
    await page.fill("#shipping_postcode", "80100");

    await page.selectOption("#shipping-kenya-county", "001"); // Mombasa
    await expect(shipping).toContainText("800.00");

    await page.selectOption("#shipping-kenya-county", "047");
    await expect(page.locator("#shipping-kenya-locality")).toBeEnabled();
    await page.selectOption("#shipping-kenya-locality", "Karen");
    await expect(shipping).toContainText("250.00");

    await expect(page.locator("#shipping-kenya-area")).toBeEnabled();
    await page.selectOption("#shipping-kenya-area", "Hardy");
    // Classic checkout shows a free rate as the bare method name, with no price.
    await expect(shipping).not.toContainText("KSh");
    await expect(shipping).toContainText("Delivery");

    // Back to the billing address: its county rule applies again.
    await page.locator("#ship-to-different-address-checkbox").uncheck();
    await expect(shipping).toContainText("300.00");
  });
});

test.describe("Tax on the delivery fee", () => {
  test.describe.configure({ mode: "serial" });

  test.beforeAll(() => {
    wpEval(`
      update_option("woocommerce_calc_taxes", "yes");
      update_option("woocommerce_prices_include_tax", "no");
      WC_Tax::_insert_tax_rate(["tax_rate_country" => "KE", "tax_rate_state" => "", "tax_rate" => "16.0000",
        "tax_rate_name" => "VAT", "tax_rate_priority" => 1, "tax_rate_compound" => 0, "tax_rate_shipping" => 1,
        "tax_rate_order" => 1, "tax_rate_class" => ""]);
    `);
  });

  test.afterAll(() => {
    wpEval(`
      update_option("woocommerce_calc_taxes", "no");
      global $wpdb;
      $wpdb->query("DELETE FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_name = 'VAT'");
      WC_Cache_Helper::invalidate_cache_group("taxes");
      ${setTaxStatus("none")}
    `);
  });

  function setTaxStatus(status: "none" | "taxable"): string {
    return `
      $key = "woocommerce_kenya_locations_1_settings";
      $s = get_option($key);
      $s["tax_status"] = "${status}";
      update_option($key, $s);
      WC_Cache_Helper::get_transient_version("shipping", true);
    `;
  }

  async function totalFor(page: Page): Promise<string> {
    await openClassicCheckout(page);
    await page.selectOption("#billing-kenya-county", "047"); // Nairobi, delivery 300
    await expect(page.locator("tr.woocommerce-shipping-totals")).toContainText("300.00");
    return (await page.locator("tr.order-total").innerText()).replace(/\s+/g, " ");
  }

  test("taxes the delivery fee when the method is taxable", async ({ page }) => {
    wpEval(setTaxStatus("taxable"));
    // (1,000 + 300) × 1.16
    expect(await totalFor(page)).toContain("1,508.00");
  });

  test("leaves the delivery fee untaxed when the method is not taxable", async ({ page }) => {
    wpEval(setTaxStatus("none"));
    // 1,000 × 1.16 + 300
    expect(await totalFor(page)).toContain("1,460.00");
  });
});

test.describe("A shipping zone that covers only some counties", () => {
  test.describe.configure({ mode: "serial" });

  const zone = `
    $id = null;
    foreach (WC_Shipping_Zones::get_zones() as $z) { if ($z["zone_name"] === "Kenya") { $id = $z["id"]; } }
    $zone = new WC_Shipping_Zone($id);
  `;

  test.beforeAll(() => {
    // Only Nairobi County is in the zone.
    wpEval(`
      ${zone}
      $code = null;
      foreach (WC()->countries->get_states("KE") as $c => $label) { if (stripos($label, "Nairobi") !== false) { $code = $c; } }
      $zone->clear_locations(["country", "state"]);
      $zone->add_location("KE:" . $code, "state");
      $zone->save();
      WC_Cache_Helper::get_transient_version("shipping", true);
    `);
  });

  test.afterAll(() => {
    wpEval(`
      ${zone}
      $zone->clear_locations(["country", "state"]);
      $zone->add_location("KE", "country");
      $zone->save();
      WC_Cache_Helper::get_transient_version("shipping", true);
    `);
  });

  test("prices counties inside the zone and offers nothing outside it", async ({ page }) => {
    await openClassicCheckout(page);
    const shipping = page.locator("tr.woocommerce-shipping-totals");

    await page.selectOption("#billing-kenya-county", "047"); // Nairobi, inside
    await expect(shipping).toContainText("300.00");

    await page.selectOption("#billing-kenya-county", "001"); // Mombasa, outside
    await expect(page.locator("body")).toContainText(/no shipping options|no delivery/i, { timeout: 20_000 });
    await expect(shipping).not.toContainText("KSh");
  });
});
