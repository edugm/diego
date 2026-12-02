document.addEventListener("DOMContentLoaded", () => {
  const bookingForm = document.querySelector(".booking-form");

  if (bookingForm) {
    const bookingMessage = document.querySelector("#booking-form-message");
    const bookingSubmit = bookingForm.querySelector(
      "button[type='submit']",
    );

    bookingForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (bookingSubmit) {
        bookingSubmit.disabled = true;
      }

      bookingMessage.hidden = false;
      bookingMessage.className = "form-message";
      bookingMessage.textContent = "";
      bookingForm.setAttribute("aria-busy", "true");

      try {
        const response = await fetch(bookingForm.dataset.endpoint, {
          method: "POST",
          body: new FormData(bookingForm),
          headers: { Accept: "application/json" },
        });
        const result = await response.json();

        if (
          !result ||
          !["success", "error"].includes(result.status) ||
          typeof result.message !== "string" ||
          (!response.ok && result.status !== "error")
        ) {
          throw new Error(bookingForm.dataset.errorMessage);
        }

        bookingMessage.classList.add(`form-message--${result.status}`);
        bookingMessage.textContent = result.message;
        if (response.ok && result.status === "success") {
          bookingForm.reset();
        }
      } catch {
        bookingMessage.classList.add("form-message--error");
        bookingMessage.textContent = bookingForm.dataset.errorMessage;
      } finally {
        bookingForm.removeAttribute("aria-busy");
        if (bookingSubmit) {
          bookingSubmit.disabled = false;
        }
      }
    });
  }

  const mainHeader = document.querySelector(".main-header");

  if (mainHeader) {
    const updateHeaderState = () => {
      mainHeader.classList.toggle("is-scrolled", window.scrollY > 12);
    };

    updateHeaderState();
    window.addEventListener("scroll", updateHeaderState, { passive: true });
  }

  const longevitySection = document.querySelector(".longevity-section");
  const longevityGrid = document.querySelector(".longevity-grid");

  if (
    longevitySection &&
    longevityGrid &&
    !window.matchMedia("(prefers-reduced-motion: reduce)").matches
  ) {
    const cards = [...longevityGrid.querySelectorAll(".longevity-card")];
    longevityGrid.classList.add("is-reveal");

    const updateLongevity = () => {
      const limit = window.innerHeight * 0.85;
      // Se usa la posición de la rejilla (sin transform) más un desfase por fila
      const gridTop = longevityGrid.getBoundingClientRect().top;
      cards.forEach((card) => {
        const top = gridTop + card.offsetTop;
        card.classList.toggle("is-visible", top < limit);
      });
    };

    updateLongevity();
    window.addEventListener("scroll", updateLongevity, { passive: true });
    window.addEventListener("resize", updateLongevity);
  }

  const eventsTopics = document.querySelector(".events-topics");

  if (
    eventsTopics &&
    !window.matchMedia("(prefers-reduced-motion: reduce)").matches
  ) {
    const topics = [...eventsTopics.querySelectorAll("li")];
    eventsTopics.classList.add("is-reveal");

    const updateTopics = () => {
      const limit = window.innerHeight * 0.9;
      const listTop = eventsTopics.getBoundingClientRect().top;
      topics.forEach((topic) => {
        topic.classList.toggle("is-visible", listTop + topic.offsetTop < limit);
      });
    };

    updateTopics();
    window.addEventListener("scroll", updateTopics, { passive: true });
    window.addEventListener("resize", updateTopics);
  }

  const classSelector = document.querySelector(".class-selector");
  const classSide = document.querySelector(".class-side");

  if (classSelector && classSide) {
    // La imagen mide lo que el panel derecho con los textos ocultos
    const syncStageHeight = () => {
      const openMore = classSide.querySelectorAll(".class-more[open]");
      openMore.forEach((d) => d.removeAttribute("open"));
      classSelector.style.removeProperty("--class-stage-height");
      classSelector.style.setProperty(
        "--class-stage-height",
        `${classSide.getBoundingClientRect().height}px`,
      );
      openMore.forEach((d) => d.setAttribute("open", ""));
    };

    syncStageHeight();
    window.addEventListener("load", syncStageHeight);
    window.addEventListener("resize", syncStageHeight);

    // Al cambiar de clase, los textos desplegados vuelven a ocultarse
    classSelector
      .querySelectorAll(".class-selector__radio")
      .forEach((radio) =>
        radio.addEventListener("change", () =>
          classSide
            .querySelectorAll(".class-more[open]")
            .forEach((d) => d.removeAttribute("open")),
        ),
      );
  }

  const navToggle = document.querySelector(".nav-toggle");
  const mainNav = document.querySelector(".main-nav");
  const currentBenefit = document.querySelector(".benefit-current");

  if (navToggle) {
    navToggle.addEventListener("click", () => {
      mainNav.classList.toggle("active");
    });
  }

  const reserveBtn = document.querySelector(".hero-reserve-btn");
  const subjectField = document.querySelector("#footer-subject");
  const nameField = document.querySelector("#footer-name");
  const dateField = document.querySelector("#footer-date");
  const contactSection = document.querySelector("#contacto");

  const isValidClassDate = (date) => {
    const day = date.getDay();
    return day !== 0 && day !== 4 && day !== 6;
  };

  const submitButton = document.querySelector(
    ".contact-form button[type=submit]",
  );

  window.onCaptchaSuccess = () => {
    if (submitButton) {
      submitButton.disabled = false;
    }
  };

  window.onCaptchaExpired = () => {
    if (submitButton) {
      submitButton.disabled = true;
    }
  };

  if (submitButton) {
    submitButton.disabled = true;
  }

  if (dateField && window.flatpickr) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const minDate = new Date(today);
    minDate.setDate(minDate.getDate() + 2);

    flatpickr(dateField, {
      dateFormat: "Y-m-d",
      altInput: true,
      altFormat: "d/m/Y",
      minDate,
      defaultDate: null,
      allowInput: false,
      disable: [(date) => !isValidClassDate(date)],
      onReady: () => {
        dateField.placeholder = "Selecciona un día";
      },
    });
  }

  if (reserveBtn && subjectField && nameField && contactSection) {
    reserveBtn.addEventListener("click", (event) => {
      event.preventDefault();
      subjectField.value = "Clase de prueba";
      contactSection.scrollIntoView({ behavior: "smooth", block: "start" });
      setTimeout(() => {
        nameField.focus({ preventScroll: true });
      }, 500);
    });
  }

  if (currentBenefit) {
    const benefits = [
      "más energía durante el día",
      "menos fatiga acumulada",
      "mayor movilidad y libertad corporal",
      "reducción de dolores y tensiones",
      "mejor respiración",
      "más fuerza útil",
      "más calma interna",
      "mayor conexión contigo",
      "mejor capacidad de recuperación",
      "más claridad en un mundo lleno de ruido",
    ];

    let index = 0;

    setInterval(() => {
      currentBenefit.classList.add("is-fading");

      setTimeout(() => {
        index = (index + 1) % benefits.length;
        currentBenefit.textContent = benefits[index];
        currentBenefit.classList.remove("is-fading");
      }, 600);
    }, 2400);
  }
});
