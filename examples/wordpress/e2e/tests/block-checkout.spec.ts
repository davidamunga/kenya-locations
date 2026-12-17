import { expect, test } from "@playwright/test";
import { addSampleProductToCart, adminLogin, orderIdFrom } from "./helpers";

test.describe("Checkout block", () => {
  test.beforeEach(async ({ page }) => {
    await addSampleProductToCart(page);
    await page.goto("/checkout/");
    await page.waitForSelector("#email");
  });

  async function fillContactAndAddress(page: import("@playwright/test").Page, city: string) {
    await page.fill("#email", "e2e@example.test");
    await page.fill("#billing-first_name", "E2E");
    await page.fill("#billing-last_name", "Shopper");
    await page.fill("#billing-address_1", "1 Test Street");
    await page.fill("#billing-city", city);
    await page.fill("#billing-postcode", "00100");
  }

  async function chooseCounty(page: import("@playwright/test").Page, name: string) {
    const states = await page.$$eval("#billing-state option", (o) =>
      o.map((x) => ({ value: (x as HTMLOptionElement).value, label: x.textContent ?? "" })),
    );
    const state = states.find((s) => s.label.includes(name));
    if (!state) throw new Error(`No state option for ${name}`);
    await page.selectOption("#billing-state", state.value);
  }

  test("shows only the chosen county's location fields", async ({ page }) => {
    await chooseCounty(page, "Mombasa");
    await expect(page.locator("#billing-kenya-locations-locality-001")).toBeVisible();
    await expect(page.locator("#billing-kenya-locations-locality-047")).toHaveCount(0);

    await chooseCounty(page, "Nairobi");
    await expect(page.locator("#billing-kenya-locations-locality-047")).toBeVisible();
    await expect(page.locator("#billing-kenya-locations-locality-001")).toHaveCount(0);
  });

  test("blocks the order until a location is chosen", async ({ page }) => {
    await fillContactAndAddress(page, "Nairobi");
    await chooseCounty(page, "Nairobi");
    await page.locator('input[value="cod"]').check();
    await page.getByRole("button", { name: /place order/i }).click();

    await expect(page.locator(".wc-block-components-validation-error").first()).toBeVisible();
    await expect(page).toHaveURL(/\/checkout\/?$/);
  });

  test("places an order and shows the location on the confirmation and admin pages", async ({ page, browser }) => {
    await fillContactAndAddress(page, "Nairobi");
    await chooseCounty(page, "Nairobi");
    await page.selectOption("#billing-kenya-locations-locality-047", "Karen");
    await page.selectOption("#billing-kenya-locations-area-047", "Karen|Hardy");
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
