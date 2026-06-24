const staticAuthKey = "localCasualMarketUser";

function staticAuthUser() {
  try {
    return JSON.parse(localStorage.getItem(staticAuthKey) || "null");
  } catch {
    return null;
  }
}

function saveStaticAuthUser(user) {
  localStorage.setItem(staticAuthKey, JSON.stringify(user));
}

function displayRole(role) {
  return role ? role.charAt(0).toUpperCase() + role.slice(1) : "";
}

function syncStaticAuthNav() {
  const user = staticAuthUser();
  document.querySelectorAll("[data-auth-logged-in]").forEach((item) => {
    item.hidden = !user;
  });
  document.querySelectorAll("[data-auth-logged-out]").forEach((item) => {
    item.hidden = !!user;
  });
  document.querySelectorAll("[data-auth-logout]").forEach((item) => {
    item.hidden = !user;
  });
}

document.querySelectorAll("[data-auth-logout]").forEach((link) => {
  link.addEventListener("click", () => {
    localStorage.removeItem(staticAuthKey);
  });
});

document.querySelector("[data-static-login]")?.addEventListener("submit", (event) => {
  event.preventDefault();
  const data = new FormData(event.currentTarget);
  const email = String(data.get("email") || "").trim().toLowerCase();
  saveStaticAuthUser({
    full_name: email.startsWith("buyer") ? "Buyer Account" : "Seller Account",
    phone: email.startsWith("buyer") ? "073 000 0000" : "072 000 0000",
    email,
    role: email.startsWith("buyer") ? "buyer" : "seller",
    location: email.startsWith("buyer") ? "Rabie Ridge" : "Tembisa",
  });
  window.location.href = event.currentTarget.getAttribute("action") || "index.html#browse";
});

document.querySelector("[data-static-register]")?.addEventListener("submit", (event) => {
  event.preventDefault();
  const data = new FormData(event.currentTarget);
  saveStaticAuthUser({
    full_name: String(data.get("full_name") || "").trim(),
    phone: String(data.get("phone") || "").trim(),
    email: String(data.get("email") || "").trim().toLowerCase(),
    role: String(data.get("role") || "seller"),
    location: "",
  });
  window.location.href = event.currentTarget.getAttribute("action") || "index.html#sell";
});

const profileForm = document.querySelector("[data-static-profile]");
if (profileForm) {
  const user = staticAuthUser();

  if (!user) {
    window.location.href = "auth.html";
  } else {
    profileForm.elements.full_name.value = user.full_name || "";
    profileForm.elements.phone.value = user.phone || "";
    profileForm.elements.email.value = user.email || "";
    profileForm.elements.location.value = user.location || "";
    profileForm.elements.role.value = user.role || "seller";

    document.querySelector("[data-profile-name]").textContent = user.full_name || "Profile";
    document.querySelector("[data-profile-email]").textContent = user.email || "-";
    document.querySelector("[data-profile-phone]").textContent = user.phone || "-";
    document.querySelector("[data-profile-role]").textContent = displayRole(user.role);
  }

  profileForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const data = new FormData(profileForm);
    const updated = {
      full_name: String(data.get("full_name") || "").trim(),
      phone: String(data.get("phone") || "").trim(),
      email: String(data.get("email") || "").trim().toLowerCase(),
      location: String(data.get("location") || "").trim(),
      role: String(data.get("role") || "seller"),
    };
    saveStaticAuthUser(updated);
    document.querySelector("[data-profile-name]").textContent = updated.full_name;
    document.querySelector("[data-profile-email]").textContent = updated.email;
    document.querySelector("[data-profile-phone]").textContent = updated.phone;
    document.querySelector("[data-profile-role]").textContent = displayRole(updated.role);
    document.querySelector("[data-profile-message]").hidden = false;
    syncStaticAuthNav();
  });
}

syncStaticAuthNav();
