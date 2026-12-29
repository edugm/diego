"use strict";

const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const script = fs.readFileSync(
  path.join(__dirname, "..", "assets", "main.js"),
  "utf8",
);

function deferred() {
  let resolve;
  let reject;
  const promise = new Promise((ok, fail) => {
    resolve = ok;
    reject = fail;
  });
  return { promise, resolve, reject };
}

async function check({ first, email, save, expected, resets, logged }) {
  const requests = { "/email": deferred(), "/save": deferred() };
  const calls = [];
  const errors = [];
  const classes = [];
  let submit;
  let resetCount = 0;
  let busy = false;
  const button = { disabled: false };
  const message = {
    hidden: true,
    textContent: "",
    className: "",
    classList: { add: (value) => classes.push(value) },
  };
  const form = {
    dataset: {
      endpoint: "/email",
      saveEndpoint: "/save",
      errorMessage: "Error de envío",
      loadingMessage: "Enviando...",
    },
    querySelector: () => button,
    addEventListener: (event, handler) => {
      if (event === "submit") submit = handler;
    },
    setAttribute: (name) => {
      if (name === "aria-busy") busy = true;
    },
    removeAttribute: (name) => {
      if (name === "aria-busy") busy = false;
    },
    reset: () => {
      resetCount++;
    },
  };
  const document = {
    addEventListener: (event, callback) => {
      if (event === "DOMContentLoaded") callback();
    },
    querySelector: (selector) => {
      if (selector === ".booking-form") return form;
      if (selector === "#booking-form-message") return message;
      return null;
    },
  };
  vm.runInNewContext(script, {
    document,
    window: {},
    FormData: class {
      constructor(value) {
        assert.equal(value, form);
      }
    },
    fetch: (url, options) => {
      calls.push({ url, options });
      return requests[url].promise;
    },
    console: { error: (value) => errors.push(value) },
  });

  const operation = submit({ preventDefault() {} });
  assert.deepEqual(
    calls.map((call) => call.url),
    ["/email", "/save"],
  );
  assert.equal(calls[0].options.body, calls[1].options.body);
  assert.equal(button.disabled, true);
  assert.equal(busy, true);
  assert.equal(message.hidden, false);
  assert.equal(message.textContent, "Enviando...");
  assert.equal(message.className, "form-message form-message--loading");

  const settle = (name, value) => {
    if (value instanceof Error) requests[name].reject(value);
    else requests[name].resolve(value);
  };
  settle(first, first === "/email" ? email : save);
  await new Promise((resolve) => setImmediate(resolve));
  assert.equal(message.textContent, "Enviando...");
  assert.equal(button.disabled, true);
  assert.equal(busy, true);
  const second = first === "/email" ? "/save" : "/email";
  settle(second, second === "/email" ? email : save);
  await operation;

  assert.equal(message.textContent, expected.message);
  assert.ok(classes.includes("form-message--" + expected.status));
  assert.equal(button.disabled, false);
  assert.equal(busy, false);
  assert.equal(resetCount, resets);
  assert.equal(errors.length, logged);
}

const ok = {
  ok: true,
  json: async () => ({ status: "success", message: "Enviado" }),
};
const failed = {
  ok: false,
  json: async () => ({ status: "error", message: "Error de correo" }),
};
const saved = { ok: true, json: async () => ({ status: "success" }) };
const notSaved = { ok: false, json: async () => ({ status: "error" }) };

(async () => {
  await check({
    first: "/email",
    email: ok,
    save: saved,
    expected: { status: "success", message: "Enviado" },
    resets: 1,
    logged: 0,
  });
  await check({
    first: "/save",
    email: ok,
    save: notSaved,
    expected: { status: "success", message: "Enviado" },
    resets: 1,
    logged: 1,
  });
  await check({
    first: "/save",
    email: ok,
    save: { ok: true, json: async () => ({ status: "error" }) },
    expected: { status: "success", message: "Enviado" },
    resets: 1,
    logged: 1,
  });
  await check({
    first: "/email",
    email: ok,
    save: new Error("offline"),
    expected: { status: "success", message: "Enviado" },
    resets: 1,
    logged: 1,
  });
  await check({
    first: "/save",
    email: failed,
    save: saved,
    expected: { status: "error", message: "Error de correo" },
    resets: 0,
    logged: 0,
  });
  await check({
    first: "/email",
    email: new Error("offline"),
    save: saved,
    expected: { status: "error", message: "Error de envío" },
    resets: 0,
    logged: 0,
  });
  await check({
    first: "/email",
    email: failed,
    save: new Error("offline"),
    expected: { status: "error", message: "Error de correo" },
    resets: 0,
    logged: 1,
  });
  console.log("Booking parallel request UI checks passed.");
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
