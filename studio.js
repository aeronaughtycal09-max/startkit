#!/usr/bin/env node
/**
 * LaunchKit Live Studio Server (Node.js)
 * Zero-dependency local development server for LaunchKit Showcase.
 */

const http = require("http");
const fs = require("fs");
const path = require("path");

const BASE_DIR = __dirname;
const TEMPLATES_DIR = path.join(BASE_DIR, "templates");
const PORT = parseInt(process.env.PORT || "3000", 10);

const MIME_TYPES = {
  ".html": "text/html; charset=utf-8",
  ".css": "text/css; charset=utf-8",
  ".js": "application/javascript; charset=utf-8",
  ".json": "application/json; charset=utf-8",
  ".png": "image/png",
  ".jpg": "image/jpeg",
  ".jpeg": "image/jpeg",
  ".svg": "image/svg+xml",
  ".ico": "image/x-icon",
  ".webp": "image/webp",
  ".woff2": "font/woff2"
};

function checkScreenshots(slug) {
  const sDir = path.join(TEMPLATES_DIR, slug, "screenshots");
  const expected = {
    desktop: path.join(sDir, "desktop.png"),
    tablet: path.join(sDir, "tablet.png"),
    mobile: path.join(sDir, "mobile.png")
  };
  const status = {};
  const missing = [];
  for (const [k, v] of Object.entries(expected)) {
    const exists = fs.existsSync(v) && fs.statSync(v).isFile();
    status[k] = exists;
    if (!exists) missing.push(k);
  }
  return {
    slug,
    screenshotsDirExists: fs.existsSync(sDir) && fs.statSync(sDir).isDirectory(),
    status,
    allPresent: missing.length === 0,
    missing,
    paths: {
      desktop: `templates/${slug}/screenshots/desktop.png`,
      tablet: `templates/${slug}/screenshots/tablet.png`,
      mobile: `templates/${slug}/screenshots/mobile.png`
    }
  };
}

function getTemplateFolders() {
  if (!fs.existsSync(TEMPLATES_DIR)) return [];
  return fs.readdirSync(TEMPLATES_DIR).filter(d => {
    return !d.startsWith(".") && fs.statSync(path.join(TEMPLATES_DIR, d)).isDirectory();
  }).sort();
}

const server = http.createServer((req, res) => {
  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "GET, POST, OPTIONS");
  res.setHeader("Access-Control-Allow-Headers", "Content-Type");
  res.setHeader("Cache-Control", "no-cache, no-store, must-revalidate");

  if (req.method === "OPTIONS") {
    res.writeHead(200);
    return res.end();
  }

  const url = new URL(req.url, `http://${req.headers.host || "localhost"}`);
  const pathname = url.pathname;

  // GET API
  if (req.method === "GET") {
    if (pathname === "/api/status") {
      res.writeHead(200, { "Content-Type": "application/json" });
      return res.end(JSON.stringify({
        status: "ok",
        mode: "live_studio",
        baseDir: BASE_DIR,
        templatesDir: TEMPLATES_DIR,
        templatesCount: getTemplateFolders().length
      }, null, 2));
    }

    if (pathname === "/api/scan") {
      const diskFolders = getTemplateFolders();
      const tPath = path.join(BASE_DIR, "templates.json");
      let known = new Set();
      if (fs.existsSync(tPath)) {
        try {
          const tList = JSON.parse(fs.readFileSync(tPath, "utf-8"));
          known = new Set(tList.map(t => t.slug).filter(Boolean));
        } catch (e) {}
      }

      const foldersStatus = {};
      diskFolders.forEach(slug => {
        foldersStatus[slug] = checkScreenshots(slug);
      });

      const newSlugs = diskFolders.filter(f => !known.has(f));
      const newTemplates = newSlugs.map(slug => {
        const st = foldersStatus[slug];
        const name = slug.replace(/-/g, " ").replace(/\w/g, c => c.toUpperCase());
        return {
          slug,
          name,
          screenshotsStatus: st,
          screenshots: st.allPresent ? st.paths : { desktop: null, tablet: null, mobile: null }
        };
      });

      res.writeHead(200, { "Content-Type": "application/json" });
      return res.end(JSON.stringify({
        success: true,
        totalOnDisk: diskFolders.length,
        knownCount: known.size,
        newFolders: newSlugs,
        newTemplates,
        foldersStatus,
        allFolders: diskFolders
      }, null, 2));
    }

    if (pathname === "/api/template-screenshots") {
      const slug = url.searchParams.get("slug");
      if (!slug) {
        res.writeHead(400, { "Content-Type": "application/json" });
        return res.end(JSON.stringify({ error: "Missing slug parameter" }));
      }
      res.writeHead(200, { "Content-Type": "application/json" });
      return res.end(JSON.stringify(checkScreenshots(slug), null, 2));
    }

    if (pathname === "/api/templates") {
      const tPath = path.join(BASE_DIR, "templates.json");
      if (fs.existsSync(tPath)) {
        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(fs.readFileSync(tPath, "utf-8"));
      }
      res.writeHead(200, { "Content-Type": "application/json" });
      return res.end("[]");
    }

    if (pathname === "/api/config") {
      const cPath = path.join(BASE_DIR, "site-config.json");
      if (fs.existsSync(cPath)) {
        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(fs.readFileSync(cPath, "utf-8"));
      }
      res.writeHead(200, { "Content-Type": "application/json" });
      return res.end("{}");
    }

    // Routing for editor
    if (pathname === "/" || pathname === "/editor" || pathname === "/editor/") {
      const edFile = path.join(BASE_DIR, "launchkit-editor.html");
      if (fs.existsSync(edFile)) {
        res.writeHead(200, { "Content-Type": "text/html; charset=utf-8" });
        return res.end(fs.readFileSync(edFile));
      }
    }

    // Static files from BASE_DIR
    const rel = pathname.replace(/^\/+/, "");
    const candidate = path.join(BASE_DIR, rel);
    if (fs.existsSync(candidate)) {
      if (fs.statSync(candidate).isDirectory()) {
        const idx = path.join(candidate, "index.html");
        if (fs.existsSync(idx)) {
          res.writeHead(200, { "Content-Type": "text/html; charset=utf-8" });
          return res.end(fs.readFileSync(idx));
        }
      } else {
        const ext = path.extname(candidate).toLowerCase();
        const mime = MIME_TYPES[ext] || "application/octet-stream";
        res.writeHead(200, { "Content-Type": mime });
        return res.end(fs.readFileSync(candidate));
      }
    }

    res.writeHead(404, { "Content-Type": "text/plain" });
    return res.end(`File not found: ${pathname}`);
  }

  // POST API
  if (req.method === "POST") {
    let bodyData = "";
    req.on("data", chunk => { bodyData += chunk; });
    req.on("end", () => {
      let body = {};
      try { body = JSON.parse(bodyData); } catch (e) {}

      if (pathname === "/api/save" || pathname === "/api/save_html") {
        const filename = body.filename || "index.html";
        const updated = [];

        if (body.html) {
          fs.writeFileSync(path.join(BASE_DIR, filename), body.html, "utf-8");
          updated.push(filename);
        }

        if (body.templates) {
          fs.writeFileSync(path.join(BASE_DIR, "templates.json"), JSON.stringify(body.templates, null, 2), "utf-8");
          updated.push("templates.json");
        }

        if (body.config) {
          fs.writeFileSync(path.join(BASE_DIR, "site-config.json"), JSON.stringify(body.config, null, 2), "utf-8");
          updated.push("site-config.json");
        }

        if (body.features) {
          fs.writeFileSync(path.join(BASE_DIR, "features.json"), JSON.stringify(body.features, null, 2), "utf-8");
          updated.push("features.json");
        }

        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(JSON.stringify({ success: true, updated }));
      }

      if (pathname === "/api/save_templates") {
        const data = Array.isArray(body) ? body : (body.templates || []);
        fs.writeFileSync(path.join(BASE_DIR, "templates.json"), JSON.stringify(data, null, 2), "utf-8");
        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(JSON.stringify({ success: true, file: "templates.json" }));
      }

      if (pathname === "/api/save_config") {
        fs.writeFileSync(path.join(BASE_DIR, "site-config.json"), JSON.stringify(body, null, 2), "utf-8");
        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(JSON.stringify({ success: true, file: "site-config.json" }));
      }

      if (pathname === "/api/upload-screenshot") {
        const { slug, type, data } = body;
        if (!slug || !data) {
          res.writeHead(400, { "Content-Type": "application/json" });
          return res.end(JSON.stringify({ error: "Missing slug or data" }));
        }

        const base64Data = data.includes(",") ? data.split(",")[1] : data;
        const buf = Buffer.from(base64Data, "base64");
        const targetDir = path.join(TEMPLATES_DIR, slug, "screenshots");
        fs.mkdirSync(targetDir, { recursive: true });
        const targetFile = path.join(targetDir, `${type || "desktop"}.png`);
        fs.writeFileSync(targetFile, buf);

        res.writeHead(200, { "Content-Type": "application/json" });
        return res.end(JSON.stringify({
          success: true,
          path: `templates/${slug}/screenshots/${type || "desktop"}.png`,
          bytes: buf.length
        }));
      }

      res.writeHead(404, { "Content-Type": "text/plain" });
      return res.end("Not Found");
    });
    return;
  }
});

server.listen(PORT, () => {
  console.log(`LaunchKit Live Studio running at http://localhost:${PORT}`);
  console.log(`   Root:      ${BASE_DIR}`);
  console.log(`   Templates: ${TEMPLATES_DIR}`);
});
