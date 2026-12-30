// Works the plugin in a real Matomo with a real browser. See .github/workflows/tests.yml.
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { checkDesk } from "../automatio-php/testing/desk-check.mjs";

const base = process.env.SITE ?? "http://127.0.0.1:8080";
const browser = await chromium.launch();
const research = `${base}/index.php?module=AutomatioResearch&action=index&idSite=1&period=day&date=yesterday`;

for (const [path, visitor, from] of [["heat-pumps", "a", "https://www.example.net/news"], ["heat-pumps", "b", "https://www.example.com/links"], ["prices", "a", ""]]) {
  const query = new URLSearchParams({ idsite: "1", rec: "1", url: `https://shop.example.org/${path}`, action_name: path, _id: visitor.repeat(16), urlref: from, rand: String(Math.random()) });
  assert.ok((await fetch(`${base}/matomo.php?${query}`, { headers: { "user-agent": "Mozilla/5.0 (X11; Linux x86_64) Chrome/140.0" } })).ok);
}

let page;
async function signIn(name) {
  page = await (await browser.newContext({ viewport: { width: 1360, height: 950 } })).newPage();
  page.on("pageerror", (error) => console.log("page error:", error.message.slice(0, 300)));
  await page.goto(`${base}/index.php?module=Login`);
  await page.locator("#login_form_login").fill(name);
  await page.locator("#login_form_password").fill("Test-password-1");
  await page.locator("#login_form_submit").click();
  await page.waitForURL((url) => !url.search.includes("module=Login"));
  return page;
}

const post = (page, nonce) =>
  page.evaluate(async (nonce) => {
    const body = new URLSearchParams({ do: "read", text: "https://example.com", nonce });
    const response = await fetch("index.php?module=AutomatioResearch&action=desk", { method: "POST", body });
    return [response.status, await response.text()];
  }, nonce);
const nonce = (page) => page.evaluate(() => JSON.parse(document.querySelector("[data-automatio-desk]").dataset.fields).nonce);

try {
  page = await signIn("boss");
  await page.goto(research);
  await page.getByText("No Automatio API key is set").waitFor();

  // The key is saved on the settings page of Matomo and is not sent back.
  await page.goto(`${base}/index.php?module=CoreAdminHome&action=generalSettings&idSite=1&period=day&date=yesterday`);
  const card = page.locator(".card", { has: page.getByRole("heading", { name: "AutomatioResearch" }) }).last();
  await card.locator('input[type="password"]').fill("test-key");
  await card.locator('input[type="submit"], button[type="submit"], .btn').last().click();
  const confirm = page.locator('.modal.open input[type="password"]');
  await confirm.waitFor({ timeout: 15_000 });
  await confirm.pressSequentially("Test-password-1");
  const saved = page.waitForResponse((response) => response.request().method() === "POST" && response.url().includes("setSystemSettings"));
  await page.locator(".modal.open").getByText("Confirm", { exact: true }).click();
  assert.match(await (await saved).text(), /success/);
  await page.reload();
  await card.locator('input[type="password"]').waitFor();
  assert.ok(!(await page.content()).includes("test-key"));
  await card.screenshot({ path: "shots/settings.png" });

  await page.goto(research);
  await page.getByText("Only the text you send").waitFor();
  await page.getByRole("button", { name: /heat-pumps/ }).click();
  assert.match(await page.locator(".automatio-desk textarea").inputValue(), /shop\.example\.org\/heat-pumps/);
  await page.getByRole("button", { name: /example\.net/ }).click();
  assert.match(await page.locator(".automatio-desk textarea").inputValue(), /example\.net about/);
  await checkDesk(page, { draft: false, shot: "shots/panel.png" });
  assert.match((await post(page, await nonce(page)))[1], /for examples/);
  assert.equal((await post(page, "wrong"))[0], 400);

  // By default a person needs admin access to a website.
  const admin = await signIn("admin");
  await admin.goto(research);
  assert.match((await post(admin, await nonce(admin)))[1], /for examples/);
  const reader = await signIn("reader");
  assert.equal(await reader.getByRole("link", { name: "Research" }).count(), 0);
  const [status, text] = await post(reader, "x");
  assert.ok(status >= 400 || !text.includes("for examples"), text);
  assert.ok(!text.includes("for examples"));
  console.log("The plugin works in Matomo.");
} catch (error) {
  await page?.screenshot({ path: "shots/error.png", fullPage: true });
  throw error;
} finally {
  await browser.close();
}
