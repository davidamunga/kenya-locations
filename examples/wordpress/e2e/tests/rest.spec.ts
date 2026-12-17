import { expect, test } from "@playwright/test";

const api = "/wp-json/kenya-locations/v1";

test.describe("REST API", () => {
  test("lists the 47 counties", async ({ request }) => {
    const res = await request.get(`${api}/counties`);
    expect(res.status()).toBe(200);
    expect(await res.json()).toHaveLength(47);
  });

  test("resolves localities by name and by code", async ({ request }) => {
    const byName = await (await request.get(`${api}/counties/Nairobi/localities`)).json();
    const byCode = await (await request.get(`${api}/counties/047/localities`)).json();
    expect(byName.length).toBeGreaterThan(0);
    expect(byCode).toEqual(byName);
  });

  test("returns areas for a locality", async ({ request }) => {
    const res = await request.get(`${api}/localities/Karen/areas?county=Nairobi`);
    const areas = await res.json();
    expect(areas.map((a: { name: string }) => a.name)).toContain("Hardy");
  });

  test("returns 404 for an unknown county", async ({ request }) => {
    expect((await request.get(`${api}/counties/Nowhere`)).status()).toBe(404);
    expect((await request.get(`${api}/counties/Nowhere/localities`)).status()).toBe(404);
  });
});
