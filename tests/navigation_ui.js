"use strict";

const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const script = fs.readFileSync(
  path.join(__dirname, "..", "assets", "navigation.js"),
  "utf8",
);

function setup(hasHero) {
  let heroBottom = 100;
  let fixed = false;
  const handlers = {};
  const header = {
    classList: {
      toggle(name, value) {
        assert.equal(name, "is-scrolled");
        fixed = value;
      },
    },
  };
  const hero = { getBoundingClientRect: () => ({ bottom: heroBottom }) };
  const window = {
    scrollY: 0,
    addEventListener(name, callback) {
      handlers[name] = callback;
    },
  };
  vm.runInNewContext(script, {
    document: {
      querySelector: (selector) => selector === ".main-header" ? header : hasHero ? hero : null,
    },
    window,
  });
  return {
    window,
    handlers,
    setHeroBottom(value) { heroBottom = value; },
    isFixed() { return fixed; },
  };
}

const home = setup(true);
assert.equal(home.isFixed(), false);
home.window.scrollY = 500;
home.setHeroBottom(1);
home.handlers.scroll();
assert.equal(home.isFixed(), false);
home.setHeroBottom(0);
home.handlers.scroll();
assert.equal(home.isFixed(), true);
home.setHeroBottom(1);
home.handlers.resize();
assert.equal(home.isFixed(), false);

const page = setup(false);
assert.equal(page.isFixed(), false);
page.window.scrollY = 13;
page.handlers.scroll();
assert.equal(page.isFixed(), true);
page.window.scrollY = 12;
page.handlers.scroll();
assert.equal(page.isFixed(), false);

console.log("Navigation UI checks passed.");
