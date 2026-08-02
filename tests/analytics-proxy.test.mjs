import assert from "node:assert/strict";
import fs from "node:fs";
import path from "node:path";
import test from "node:test";
import { fileURLToPath } from "node:url";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const read = (relativePath) => fs.readFileSync(path.join(root, relativePath), "utf8");

const component = read("src/components/AnalyticsScripts.astro");
const collector = read("public/assets/ir-hub-track.js");
const proxy = read("public/backend/analytics.php");

test("browser analytics uses the same-origin signed proxy", () => {
  assert.match(component, /analyticsEndpoint = "\/backend\/analytics\.php"/);
  assert.doesNotMatch(component, /https:\/\/instytutregresji\.pl\/backend\/analytics\.php/);
  assert.match(proxy, /hash_hmac\('sha256', \$body, \$ingestKey\)/);
  assert.match(proxy, /X-IR-Hub-Signature/);
  assert.match(proxy, /form_payload_not_allowed/);
  assert.match(proxy, /origin_not_allowed/);
});

test("collector sends decision-useful session signals without raw IP", () => {
  for (const signal of [
    "landing_page",
    "scroll_depth",
    "device",
    "utm_source",
    "entry_source",
    "session_pages",
    "durationMs",
  ]) {
    assert.match(collector, new RegExp(signal));
    assert.match(proxy, new RegExp(signal));
  }
  assert.doesNotMatch(collector, /raw_ip|client_ip|ipaddress/i);
  assert.doesNotMatch(proxy, /['"](?:raw_ip|client_ip|ipaddress)['"]\s*=>/i);
});

test("analytics and lead endpoints share durable private configuration", () => {
  const lead = read("public/backend/lead.php");
  const privatePath = /\.private-analytics\/regresjapoprzednichwcielen\.php/;
  assert.match(proxy, privatePath);
  assert.match(lead, privatePath);
  assert.match(proxy, /excluded_ips/);
});
