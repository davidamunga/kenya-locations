import { expect, test } from "@playwright/test";
import { addSampleProductToCart, adminLogin, orderIdFrom } from "./helpers";

// `docker/setup.sh` seeds /classic-checkout/ with the [woocommerce_checkout] shortcode.
test.describe("Classic checkout", () => {
  test("cascades County → Location → Area and saves the order", async ({ page, browser }) => {
    await addSampleProductToCart(page);
    await page.goto("/classic-checkout/");

    await page.fill("#billing_first_name", "Classic");
    await page.fill("#billing_last_name", "Shopper");
    await page.fill("#billing_address_1", "2 Test Street");
    await page.fill("#billing_city", "Nairobi");
    await page.fill("#billing_postcode", "00100");
    await page.fill("#billing_phone", "0712345678");
    await page.fill("#billing_email", "classic@example.test");

    const shipping = page.locator("tr.woocommerce-shipping-totals");

    await page.selectOption("#billing-kenya-county", "047");
    await expect(shipping).toContainText("300.00");

    await expect(page.locator("#billing-kenya-locality")).toBeEnabled();
    await page.selectOption("#billing-kenya-locality", "Karen");
    await expect(shipping).toContainText("250.00");

    await expect(page.locator("#billing-kenya-area")).toBeEnabled();
    await page.selectOption("#billing-kenya-area", "Hardy");
    await expect(shipping).not.toContainText("250.00");
    await expect(page.locator("#billing-kenya-locality")).toHaveValue("Karen"); // refresh keeps the choice
    await page.locator("#payment_method_cod").check();
    await page.locator("#place_order").click();

    await page.waitForURL(/order-received/, { timeout: 30_000 });
    const orderId = orderIdFrom(page.url());

    const admin = await (await browser.newContext()).newPage();
    await adminLogin(admin);
    await admin.goto(`/wp-admin/admin.php?page=wc-orders&action=edit&id=${orderId}`);
    await expect(admin.locator("body")).toContainText("Nairobi / Karen / Hardy");
  });
});
