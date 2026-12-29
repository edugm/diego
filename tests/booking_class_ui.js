"use strict";

const assert = require("node:assert/strict");
const { execFileSync } = require("node:child_process");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const root = path.join(__dirname, "..");
const html = execFileSync(
  "php",
  [
    "-r",
    '$_SERVER["REQUEST_METHOD"] = "GET"; $baseUrl = ""; include "includes/locale.php"; include "includes/classes.php"; include "includes/contact.php";',
  ],
  { cwd: root, encoding: "utf8" },
);
const classValues = [
  ...html.matchAll(/class="class-selector__radio"\s+value="([^"]+)"/g),
].map((match) => match[1]);
const bookingValues = [...html.matchAll(/name="class" value="([^"]+)"/g)].map(
  (match) => match[1],
);

assert.deepEqual(classValues, ["fuerza", "movilidad", "handstand"]);
assert.ok(classValues.every((value) => bookingValues.includes(value)));

let selectedClass = classValues[0];
let checkedBookingClass;
let click;
const bookingRadios = bookingValues.map((value) => ({
  value,
  set checked(checked) {
    if (checked) checkedBookingClass = value;
  },
}));
const link = {
  addEventListener(event, callback) {
    if (event === "click") click = callback;
  },
};
const classSelector = {
  querySelector(selector) {
    if (selector === ".class-details a[href='#contacto']") return link;
    if (selector === ".class-selector__radio:checked")
      return { value: selectedClass };
    return null;
  },
  querySelectorAll() {
    return [];
  },
};
const form = {
  querySelector() {
    return null;
  },
  querySelectorAll() {
    return bookingRadios;
  },
  addEventListener() {},
};
const document = {
  addEventListener(event, callback) {
    if (event === "DOMContentLoaded") callback();
  },
  querySelector(selector) {
    if (selector === ".booking-form") return form;
    if (selector === ".class-selector") return classSelector;
    return null;
  },
};
const window = { matchMedia: () => ({ matches: false }) };
vm.runInNewContext(
  fs.readFileSync(path.join(root, "assets", "main.js"), "utf8"),
  {
    document,
    window,
  },
);

for (const value of [...classValues, classValues[0]]) {
  selectedClass = value;
  click();
  assert.equal(checkedBookingClass, value);
}

console.log("Booking class selection checks passed.");
