const header = document.querySelector(".main-header");
const toggle = document.querySelector(".nav-toggle");
const nav = document.querySelector(".main-nav");

if (header && toggle && nav) {
  const desktop = window.matchMedia("(min-width: 768px)");
  const links = [...nav.querySelectorAll("a")];

  const setMenuOpen = (open, restoreFocus = false) => {
    header.classList.toggle("is-open", open);
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute(
      "aria-label",
      open ? toggle.dataset.closeLabel : toggle.dataset.openLabel,
    );
    document.body.classList.toggle("menu-open", open);
    if (restoreFocus) toggle.focus();
  };

  const updateHeader = () => {
    header.classList.toggle("is-scrolled", window.scrollY > 12);
  };

  header.classList.add("has-navigation");
  updateHeader();
  window.addEventListener("scroll", updateHeader, { passive: true });
  toggle.addEventListener("click", () => {
    const open = toggle.getAttribute("aria-expanded") !== "true";
    setMenuOpen(open);
    if (open) links[0].focus();
  });
  links.forEach((link) =>
    link.addEventListener("click", () => setMenuOpen(false)),
  );
  document.addEventListener("keydown", (event) => {
    if (toggle.getAttribute("aria-expanded") !== "true") return;
    if (event.key === "Escape") {
      setMenuOpen(false, true);
    } else if (event.key === "Tab") {
      const first = toggle;
      const last = links[links.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
  desktop.addEventListener("change", () => {
    if (desktop.matches) setMenuOpen(false);
  });
}
