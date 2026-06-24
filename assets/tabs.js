const tabPanels = [...document.querySelectorAll("[data-tab-panel]")];
const tabLinks = [...document.querySelectorAll("[data-tab-link]")];
const tabs = new Set(tabPanels.map((panel) => panel.dataset.tabPanel));

function tabFromHash() {
  const target = window.location.hash.replace("#", "");

  if (tabs.has(target)) {
    return target;
  }

  if (target.startsWith("item-")) {
    return "browse";
  }

  return document.body.dataset.initialTab || "home";
}

function showTab(tab, options = {}) {
  const activeTab = tabs.has(tab) ? tab : "home";

  tabPanels.forEach((panel) => {
    panel.hidden = panel.dataset.tabPanel !== activeTab;
  });

  tabLinks.forEach((link) => {
    const isActive = link.dataset.tabLink === activeTab;
    link.classList.toggle("active", isActive);
    link.setAttribute("aria-current", isActive ? "page" : "false");
  });

  if (!options.preserveScroll) {
    window.scrollTo(0, 0);
    requestAnimationFrame(() => window.scrollTo(0, 0));
    window.setTimeout(() => window.scrollTo(0, 0), 0);
  }
}

function syncTabFromHash() {
  showTab(tabFromHash(), {
    preserveScroll: window.location.hash.startsWith("#item-"),
  });
}

window.addEventListener("hashchange", syncTabFromHash);
window.addEventListener("load", syncTabFromHash);
syncTabFromHash();
