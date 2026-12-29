"use strict";

const assert = require("node:assert/strict");
const { execFileSync } = require("node:child_process");
const path = require("node:path");

const root = path.join(__dirname, "..");

for (const { locale, home, language, hreflang, label } of [
  { locale: "es", home: "/", language: "/en/", hreflang: "en", label: "English" },
  { locale: "en", home: "/en/", language: "/", hreflang: "es", label: "Español" },
]) {
  const html = execFileSync(
    "php",
    [
      "-r",
      `$_SERVER["HTTP_HOST"] = "localhost"; $locale = "${locale}"; include "includes/locale.php"; include "includes/header.php";`,
    ],
    { cwd: root, encoding: "utf8" },
  );
  const header = html.match(/<header\b[\s\S]*?<\/header>/)[0];
  const links = [...header.matchAll(/<a\b[^>]*>[\s\S]*?<\/a>/g)].map((match) => match[0]);
  assert.equal(links.length, 2);
  assert.ok(links[0].includes(`href="${home}"`));
  assert.match(links[0], /<img\b[^>]*alt="Movent"/);
  assert.ok(links[1].includes(`href="${language}"`));
  assert.ok(links[1].includes(`hreflang="${hreflang}"`));
  assert.ok(links[1].includes(label));
  assert.doesNotMatch(header, /<nav\b|<button\b|href="#contacto"/);
  assert.ok(!html.includes("navigation.js"));
}

console.log("Header UI checks passed.");
