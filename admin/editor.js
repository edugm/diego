"use strict";

document.querySelectorAll(".editor-field").forEach((field) => {
    const textarea = field.querySelector("textarea");
    const editor = field.querySelector(".editor");
    const toolbar = field.querySelector(".editor-toolbar");
    const required = textarea.required;

    editor.innerHTML = textarea.value;
    textarea.hidden = true;
    textarea.required = false;
    editor.hidden = false;
    toolbar.hidden = false;

    toolbar.addEventListener("mousedown", (event) => {
        if (event.target.closest("button")) event.preventDefault();
    });
    toolbar.addEventListener("click", (event) => {
        const button = event.target.closest("button");
        if (!button) return;
        let value = button.dataset.value || null;
        if (button.dataset.command === "createLink") {
            value = window.prompt("Introduce una dirección https://, http:// o mailto:");
            if (!value) return;
        }
        editor.focus();
        document.execCommand(button.dataset.command, false, value);
    });
    textarea.form.addEventListener("submit", (event) => {
        textarea.value = editor.innerHTML;
        if (required && !editor.textContent.replace(/\u00a0/g, " ").trim()) {
            event.preventDefault();
            editor.focus();
            window.alert("El texto es obligatorio.");
        }
    });
});
