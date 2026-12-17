import { expect, test } from "@playwright/test";
import { addSampleProductToCart } from "./helpers";

// Runs only on the CI cell with an old WooCommerce (WC_LEGACY=1): on 11.1 and older the
// per-county Location and Area fields make the order request time out (see
// BlockCheckoutFields::MIN_WC_VERSION), so the plugin leaves them out and the block must still sell.
test.skip(process.env.WC_LEGACY !== "1", "needs an old WooCommerce, see the CI matrix");

test("the Checkout block still takes an order on an old WooCommerce, without the location fields", async ({ page }) => {
  await addSampleProductToCart(page);
  await page.goto("/checkout/");
  await page.waitForSelector("#email");

  await page.fill("#email", "legacy@example.test");
  await page.fill("#shipping-first_name", "Legacy");
  await page.fill("#shipping-last_name", "Shopper");
  await page.fill("#shipping-address_1", "1 Test Street");
  await page.fill("#shipping-city", "Nairobi");
  await page.fill("#shipping-postcode", "00100");

  const states = await page.$$eval("#shipping-state option", (o) =>
    o.map((x) => ({ value: (x as HTMLOptionElement).value, label: x.textContent ?? "" })),
  );
  await page.selectOption("#shipping-state", states.find((s) => s.label.includes("Nairobi"))!.value);

  // The fields are not registered here, and the county rule still prices delivery.
  await expect(page.locator('select[id*="kenya-locations"], input[id*="kenya-locations"]')).toHaveCount(0);
  await expect(page.locator(".wc-block-components-totals-shipping")).toContainText("300.00", { timeout: 40_000 });

  await page.locator('input[value="cod"]').check();
  // The block can swallow a click while it re-renders after a shipping or payment change, so
  // click again until the order goes through. A click while an order is processing just waits.
  const placeOrder = page.getByRole("button", { name: /place order/i });
  await expect(async () => {
    await placeOrder.click();
    await page.waitForURL(/order-received/, { timeout: 12_000 });
  }).toPass({ timeout: 90_000 });
});
