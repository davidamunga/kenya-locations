import { execFileSync } from "node:child_process";
import { resolve } from "node:path";
import { expect, type Page } from "@playwright/test";

/** Adds the seeded "Sample product" to the cart. Starts a fresh (logged-out) session unless `keepSession` is set. */
export async function addSampleProductToCart(page: Page, keepSession = false): Promise<void> {
  if (!keepSession) {
    await page.context().clearCookies();
  }
  await page.goto("/product/sample-product/");
  await page.locator('button[name="add-to-cart"], .single_add_to_cart_button').first().click();
  await expect(page.locator("body")).toContainText(/added to your cart|View cart/i, { timeout: 15_000 });
}

export async function adminLogin(page: Page): Promise<void> {
  await page.goto("/wp-login.php");
  await page.fill("#user_login", "admin");
  await page.fill("#user_pass", "admin");
  await page.click("#wp-submit");
  await expect(page).toHaveURL(/wp-admin/);
}

export function orderIdFrom(url: string): string {
  const match = url.match(/order-received\/(\d+)/);
  if (!match) throw new Error(`Not an order-received URL: ${url}`);
  return match[1];
}

const compose = ["compose", "-f", resolve(__dirname, "../../docker/compose.yml")];

/**
 * Runs PHP inside the dev stack with WP-CLI (`wp eval`), for store settings the tests
 * change and must put back. Always restore what you change, in `afterAll`.
 */
export function wpEval(php: string): string {
  return execFileSync(
    "docker",
    [...compose, "run", "--rm", "--no-deps", "--entrypoint", "wp", "setup", "--path=/var/www/html", "eval", php],
    { encoding: "utf8", stdio: ["ignore", "pipe", "pipe"] },
  ).trim();
}

/** Logs in as the seeded customer (`shopper`, created by docker/setup.sh; dev only). */
export async function customerLogin(page: Page): Promise<void> {
  await page.context().clearCookies();
  await page.goto("/my-account/");
  await page.fill("#username", "shopper");
  await page.fill("#password", "shopper");
  await page.click('button[name="login"]');
  await expect(page.locator(".woocommerce-MyAccount-navigation")).toBeVisible();
}
