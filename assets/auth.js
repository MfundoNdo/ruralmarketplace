const strongPasswordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s]).{12,}$/;

document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
  toggle.addEventListener("click", () => {
    const input = toggle.closest(".password-field")?.querySelector("input");
    if (!input) return;

    const showPassword = input.type === "password";
    input.type = showPassword ? "text" : "password";
    toggle.textContent = showPassword ? "Hide" : "Show";
    toggle.setAttribute("aria-label", `${showPassword ? "Hide" : "Show"} password`);
    toggle.setAttribute("aria-pressed", String(showPassword));
  });
});

document.querySelectorAll('form input[autocomplete="new-password"]').forEach((input) => {
  if (input.name !== "password") return;

  input.addEventListener("input", () => {
    input.setCustomValidity(
      input.value && !strongPasswordPattern.test(input.value)
        ? "Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol."
        : ""
    );
  });
});

document.querySelectorAll("form").forEach((form) => {
  const password = form.querySelector('input[name="password"][autocomplete="new-password"]');
  const confirmation = form.querySelector('input[name="confirm_password"]');
  if (!password || !confirmation) return;

  const validateMatch = () => {
    confirmation.setCustomValidity(
      confirmation.value && confirmation.value !== password.value
        ? "Passwords do not match."
        : ""
    );
  };

  password.addEventListener("input", validateMatch);
  confirmation.addEventListener("input", validateMatch);
});
