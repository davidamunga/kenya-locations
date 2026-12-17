import { defineConfig } from "@playwright/test";

// Expects the stack from `composer dev:up` (see ../README.md).
const port = process.env.WP_PORT ?? "8888";

export default defineConfig({
  testDir: "./tests",
  // The block checkout waits a few seconds before it prices a changed address, and a
  // test changes it several times.
  timeout: 90_000,
  // Orders share one WooCommerce store; keep them sequential.
  workers: 1,
  fullyParallel: false,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [["github"], ["html", { open: "never" }]] : "list",
  use: {
    baseURL: `http://localhost:${port}`,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
  },
});
