"use strict";

const newsletterForm = document.querySelector(".newsletter-form");

if (newsletterForm) {
  const message = newsletterForm.querySelector(".form-message");
  const submit = newsletterForm.querySelector("button[type='submit']");

  newsletterForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (submit.disabled) return;
    submit.disabled = true;
    newsletterForm.setAttribute("aria-busy", "true");
    message.hidden = false;
    message.className = "form-message";
    message.textContent = "";
    try {
      const response = await fetch(newsletterForm.action, {
        method: "POST",
        body: new FormData(newsletterForm),
        headers: { Accept: "application/json" },
      });
      const result = await response.json();
      if (
        !result ||
        !["success", "error"].includes(result.status) ||
        typeof result.message !== "string" ||
        response.ok !== (result.status === "success")
      ) {
        throw new Error("Invalid newsletter response");
      }
      message.classList.add(`form-message--${result.status}`);
      message.textContent = result.message;
      if (result.status === "success") newsletterForm.reset();
    } catch (error) {
      console.error("Newsletter subscription failed:", error);
      message.classList.add("form-message--error");
      message.textContent = newsletterForm.dataset.errorMessage;
    } finally {
      newsletterForm.removeAttribute("aria-busy");
      submit.disabled = false;
    }
  });

  message.hidden = true;
  message.textContent = "";
  submit.disabled = false;
}
