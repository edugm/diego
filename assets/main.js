document.addEventListener("DOMContentLoaded", () => {
  const bookingForm = document.querySelector(".booking-form");

  if (bookingForm) {
    const bookingMessage = document.querySelector("#booking-form-message");
    const bookingSubmit = bookingForm.querySelector("button[type='submit']");

    bookingForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (bookingSubmit) {
        bookingSubmit.disabled = true;
      }

      bookingMessage.hidden = false;
      bookingMessage.className = "form-message form-message--loading";
      bookingMessage.textContent = bookingForm.dataset.loadingMessage;
      bookingForm.setAttribute("aria-busy", "true");

      try {
        const data = new FormData(bookingForm);
        const emailRequest = fetch(bookingForm.dataset.endpoint, {
          method: "POST",
          body: data,
          headers: { Accept: "application/json" },
        }).then(async (response) => {
          const result = await response.json();

          if (
            !result ||
            !["success", "error"].includes(result.status) ||
            typeof result.message !== "string" ||
            (!response.ok && result.status !== "error")
          ) {
            throw new Error(bookingForm.dataset.errorMessage);
          }
          return { response, result };
        });
        const saveRequest = fetch(bookingForm.dataset.saveEndpoint, {
          method: "POST",
          body: data,
          headers: { Accept: "application/json" },
        }).then(async (response) => {
          const result = await response.json();
          if (!response.ok || result?.status !== "success") {
            throw new Error("Contact storage failed.");
          }
        });
        const [email, saved] = await Promise.allSettled([emailRequest, saveRequest]);
        if (saved.status === "rejected") {
          console.error("Contact storage failed.");
        }
        if (email.status === "rejected") {
          throw new Error(bookingForm.dataset.errorMessage);
        }

        const { response, result } = email.value;
        bookingMessage.className = "form-message";
        bookingMessage.classList.add(`form-message--${result.status}`);
        bookingMessage.textContent = result.message;
        if (response.ok && result.status === "success") {
          bookingForm.reset();
        }
      } catch {
        bookingMessage.className = "form-message";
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

  const classSelector = document.querySelector(".class-selector");

  if (classSelector) {
    const classReserveLink = classSelector.querySelector(
      ".class-details a[href='#contacto']",
    );

    if (classReserveLink && bookingForm) {
      classReserveLink.addEventListener("click", () => {
        const selectedClass = classSelector.querySelector(
          ".class-selector__radio:checked",
        );
        const bookingClass = [
          ...bookingForm.querySelectorAll("input[name='class']"),
        ].find((radio) => radio.value === selectedClass?.value);

        if (bookingClass) {
          bookingClass.checked = true;
        }
      });
    }

    classSelector.querySelectorAll(".class-selector__radio").forEach((radio) =>
      radio.addEventListener("change", () => {
        classSelector
          .querySelectorAll(".class-stage__carousel")
          .forEach((carousel) => {
            const isActive = carousel.dataset.i === radio.id.split("-")[1];
            carousel.setAttribute("aria-hidden", String(!isActive));
            carousel.inert = !isActive;
          });
      }),
    );

    const reduceMotion = window.matchMedia(
      "(prefers-reduced-motion: reduce)",
    ).matches;

    classSelector
      .querySelectorAll(".class-stage__carousel")
      .forEach((carousel) => {
        const track = carousel.querySelector(".class-stage__track");
        const slides = [...carousel.querySelectorAll(".class-stage__slide")];
        let currentIndex = 0;

        const setCurrentSlide = (index) => {
          currentIndex = (index + slides.length) % slides.length;
          slides.forEach((slide, slideIndex) => {
            slide.setAttribute(
              "aria-hidden",
              String(slideIndex !== currentIndex),
            );
          });
        };

        carousel
          .querySelector(".class-stage__previous")
          .addEventListener("click", () => setCurrentSlide(currentIndex - 1));
        carousel
          .querySelector(".class-stage__next")
          .addEventListener("click", () => setCurrentSlide(currentIndex + 1));
        track.addEventListener("keydown", (event) => {
          if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
            event.preventDefault();
            setCurrentSlide(
              currentIndex + (event.key === "ArrowRight" ? 1 : -1),
            );
          }
        });
        setCurrentSlide(0);
        carousel.inert = carousel.getAttribute("aria-hidden") === "true";
      });
  }

  const currentBenefit = document.querySelector(".benefit-current");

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
