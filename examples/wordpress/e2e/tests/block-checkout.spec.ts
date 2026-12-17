import { expect, type Page, test } from "@playwright/test";
import { addSampleProductToCart, adminLogin, orderIdFrom } from "./helpers";

// The seeded store ships to Kenya (docker/setup.sh), so the block checkout asks for
// the shipping address first and reuses it for billing.
test.describe("Checkout block", () => {
  test.beforeEach(async ({ page }) => {
    await addSampleProductToCart(page);
    await page.goto("/checkout/");
    await page.waitForSelector("#email");
  });

  async function fillContactAndAddress(page: Page, city: string) {
    await page.fill("#email", "e2e@example.test");
    await page.fill("#shipping-first_name", "E2E");
    await page.fill("#shipping-last_name", "Shopper");
    await page.fill("#shipping-address_1", "1 Test Street");
    await page.fill("#shipping-city", city);
    await page.fill("#shipping-postcode", "00100");
  }

  async function chooseCounty(page: Page, name: string) {
    const states = await page.$$eval("#shipping-state option", (o) =>
      o.map((x) => ({ value: (x as HTMLOptionElement).value, label: x.textContent ?? "" })),
    );
    const state = states.find((s) => s.label.includes(name));
    if (!state) throw new Error(`No state option for ${name}`);
    await page.selectOption("#shipping-state", state.value);
  }

  // The block checkout debounces address changes (2 to 6 seconds), and CI runners are slower.
  async function expectDelivery(page: Page, text: RegExp | string) {
    await expect(page.locator(".wc-block-components-totals-shipping")).toContainText(text, { timeout: 40_000 });
  }

  test("shows only the chosen county's location fields", async ({ page }) => {
    await chooseCounty(page, "Mombasa");
    await expect(page.locator("#shipping-kenya-locations-locality-001")).toBeVisible();
    await expect(page.locator("#shipping-kenya-locations-locality-047")).toHaveCount(0);

    await chooseCounty(page, "Nairobi");
    await expect(page.locator("#shipping-kenya-locations-locality-047")).toBeVisible();
    await expect(page.locator("#shipping-kenya-locations-locality-001")).toHaveCount(0);
  });

  test("prices delivery by the most specific place", async ({ page }) => {
    await fillContactAndAddress(page, "Nairobi");
    await chooseCounty(page, "Nairobi");
    await expectDelivery(page, "300.00"); // county rule

    await page.selectOption("#shipping-kenya-locations-locality-047", "Karen");
    await expectDelivery(page, "250.00"); // locality rule

    await page.selectOption("#shipping-kenya-locations-area-047", "Karen|Hardy");
    await expectDelivery(page, /free/i); // area rule

    await chooseCounty(page, "Mombasa");
    await expectDelivery(page, "800.00");

    await chooseCounty(page, "Kisumu");
    await expectDelivery(page, "1,000.00"); // fallback for places without a rule
  });

  test("offers no delivery where a rule says unavailable", async ({ page }) => {
    await fillContactAndAddress(page, "Lamu");
    await chooseCounty(page, "Lamu");
    await expect(page.locator(".wc-block-components-totals-shipping")).not.toContainText(/KSh/, { timeout: 40_000 });
    await expect(page.getByRole("button", { name: /place order/i })).toBeDisabled();
  });

  test("blocks the order until a location is chosen", async ({ page }) => {
    await fillContactAndAddress(page, "Nairobi");
    await chooseCounty(page, "Nairobi");
    await expectDelivery(page, "300.00");
    await page.locator('input[value="cod"]').check();
    const placeOrder = page.getByRole("button", { name: /place order/i });
    const location = page.locator("#shipping-kenya-locations-locality-047");

    // The block checkout can swallow a click while it re-renders after a payment or
    // shipping change. Clicking again is safe: validation stops the order each time.
    await expect(async () => {
      await expect(placeOrder).toBeEnabled();
      await placeOrder.click();
      await expect(location).toHaveAttribute("aria-invalid", "true", { timeout: 3_000 });
    }).toPass({ timeout: 45_000 });

    await expect(page.locator(".wc-block-components-validation-error").first()).toBeVisible();
    await expect(page).toHaveURL(/\/checkout\/?$/);
  });

  test("places an order and shows the location on the confirmation and admin pages", async ({ page, browser }) => {
    await fillContactAndAddress(page, "Nairobi");
    await chooseCounty(page, "Nairobi");
    await page.selectOption("#shipping-kenya-locations-locality-047", "Karen");
    await page.selectOption("#shipping-kenya-locations-area-047", "Karen|Hardy");
    await expectDelivery(page, /free/i);
    await page.locator('input[value="cod"]').check();
    await page.getByRole("button", { name: /place order/i }).click();

    await page.waitForURL(/order-received/, { timeout: 30_000 });
    await expect(page.locator("body")).toContainText("Karen");
    await expect(page.locator("body")).toContainText("Hardy");
    const orderId = orderIdFrom(page.url());

    // The admin order screen reads the mirrored `_kenya_*` meta.
    const admin = await (await browser.newContext()).newPage();
    await adminLogin(admin);
    await admin.goto(`/wp-admin/admin.php?page=wc-orders&action=edit&id=${orderId}`);
    await expect(admin.locator("body")).toContainText("Nairobi / Karen / Hardy");
  });
});
