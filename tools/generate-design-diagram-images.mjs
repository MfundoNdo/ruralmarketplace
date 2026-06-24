import { mkdirSync, writeFileSync } from "node:fs";
import { join } from "node:path";

const outDir = join(process.cwd(), "docs", "diagram-images");
mkdirSync(outDir, { recursive: true });

const palette = {
  bg: "#f8fafc",
  ink: "#172554",
  muted: "#475569",
  line: "#1d4ed8",
  card: "#ffffff",
  card2: "#eef6ff",
  green: "#dcfce7",
  amber: "#fef3c7",
  rose: "#ffe4e6",
  violet: "#ede9fe",
  cyan: "#cffafe",
  gray: "#e2e8f0",
};

function esc(value) {
  return String(value)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
}

function wrap(text, max = 28) {
  const words = String(text).split(/\s+/);
  const lines = [];
  let line = "";
  for (const word of words) {
    const next = line ? `${line} ${word}` : word;
    if (next.length > max && line) {
      lines.push(line);
      line = word;
    } else {
      line = next;
    }
  }
  if (line) lines.push(line);
  return lines;
}

function svg(width, height, body) {
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
  <defs>
    <filter id="shadow" x="-10%" y="-10%" width="120%" height="130%">
      <feDropShadow dx="0" dy="4" stdDeviation="5" flood-color="#0f172a" flood-opacity="0.12"/>
    </filter>
    <marker id="arrow" markerWidth="10" markerHeight="10" refX="8" refY="3" orient="auto" markerUnits="strokeWidth">
      <path d="M0,0 L0,6 L8,3 z" fill="${palette.line}"/>
    </marker>
  </defs>
  <rect width="100%" height="100%" fill="${palette.bg}"/>
  ${body}
</svg>`;
}

function title(text, subtitle = "") {
  return `<text x="40" y="52" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="30" font-weight="700">${esc(text)}</text>
  ${subtitle ? `<text x="40" y="82" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="15">${esc(subtitle)}</text>` : ""}`;
}

function box(x, y, w, h, label, fill = palette.card, stroke = palette.line, options = {}) {
  const { fontSize = 16, radius = 12, weight = 700, max = 20 } = options;
  const lines = wrap(label, max);
  const startY = y + h / 2 - ((lines.length - 1) * fontSize * 0.6);
  const text = lines
    .map((line, i) => `<text x="${x + w / 2}" y="${startY + i * fontSize * 1.2}" text-anchor="middle" dominant-baseline="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="${fontSize}" font-weight="${weight}">${esc(line)}</text>`)
    .join("\n");
  return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${radius}" fill="${fill}" stroke="${stroke}" stroke-width="2" filter="url(#shadow)"/>
  ${text}`;
}

function store(x, y, w, h, label) {
  return `<path d="M${x + 18},${y} H${x + w - 18} Q${x + w},${y} ${x + w},${y + 18} V${y + h - 18} Q${x + w},${y + h} ${x + w - 18},${y + h} H${x + 18} Q${x},${y + h} ${x},${y + h - 18} V${y + 18} Q${x},${y} ${x + 18},${y}" fill="${palette.card2}" stroke="${palette.line}" stroke-width="2" filter="url(#shadow)"/>
  <line x1="${x}" y1="${y + 32}" x2="${x + w}" y2="${y + 32}" stroke="${palette.line}" stroke-width="2"/>
  <text x="${x + w / 2}" y="${y + 21}" text-anchor="middle" dominant-baseline="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="14" font-weight="700">${esc(label.split("|")[0])}</text>
  <text x="${x + w / 2}" y="${y + 58}" text-anchor="middle" dominant-baseline="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="15" font-weight="700">${esc(label.split("|")[1] || "")}</text>`;
}

function arrow(x1, y1, x2, y2, label = "", bend = "") {
  const d = bend || `M${x1},${y1} L${x2},${y2}`;
  const mx = (x1 + x2) / 2;
  const my = (y1 + y2) / 2 - 8;
  return `<path d="${d}" fill="none" stroke="${palette.line}" stroke-width="2.2" marker-end="url(#arrow)"/>
  ${label ? `<rect x="${mx - label.length * 3.6 - 8}" y="${my - 16}" width="${label.length * 7.2 + 16}" height="22" rx="11" fill="${palette.bg}" stroke="${palette.gray}"/>
  <text x="${mx}" y="${my - 1}" text-anchor="middle" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="12">${esc(label)}</text>` : ""}`;
}

function card(x, y, w, h, name, responsibilities, collaborators, fill = palette.card) {
  const resp = responsibilities.flatMap((item) => wrap(item, 38));
  const collab = wrap(collaborators, 32);
  return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="10" fill="${fill}" stroke="${palette.line}" stroke-width="2" filter="url(#shadow)"/>
  <text x="${x + 16}" y="${y + 28}" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="18" font-weight="700">${esc(name)}</text>
  <line x1="${x}" y1="${y + 42}" x2="${x + w}" y2="${y + 42}" stroke="${palette.line}" stroke-width="2"/>
  <text x="${x + 16}" y="${y + 66}" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="13" font-weight="700">Responsibilities</text>
  ${resp.map((line, i) => `<text x="${x + 18}" y="${y + 88 + i * 17}" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="12">${i === 0 || responsibilities.some((r) => wrap(r, 38)[0] === line) ? "• " : "  "}${esc(line)}</text>`).join("\n")}
  <text x="${x + 16}" y="${y + h - 46}" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="13" font-weight="700">Collaborators</text>
  ${collab.map((line, i) => `<text x="${x + 18}" y="${y + h - 24 + i * 16}" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="12">${esc(line)}</text>`).join("\n")}`;
}

function makeCrc() {
  const cards = [
    ["User", ["Stores account and role details", "Registers, logs in, and uses sessions"], "Role, Listing, Report, ContactRequest"],
    ["Listing", ["Stores clothing item details", "Moves from pending to approved or removed"], "User, Category, ListingImage, AdminAction"],
    ["Category", ["Groups clothing types", "Supports browsing and filtering"], "Listing, MarketplacePage"],
    ["Report", ["Stores buyer safety reports", "Tracks review and action status"], "Listing, User, AdminDashboard"],
    ["ContactRequest", ["Stores buyer contact message", "Connects buyer interest to a listing"], "Buyer, Listing, Seller"],
    ["AdminAction", ["Records moderation decisions", "Keeps an audit trail"], "Admin, User, Listing, Report"],
    ["MarketplacePage", ["Shows approved listings", "Handles search, filter, view, report, contact"], "Buyer, Seller, Listing"],
    ["AdminDashboard", ["Authorizes admin role", "Approves, removes, and reviews reports"], "Admin, Listing, Report, AdminAction"],
    ["AuthController", ["Validates registration and login", "Starts and ends sessions"], "User, Session, Database"],
  ];
  let body = title("CRC Cards", "Main classes for the Local Casual Market project");
  cards.forEach((c, i) => {
    const col = i % 3;
    const row = Math.floor(i / 3);
    body += card(40 + col * 380, 120 + row * 250, 340, 210, c[0], c[1], c[2], i % 2 ? "#ffffff" : "#f0f9ff");
  });
  writeFileSync(join(outDir, "01-crc-cards.svg"), svg(1180, 900, body));
}

function makeErd() {
  const entities = [
    ["ROLES", 60, 130, palette.violet, ["id PK", "name UK", "description"]],
    ["USERS", 360, 115, palette.cyan, ["id PK", "role_id FK", "full_name", "email UK", "role", "status"]],
    ["CATEGORIES", 720, 130, palette.green, ["id PK", "name UK", "is_active"]],
    ["LISTINGS", 360, 350, palette.amber, ["id PK", "user_id FK", "category_id FK", "name", "price", "status"]],
    ["LISTING_IMAGES", 70, 585, palette.card, ["id PK", "listing_id FK", "image_path", "is_primary"]],
    ["REPORTS", 360, 585, palette.rose, ["id PK", "listing_id FK", "reported_by_user_id FK", "status"]],
    ["CONTACT_REQUESTS", 690, 585, palette.card, ["id PK", "listing_id FK", "buyer_user_id FK", "message", "status"]],
    ["ADMIN_ACTIONS", 980, 350, palette.card2, ["id PK", "admin_user_id FK", "listing_id FK", "report_id FK", "action_type"]],
  ];
  let body = title("Enhanced Entity Relationship Diagram", "Database design from schema.sql");
  for (const [name, x, y, fill, fields] of entities) {
    body += `<rect x="${x}" y="${y}" width="230" height="${75 + fields.length * 25}" rx="10" fill="${fill}" stroke="${palette.line}" stroke-width="2" filter="url(#shadow)"/>
    <text x="${x + 115}" y="${y + 28}" text-anchor="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="17" font-weight="700">${name}</text>
    <line x1="${x}" y1="${y + 42}" x2="${x + 230}" y2="${y + 42}" stroke="${palette.line}" stroke-width="2"/>
    ${fields.map((f, i) => `<text x="${x + 18}" y="${y + 68 + i * 25}" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="13">${esc(f)}</text>`).join("\n")}`;
  }
  body += arrow(290, 210, 360, 210, "1 to many");
  body += arrow(590, 210, 720, 210, "uses");
  body += arrow(475, 270, 475, 350, "creates");
  body += arrow(835, 270, 590, 410, "groups");
  body += arrow(360, 460, 300, 635, "has images");
  body += arrow(475, 510, 475, 585, "reported");
  body += arrow(590, 470, 690, 645, "contacted");
  body += arrow(590, 430, 980, 430, "moderated");
  body += arrow(590, 685, 980, 500, "resolved");
  writeFileSync(join(outDir, "02-enhanced-erd.svg"), svg(1240, 840, body));
}

function makeContext() {
  let body = title("Context Diagram", "External actors and the Local Casual Market system boundary");
  body += box(470, 250, 330, 150, "Local Casual Market System", palette.card2, palette.line, { fontSize: 21, max: 22 });
  body += box(70, 135, 180, 90, "Buyer", palette.green);
  body += box(70, 470, 180, 90, "Seller", palette.amber);
  body += box(970, 160, 200, 90, "Administrator", palette.rose);
  body += store(955, 480, 220, 100, "Database|MySQL");
  body += arrow(250, 180, 470, 285, "browse, report, contact");
  body += arrow(470, 325, 250, 190, "approved listings");
  body += arrow(250, 515, 470, 365, "submit listing");
  body += arrow(470, 380, 250, 525, "approval status");
  body += arrow(970, 205, 800, 285, "moderate");
  body += arrow(800, 330, 970, 220, "dashboard");
  body += arrow(800, 360, 955, 520, "read and write data");
  body += arrow(955, 555, 800, 380, "stored records");
  writeFileSync(join(outDir, "03-context-diagram.svg"), svg(1220, 720, body));
}

function makeDfd() {
  let body = title("Data Flow Diagram", "Level 0 and Level 1 data movement for the marketplace");
  body += `<text x="40" y="100" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="20" font-weight="700">Level 0</text>`;
  body += box(420, 140, 260, 95, "0. Local Casual Market", palette.card2);
  body += box(70, 110, 150, 70, "Buyer", palette.green);
  body += box(70, 230, 150, 70, "Seller", palette.amber);
  body += box(860, 110, 170, 70, "Admin", palette.rose);
  body += store(850, 230, 190, 80, "D1-D6|Data stores");
  body += arrow(220, 145, 420, 170, "browse/report");
  body += arrow(220, 265, 420, 205, "listing details");
  body += arrow(860, 145, 680, 175, "decisions");
  body += arrow(680, 210, 850, 265, "records");
  body += arrow(420, 195, 220, 155, "listings");
  body += arrow(680, 175, 860, 155, "dashboard");

  body += `<text x="40" y="395" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="20" font-weight="700">Level 1</text>`;
  const p = [
    ["1. Manage Accounts", 70, 430],
    ["2. Browse Marketplace", 340, 430],
    ["3. Submit Listing", 610, 430],
    ["4. Moderate Listings", 880, 430],
    ["5. Handle Reports", 340, 650],
    ["6. Handle Contact Requests", 610, 650],
  ];
  for (const [name, x, y] of p) body += box(x, y, 190, 78, name, palette.card);
  body += store(70, 570, 190, 78, "D1|Users");
  body += store(340, 570, 190, 78, "D2|Categories");
  body += store(610, 570, 190, 78, "D3|Listings");
  body += store(880, 570, 190, 78, "D6|Admin actions");
  body += store(340, 765, 190, 78, "D4|Reports");
  body += store(610, 765, 190, 78, "D5|Contact requests");
  body += arrow(165, 508, 165, 570, "accounts");
  body += arrow(435, 508, 435, 570, "categories");
  body += arrow(705, 508, 705, 570, "pending");
  body += arrow(880, 470, 800, 570, "status");
  body += arrow(975, 508, 975, 570, "audit");
  body += arrow(435, 728, 435, 765, "reports");
  body += arrow(705, 728, 705, 765, "messages");
  body += arrow(530, 470, 610, 470, "selected item");
  body += arrow(705, 650, 705, 648, "");
  writeFileSync(join(outDir, "04-data-flow-diagram.svg"), svg(1120, 900, body));
}

function makeUseCase() {
  let body = title("Use Case Diagram", "Main user goals supported by the Local Casual Market system");
  body += `<rect x="250" y="115" width="760" height="650" rx="18" fill="#ffffff" stroke="${palette.line}" stroke-width="2" filter="url(#shadow)"/>
  <text x="630" y="148" text-anchor="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="20" font-weight="700">Local Casual Market System</text>`;
  body += box(60, 170, 140, 65, "Buyer", palette.green);
  body += box(60, 470, 140, 65, "Seller", palette.amber);
  body += box(1050, 270, 160, 65, "Administrator", palette.rose);
  const cases = [
    ["Register account", 315, 190],
    ["Login", 315, 280],
    ["Browse listings", 315, 370],
    ["Search and filter", 315, 460],
    ["View item details", 315, 550],
    ["Copy seller contact", 570, 235],
    ["Send contact request", 570, 325],
    ["Report listing", 570, 415],
    ["Submit clothing listing", 570, 540],
    ["Login with admin role", 800, 220],
    ["View admin dashboard", 800, 310],
    ["Approve listing", 800, 400],
    ["Remove listing", 800, 490],
    ["Review reported listing", 800, 580],
  ];
  const buyerTargets = [[315, 190], [315, 280], [315, 370], [315, 460], [315, 550], [570, 235], [570, 325], [570, 415]];
  for (const [x, y] of buyerTargets) body += `<line x1="200" y1="202" x2="${x}" y2="${y + 30}" stroke="${palette.muted}" stroke-width="1.7"/>`;
  const sellerTargets = [[315, 190], [315, 280], [315, 370], [315, 550], [570, 540]];
  for (const [x, y] of sellerTargets) body += `<line x1="200" y1="502" x2="${x}" y2="${y + 30}" stroke="${palette.muted}" stroke-width="1.7"/>`;
  const adminTargets = [[800, 220], [800, 310], [800, 400], [800, 490], [800, 580]];
  for (const [x, y] of adminTargets) body += `<line x1="1050" y1="302" x2="${x + 175}" y2="${y + 30}" stroke="${palette.muted}" stroke-width="1.7"/>`;
  for (const [name, x, y] of cases) {
    body += `<ellipse cx="${x + 85}" cy="${y + 30}" rx="90" ry="34" fill="${palette.card2}" stroke="${palette.line}" stroke-width="2"/>
    <text x="${x + 85}" y="${y + 31}" text-anchor="middle" dominant-baseline="middle" fill="${palette.ink}" font-family="Arial, sans-serif" font-size="13" font-weight="700">${esc(name)}</text>`;
  }
  body += `<text x="615" y="705" fill="${palette.muted}" font-family="Arial, sans-serif" font-size="13">Include/extend relationships: search, contact, and report build on browsing and viewing item details.</text>`;
  writeFileSync(join(outDir, "05-use-case-diagram.svg"), svg(1260, 820, body));
}

function makeIndex() {
  const files = [
    "01-crc-cards.svg",
    "02-enhanced-erd.svg",
    "03-context-diagram.svg",
    "04-data-flow-diagram.svg",
    "05-use-case-diagram.svg",
  ];
  const html = `<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Design Diagram Images</title>
  <style>
    body { margin: 0; font-family: Arial, sans-serif; background: #e2e8f0; color: #172554; }
    main { max-width: 1320px; margin: 0 auto; padding: 32px; }
    section { margin: 0 0 32px; background: white; padding: 16px; border-radius: 12px; }
    img { width: 100%; height: auto; display: block; border: 1px solid #cbd5e1; border-radius: 8px; }
  </style>
</head>
<body>
  <main>
    ${files.map((file) => `<section><h2>${file}</h2><img src="${file}" alt="${file}"></section>`).join("\n")}
  </main>
</body>
</html>`;
  writeFileSync(join(outDir, "index.html"), html);
}

makeCrc();
makeErd();
makeContext();
makeDfd();
makeUseCase();
makeIndex();

console.log(`Generated diagram images in ${outDir}`);
