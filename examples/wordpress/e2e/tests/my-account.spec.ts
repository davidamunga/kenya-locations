import { expect, type Page, test } from "@playwright/test";
import { addSampleProductToCart, customerLogin, orderIdFrom } from "./helpers";

// A saved address keeps its Location and Area: My Account → Addresses, the classic checkout
// and the Checkout block all read and write the same customer meta.
test.describe.configure({ mode: "serial" });

async function saveAddress(page: Page, group: "billing" | "shipping", place: { county: string; locality: string; area?: string }) {
  await page.goto(`/my-account/edit-address/${group}/`);
  await page.fill(`#${group}_first_name`, "Saved");
  await page.fill(`#${group}_last_name`, "Shopper");
  await page.fill(`#${group}_address_1`, "5 Saved Street");
  await page.fill(`#${group}_city`, "Nairobi");
  await page.fill(`#${group}_postcode`, "00100");
  if (group === "billing") {
    await page.fill("#billing_phone", "0712345678");
    await page.fill("#billing_email", "shopper@example.test");
  }

  // Change the county only when it differs: picking the same one reloads the Locations in the
  // background and would put the previously saved one back.
  const county = page.locator(`#${group}-kenya-county`);
  if ((await county.inputValue()) !== place.county) {
    await county.selectOption(place.county);
  }
  await page.locator(`#${group}-kenya-locality option[value="${place.locality}"]`).waitFor({ state: "attached" });
  await page.selectOption(`#${group}-kenya-locality`, place.locality);
  if (place.area) {
    await page.locator(`#${group}-kenya-area option[value="${place.area}"]`).waitFor({ state: "attached" });
    await page.selectOption(`#${group}-kenya-area`, place.area);
  }
  await page.click('button[name="save_address"]');
  await expect(page.getByText(/address changed successfully/i)).toBeVisible();
}

test.describe("Saved addresses", () => {
  test.beforeEach(async ({ page }) => {
    await customerLogin(page);
  });

  test("My Account keeps the County, Location and Area of a saved address", async ({ page }) => {
    await saveAddress(page, "billing", { county: "047", locality: "Karen", area: "Hardy" });

    await page.goto("/my-account/edit-address/billing/");
    await expect(page.locator("#billing-kenya-county")).toHaveValue("047");
    await expect(page.locator("#billing-kenya-locality")).toHaveValue("Karen");
    await expect(page.locator("#billing-kenya-area")).toHaveValue("Hardy");
  });

  test("the classic checkout starts from the saved address", async ({ page }) => {
    await saveAddress(page, "billing", { county: "047", locality: "Karen", area: "Hardy" });
    await addSampleProductToCart(page, true);
    await page.goto("/classic-checkout/");

    await expect(page.locator("#billing-kenya-county")).toHaveValue("047");
    await expect(page.locator("#billing-kenya-locality")).toHaveValue("Karen");
    await expect(page.locator("#billing-kenya-area")).toHaveValue("Hardy");
    // The saved area is free to deliver to.
    const shipping = page.locator("tr.woocommerce-shipping-totals");
    await expect(shipping).toContainText("Delivery");
    await expect(shipping).not.toContainText("KSh");
  });

  test("the Checkout block starts from the saved shipping address", async ({ page }) => {
    await saveAddress(page, "shipping", { county: "047", locality: "Karen" });
    await addSampleProductToCart(page, true);
    await page.goto("/checkout/");

    await expect(page.locator("#shipping-kenya-locations-locality")).toHaveValue(
      `${await page.inputValue("#shipping-state")}|Karen`,
      { timeout: 20_000 },
    );
    await expect(page.locator(".wc-block-components-totals-shipping")).toContainText("250.00", { timeout: 40_000 });
  });

  test("an address changed at the classic checkout is saved to the account", async ({ page }) => {
    await saveAddress(page, "billing", { county: "047", locality: "Karen", area: "Hardy" });
    await addSampleProductToCart(page, true);
    await page.goto("/classic-checkout/");

    const mombasa = await (await page.request.get("/wp-json/kenya-locations/v1/counties/001/localities")).json();
    const locality: string = mombasa[0].name;

    await page.selectOption("#billing-kenya-county", "001"); // Mombasa
    await page.locator(`#billing-kenya-locality option[value="${locality}"]`).waitFor({ state: "attached" });
    await page.selectOption("#billing-kenya-locality", locality);
    await expect(page.locator("tr.woocommerce-shipping-totals")).toContainText("800.00");
    await page.locator("#payment_method_cod").check();
    await page.locator("#place_order").click();
    await page.waitForURL(/order-received/, { timeout: 30_000 });
    expect(orderIdFrom(page.url())).toBeTruthy();

    await page.goto("/my-account/edit-address/billing/");
    await expect(page.locator("#billing-kenya-county")).toHaveValue("001");
    await expect(page.locator("#billing-kenya-locality")).toHaveValue(locality);
  });
});
