let nextId = 7;

const listings = [
  {
    id: 1,
    name: "Black cotton t-shirt",
    category: "T-Shirts",
    size: "Medium",
    price: 65,
    condition: "Good",
    location: "Tembisa",
    contact: "071 234 1000",
    seller: "N. Mokoena",
    description: "Plain black cotton t-shirt for everyday wear. Clean, comfortable, and easy to collect near Tembisa Plaza."
  },
  {
    id: 2,
    name: "Blue straight jeans",
    category: "Jeans",
    size: "32",
    price: 120,
    condition: "Good",
    location: "Rabie Ridge",
    contact: "078 415 1111",
    seller: "A. Ndlovu",
    description: "Everyday blue jeans with a straight fit. No major fading and suitable for casual outfits."
  },
  {
    id: 3,
    name: "White casual sneakers",
    category: "Sneakers",
    size: "Size 7",
    price: 180,
    condition: "Used",
    location: "Midrand",
    contact: "072 444 8181",
    seller: "K. Dlamini",
    description: "White casual sneakers. Still comfortable and neat enough for daily use."
  },
  {
    id: 4,
    name: "Forest green hoodie",
    category: "Hoodies",
    size: "Large",
    price: 150,
    condition: "Good",
    location: "Soweto",
    contact: "063 987 6543",
    seller: "T. Khumalo",
    description: "Warm forest green hoodie for cold evenings. Pocket and drawstrings are still in good condition."
  },
  {
    id: 5,
    name: "Maroon casual dress",
    category: "Dresses",
    size: "Medium",
    price: 190,
    condition: "Like new",
    location: "Randburg",
    contact: "082 321 4321",
    seller: "L. Jacobs",
    description: "Neat maroon casual dress for everyday or church wear. Washed before listing and ready for collection."
  },
  {
    id: 6,
    name: "Navy bomber jacket",
    category: "Jackets",
    size: "Large",
    price: 250,
    condition: "Good",
    location: "Centurion",
    contact: "083 654 7890",
    seller: "S. Pillay",
    description: "Simple navy bomber jacket for daily outfits. Good zip, clean cuffs, and easy collection in Centurion."
  }
];

const pendingListings = [
  {
    id: 100,
    name: "Brown casual jacket",
    category: "Jackets",
    size: "Medium",
    price: 130,
    condition: "Good",
    location: "Alexandra",
    contact: "079 800 1000",
    seller: "M. Nkosi",
    description: "Warm casual jacket for daily wear. Buyer can collect in Alexandra after 4pm.",
    submittedAt: "Submitted 2 hours ago"
  }
];

const reportedListings = [];

const grid = document.querySelector("#listingGrid");
const resultCount = document.querySelector("#resultCount");
const searchInput = document.querySelector("#searchInput");
const categoryFilter = document.querySelector("#categoryFilter");
const locationFilter = document.querySelector("#locationFilter");
const priceFilter = document.querySelector("#priceFilter");
const form = document.querySelector("#listingForm");
const formMessage = document.querySelector("#formMessage");
const adminList = document.querySelector("#adminList");
const reportList = document.querySelector("#reportList");
const approvedCount = document.querySelector("#approvedCount");
const pendingCount = document.querySelector("#pendingCount");
const reportedCount = document.querySelector("#reportedCount");
const listingDialog = document.querySelector("#listingDialog");
const closeDialog = document.querySelector("#closeDialog");
const dialogContent = document.querySelector("#dialogContent");
const toast = document.querySelector("#toast");

function escapeHtml(value) {
  return String(value)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function money(value) {
  return `R${Number(value).toFixed(0)}`;
}

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("show");
  window.clearTimeout(showToast.timer);
  showToast.timer = window.setTimeout(() => toast.classList.remove("show"), 2200);
}

function updateLocationOptions() {
  const current = locationFilter.value;
  const locations = [...new Set(listings.map((item) => item.location))].sort();
  locationFilter.innerHTML = `<option value="">All locations</option>${locations.map((location) => `<option>${escapeHtml(location)}</option>`).join("")}`;
  locationFilter.value = locations.includes(current) ? current : "";
}

function listingCard(item) {
  return `
    <article class="item-card">
      <div class="item-body">
        <div class="item-title">
          <span>${escapeHtml(item.name)}</span>
          <span class="price">${money(item.price)}</span>
        </div>
        <div class="meta">
          <span class="tag">${escapeHtml(item.category)}</span>
          <span class="tag">${escapeHtml(item.size)}</span>
          <span class="tag">${escapeHtml(item.condition)}</span>
          <span class="tag">${escapeHtml(item.location)}</span>
        </div>
        <div class="contact">Seller: ${escapeHtml(item.seller)} | ${escapeHtml(item.contact)}</div>
        <div class="card-actions">
          <button class="button small primary" data-view="${item.id}" type="button">View</button>
          <button class="button small" data-report="${item.id}" type="button">Report</button>
        </div>
      </div>
    </article>
  `;
}

function filteredListings() {
  const search = searchInput.value.trim().toLowerCase();
  const category = categoryFilter.value;
  const location = locationFilter.value;
  const maxPrice = Number(priceFilter.value || 0);

  return listings.filter((item) => {
    const text = `${item.name} ${item.category} ${item.location} ${item.size} ${item.description}`.toLowerCase();
    const matchesSearch = !search || text.includes(search);
    const matchesCategory = !category || item.category === category;
    const matchesLocation = !location || item.location === location;
    const matchesPrice = !maxPrice || Number(item.price) <= maxPrice;
    return matchesSearch && matchesCategory && matchesLocation && matchesPrice;
  });
}

function renderListings() {
  const filtered = filteredListings();
  resultCount.textContent = `${filtered.length} item${filtered.length === 1 ? "" : "s"} found`;
  grid.innerHTML = filtered.length
    ? filtered.map(listingCard).join("")
    : `<div class="empty-state"><div><strong>No matching items found</strong><p>Try another search, category, location, or price.</p></div></div>`;
  renderCounts();
}

function renderAdmin() {
  adminList.innerHTML = pendingListings.length
    ? pendingListings.map((item, index) => `
      <div class="admin-row">
        <div class="admin-details">
          <strong>${escapeHtml(item.name)}</strong>
          <div class="contact">${escapeHtml(item.category)} | ${escapeHtml(item.size)} | ${money(item.price)} | ${escapeHtml(item.location)}</div>
          <div class="contact submitted-line">${escapeHtml(item.submittedAt || "Submitted just now")}</div>
        </div>
        <div class="admin-actions">
          <button class="button small approve" data-approve="${index}" type="button">Approve</button>
          <button class="button small remove" data-remove="${index}" type="button">Remove</button>
        </div>
      </div>
    `).join("")
    : `<div class="empty-state"><div><strong>No pending listings</strong><p>New seller submissions will appear here.</p></div></div>`;

  reportList.innerHTML = reportedListings.length
    ? reportedListings.map((item, index) => `
      <div class="admin-row">
        <div class="admin-details">
          <strong>${escapeHtml(item.name)}</strong>
          <div class="contact">Reported from ${escapeHtml(item.location)} | Seller ${escapeHtml(item.seller)}</div>
        </div>
        <div class="admin-actions">
          <button class="button small" data-clear-report="${index}" type="button">Mark reviewed</button>
        </div>
      </div>
    `).join("")
    : `<div class="empty-state"><div><strong>No reported listings</strong><p>Great job! There are no reported listings at the moment.</p></div></div>`;

  renderCounts();
}

function renderCounts() {
  approvedCount.textContent = listings.length;
  pendingCount.textContent = pendingListings.length;
  reportedCount.textContent = reportedListings.length;
}

function openListing(id) {
  const item = listings.find((listing) => listing.id === Number(id));
  if (!item) return;

  dialogContent.innerHTML = `
    <div class="dialog-card">
      <div>
        <p class="eyebrow">${escapeHtml(item.category)}</p>
        <h3>${escapeHtml(item.name)}</h3>
        <p class="lede">${escapeHtml(item.description)}</p>
        <div class="meta">
          <span class="tag">${money(item.price)}</span>
          <span class="tag">${escapeHtml(item.size)}</span>
          <span class="tag">${escapeHtml(item.condition)}</span>
          <span class="tag">${escapeHtml(item.location)}</span>
        </div>
        <p class="contact">Seller: ${escapeHtml(item.seller)}</p>
        <p class="contact">Contact: ${escapeHtml(item.contact)}</p>
        <div class="card-actions">
          <button class="button primary" data-copy-contact="${escapeHtml(item.contact)}" type="button">Copy contact</button>
          <button class="button" data-report="${item.id}" type="button">Report listing</button>
        </div>
      </div>
    </div>
  `;

  listingDialog.showModal();
}

function reportListing(id, button) {
  const item = listings.find((listing) => listing.id === Number(id));
  if (!item) return;

  if (!reportedListings.some((reported) => reported.id === item.id)) {
    reportedListings.unshift(item);
  }

  if (button) {
    button.textContent = "Reported";
    button.disabled = true;
  }

  showToast("Listing reported for admin review.");
  renderAdmin();
}

function submitListing(event) {
  event.preventDefault();
  const data = new FormData(form);
  pendingListings.unshift({
    id: nextId++,
    name: data.get("name"),
    category: data.get("category"),
    size: data.get("size"),
    price: Number(data.get("price")),
    condition: data.get("condition"),
    location: data.get("location"),
    contact: data.get("contact"),
    seller: "New seller",
    description: data.get("description"),
    submittedAt: "Submitted just now"
  });
  form.reset();
  formMessage.textContent = "Listing sent to admin for approval.";
  showToast("Listing added to pending approvals.");
  renderAdmin();
}

function adminAction(event) {
  const approveIndex = event.target.dataset.approve;
  const removeIndex = event.target.dataset.remove;
  const clearReportIndex = event.target.dataset.clearReport;

  if (approveIndex !== undefined) {
    const [approved] = pendingListings.splice(Number(approveIndex), 1);
    listings.unshift(approved);
    updateLocationOptions();
    renderListings();
    renderAdmin();
    showToast("Listing approved.");
  }

  if (removeIndex !== undefined) {
    pendingListings.splice(Number(removeIndex), 1);
    renderAdmin();
    showToast("Pending listing removed.");
  }

  if (clearReportIndex !== undefined) {
    reportedListings.splice(Number(clearReportIndex), 1);
    renderAdmin();
    showToast("Report marked as reviewed.");
  }
}

document.querySelectorAll("[data-jump-category]").forEach((link) => {
  link.addEventListener("click", () => {
    categoryFilter.value = link.dataset.jumpCategory;
    renderListings();
  });
});

document.querySelector("[data-featured-view]")?.addEventListener("click", (event) => {
  openListing(event.currentTarget.dataset.featuredView);
});

[searchInput, categoryFilter, locationFilter, priceFilter].forEach((control) => {
  control.addEventListener("input", renderListings);
});

form.addEventListener("submit", submitListing);
adminList.addEventListener("click", adminAction);
reportList.addEventListener("click", adminAction);
grid.addEventListener("click", (event) => {
  if (event.target.dataset.view) {
    openListing(event.target.dataset.view);
  }

  if (event.target.dataset.report) {
    reportListing(event.target.dataset.report, event.target);
  }
});

dialogContent.addEventListener("click", (event) => {
  if (event.target.dataset.report) {
    reportListing(event.target.dataset.report, event.target);
  }

  if (event.target.dataset.copyContact) {
    navigator.clipboard?.writeText(event.target.dataset.copyContact);
    showToast("Contact copied.");
  }
});

closeDialog.addEventListener("click", () => listingDialog.close());

updateLocationOptions();
renderListings();
renderAdmin();
