import { spawn } from "node:child_process";
import { mkdir, writeFile } from "node:fs/promises";
import { fileURLToPath, pathToFileURL } from "node:url";
import path from "node:path";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const projectRoot = path.resolve(__dirname, "..");
const htmlUrl = pathToFileURL(path.join(projectRoot, "index.html")).href;
const outputDir = path.join(projectRoot, "prototype-screenshots");
const chromePath = "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe";
const port = 9337;

const viewports = [
  { label: "smartphone", width: 390, height: 844 },
  { label: "tablet", width: 768, height: 1024 },
  { label: "desktop", width: 1440, height: 1000 },
];

function wait(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function fetchJson(url, options) {
  const response = await fetch(url, options);
  if (!response.ok) {
    throw new Error(`Request failed: ${response.status} ${response.statusText}`);
  }
  return response.json();
}

async function waitForChrome() {
  for (let i = 0; i < 60; i += 1) {
    try {
      return await fetchJson(`http://127.0.0.1:${port}/json/version`);
    } catch {
      await wait(250);
    }
  }
  throw new Error("Chrome did not open a debugging endpoint.");
}

function connect(wsUrl) {
  const socket = new WebSocket(wsUrl);
  let nextId = 1;
  const pending = new Map();

  socket.addEventListener("message", (event) => {
    const data = JSON.parse(event.data);
    if (!data.id || !pending.has(data.id)) return;
    const { resolve, reject } = pending.get(data.id);
    pending.delete(data.id);
    if (data.error) {
      reject(new Error(data.error.message));
    } else {
      resolve(data.result);
    }
  });

  const open = new Promise((resolve, reject) => {
    socket.addEventListener("open", resolve, { once: true });
    socket.addEventListener("error", reject, { once: true });
  });

  async function send(method, params = {}) {
    await open;
    const id = nextId;
    nextId += 1;
    socket.send(JSON.stringify({ id, method, params }));
    return new Promise((resolve, reject) => pending.set(id, { resolve, reject }));
  }

  return { send, close: () => socket.close() };
}

async function createPage(browser, url) {
  const { targetId } = await browser.send("Target.createTarget", { url });
  const { webSocketDebuggerUrl } = await fetchJson(`http://127.0.0.1:${port}/json/list`).then((targets) =>
    targets.find((target) => target.id === targetId)
  );
  return connect(webSocketDebuggerUrl);
}

async function evaluate(page, expression) {
  const result = await page.send("Runtime.evaluate", {
    expression,
    awaitPromise: true,
    returnByValue: true,
  });
  return result.result.value;
}

async function waitForDocument(page) {
  for (let i = 0; i < 40; i += 1) {
    const ready = await evaluate(page, "document.readyState");
    if (ready === "complete") return;
    await wait(100);
  }
  throw new Error("Timed out waiting for the prototype page to load.");
}

async function capture(page, fileName, clip) {
  const screenshot = await page.send("Page.captureScreenshot", {
    format: "png",
    fromSurface: true,
    captureBeyondViewport: true,
    clip,
  });
  await writeFile(path.join(outputDir, fileName), Buffer.from(screenshot.data, "base64"));
}

async function captureViewport(page, fileName, viewport) {
  const screenshot = await page.send("Page.captureScreenshot", {
    format: "png",
    fromSurface: true,
  });
  await writeFile(path.join(outputDir, fileName), Buffer.from(screenshot.data, "base64"));
}

async function main() {
  await mkdir(outputDir, { recursive: true });

  const chrome = spawn(chromePath, [
    "--headless=new",
    "--disable-gpu",
    "--no-sandbox",
    "--disable-cache",
    `--remote-debugging-port=${port}`,
    "about:blank",
  ], {
    stdio: "ignore",
    windowsHide: true,
  });

  try {
    const { webSocketDebuggerUrl } = await waitForChrome();
    const browser = connect(webSocketDebuggerUrl);

    for (const viewport of viewports) {
      const page = await createPage(browser, htmlUrl);
      await page.send("Page.enable");
      await page.send("Runtime.enable");
      await page.send("Emulation.setDeviceMetricsOverride", {
        width: viewport.width,
        height: viewport.height,
        deviceScaleFactor: 1,
        mobile: viewport.width < 700,
      });
      await page.send("Page.navigate", { url: htmlUrl });
      await waitForDocument(page);
      await wait(500);

      await evaluate(page, "window.scrollTo(0, 0)");
      await wait(200);
      await captureViewport(page, `main-website-${viewport.label}.png`, viewport);

      await evaluate(page, `(() => {
        document.body.style.paddingBottom = "${viewport.height}px";
        const admin = document.querySelector("#admin");
        const topbar = document.querySelector(".topbar");
        const topbarStyle = topbar ? window.getComputedStyle(topbar) : null;
        const offset = topbarStyle?.position === "sticky" ? topbar.getBoundingClientRect().height + 8 : 0;
        const top = admin.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo(0, Math.max(0, top));
      })()`);
      await wait(200);
      await captureViewport(page, `admin-website-${viewport.label}.png`, viewport);

      page.close();
    }

    browser.close();
  } finally {
    chrome.kill();
  }

  console.log(`Prototype screenshots saved to ${outputDir}`);
}

main().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
