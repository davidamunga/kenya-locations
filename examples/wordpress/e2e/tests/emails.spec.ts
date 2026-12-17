import { expect, test } from "@playwright/test";
import { addSampleProductToCart } from "./helpers";

// The dev stack sends all email to Mailpit (docker/compose.yml); its API is on port 8025.
const mailpit = `http://localhost:${process.env.MAILPIT_PORT ?? "8025"}/api/v1`;

test("the order email carries the County, Location and Area", async ({ page, request }) => {
  const email = `e2e-${Date.now()}@example.test`; // unique, so the search finds only this order

  await addSampleProductToCart(page);
  await page.goto("/classic-checkout/");
  await page.fill("#billing_first_name", "Mail");
  await page.fill("#billing_last_name", "Check");
  await page.fill("#billing_address_1", "7 Test Street");
  await page.fill("#billing_city", "Nairobi");
  await page.fill("#billing_postcode", "00100");
  await page.fill("#billing_phone", "0712345678");
  await page.fill("#billing_email", email);

  await page.selectOption("#billing-kenya-county", "047");
  await expect(page.locator("#billing-kenya-locality")).toBeEnabled();
  await page.selectOption("#billing-kenya-locality", "Karen");
  await expect(page.locator("#billing-kenya-area")).toBeEnabled();
  await page.selectOption("#billing-kenya-area", "Hardy");
  await page.locator("#payment_method_cod").check();
  await page.locator("#place_order").click();
  await page.waitForURL(/order-received/, { timeout: 30_000 });

  let id: string | undefined;
  await expect
    .poll(
      async () => {
        const found = await (await request.get(`${mailpit}/search`, { params: { query: `to:${email}` } })).json();
        id = found.messages?.[0]?.ID;
        return id;
      },
      { message: "an order email reaches Mailpit", timeout: 30_000 },
    )
    .toBeTruthy();

  const message = await (await request.get(`${mailpit}/message/${id}`)).json();
  expect(`${message.Text}${message.HTML}`).toContain("Nairobi / Karen / Hardy");
});
