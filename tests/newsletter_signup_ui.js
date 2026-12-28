"use strict";

const assert = require("node:assert/strict");
const fs = require("node:fs");
const vm = require("node:vm");
const path = require("node:path");

const script = fs.readFileSync(path.join(__dirname, "..", "assets", "newsletter-signup.js"), "utf8");

async function check(response, expectedStatus, expectReset) {
  let handler;
  let resets = 0;
  let request;
  const classes = [];
  const message = {
    hidden: false,
    textContent: "JavaScript required",
    className: "",
    classList: { add: (name) => classes.push(name) },
  };
  const button = { disabled: true };
  const form = {
    action: "/includes/newsletter-subscribe.php",
    dataset: { errorMessage: "Error de red" },
    querySelector: (selector) => selector === ".form-message" ? message : button,
    addEventListener: (name, callback) => { if (name === "submit") handler = callback; },
    setAttribute() {},
    removeAttribute() {},
    reset() { resets++; },
  };
  const context = {
    document: { querySelector: () => form },
    FormData: class { constructor(value) { assert.equal(value, form); } },
    fetch: async (url, options) => {
      request = { url, options };
      if (response instanceof Error) throw response;
      return response;
    },
    console: { error() {} },
  };
  vm.runInNewContext(script, context);
  assert.equal(button.disabled, false);
  assert.equal(message.hidden, true);
  let prevented = false;
  await handler({ preventDefault() { prevented = true; } });
  assert.equal(prevented, true);
  assert.equal(request.url, form.action);
  assert.equal(request.options.method, "POST");
  assert.equal(button.disabled, false);
  assert.equal(message.hidden, false);
  assert.ok(classes.includes("form-message--" + expectedStatus));
  assert.equal(resets, expectReset ? 1 : 0);
  return message.textContent;
}

(async () => {
  assert.equal(await check({ ok: true, json: async () => ({ status: "success", message: "Guardado" }) }, "success", true), "Guardado");
  assert.equal(await check({ ok: false, json: async () => ({ status: "error", message: "No guardado" }) }, "error", false), "No guardado");
  assert.equal(await check(new Error("network"), "error", false), "Error de red");
  console.log("Newsletter AJAX UI checks passed.");
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
