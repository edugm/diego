const header = document.querySelector(".main-header");
const hero = document.querySelector("#hero");

if (header) {
  const updateHeader = () => {
    const scrolled = hero
      ? hero.getBoundingClientRect().bottom <= 0
      : window.scrollY > 12;
    header.classList.toggle("is-scrolled", scrolled);
  };

  updateHeader();
  window.addEventListener("scroll", updateHeader, { passive: true });
  window.addEventListener("resize", updateHeader);
}
