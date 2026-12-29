"use strict";

const assert = require("node:assert/strict");
const { execFileSync } = require("node:child_process");
const path = require("node:path");

for (const { locale, label } of [
  { locale: "es", label: "Contactar por WhatsApp" },
  { locale: "en", label: "Contact us on WhatsApp" },
]) {
  const html = execFileSync(
    "php",
    [
      "-r",
      `$_SERVER["HTTP_HOST"] = "localhost"; $locale = "${locale}"; include "includes/locale.php"; include "includes/footer.php";`,
    ],
    { cwd: path.join(__dirname, ".."), encoding: "utf8" },
  );
  const phone = html.match(/href="tel:\+(\d+)"/);
  const links = [...html.matchAll(/<a class="whatsapp-link"[\s\S]*?<\/a>/g)];
  assert.ok(phone);
  assert.equal(links.length, 1);
  assert.ok(links[0][0].includes(`href="https://wa.me/${phone[1]}"`));
  assert.ok(links[0][0].includes(`aria-label="${label}"`));
  assert.match(links[0][0], /target="_blank" rel="noopener noreferrer"/);
  assert.match(links[0][0], /<svg\b[^>]*aria-hidden="true"/);
}

console.log("WhatsApp link checks passed.");
