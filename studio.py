#!/usr/bin/env python3
"""
LaunchKit Live Studio Server (Python)
Zero-dependency local development server for LaunchKit Showcase.

Features:
- Serves LaunchKit Studio Editor and Showcase pages
- Direct disk-save API: updates root index.html, standard.html, premium.html, templates.json, site-config.json
- Template scanner: inspects templates/ folder and screenshot readiness
- Dynamic screenshot upload endpoint
"""

import http.server
import json
import os
import sys
import urllib.parse
import mimetypes
import base64

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
TEMPLATES_DIR = os.path.join(BASE_DIR, "templates")

PORT = int(os.environ.get("PORT", 3000))

def check_screenshots(slug):
    """
    Checks if templates/<slug>/screenshots/ contains desktop, tablet, and mobile pngs.
    """
    s_dir = os.path.join(TEMPLATES_DIR, slug, "screenshots")
    expected = {
        "desktop": os.path.join(s_dir, "desktop.png"),
        "tablet": os.path.join(s_dir, "tablet.png"),
        "mobile": os.path.join(s_dir, "mobile.png"),
    }
    status = {}
    missing = []
    for k, v in expected.items():
        exists = os.path.isfile(v)
        status[k] = exists
        if not exists:
            missing.append(k)

    return {
        "slug": slug,
        "screenshotsDirExists": os.path.isdir(s_dir),
        "status": status,
        "allPresent": len(missing) == 0,
        "missing": missing,
        "paths": {
            "desktop": f"templates/{slug}/screenshots/desktop.png",
            "tablet": f"templates/{slug}/screenshots/tablet.png",
            "mobile": f"templates/{slug}/screenshots/mobile.png",
        }
    }

class StudioHandler(http.server.BaseHTTPRequestHandler):

    def end_headers(self):
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
        self.send_header("Access-Control-Allow-Headers", "Content-Type")
        self.send_header("Cache-Control", "no-cache, no-store, must-revalidate")
        super().end_headers()

    def do_OPTIONS(self):
        self.send_response(200)
        self.end_headers()

    def send_json(self, data, status=200):
        body = json.dumps(data, indent=2).encode('utf-8')
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def serve_file(self, filepath, mime_type=None):
        if not os.path.isfile(filepath):
            self.send_error(404, "File not found")
            return
        if mime_type is None:
            mime_type, _ = mimetypes.guess_type(filepath)
            if mime_type is None:
                mime_type = "application/octet-stream"

        try:
            with open(filepath, "rb") as f:
                data = f.read()
            self.send_response(200)
            self.send_header("Content-Type", mime_type)
            self.send_header("Content-Length", str(len(data)))
            self.end_headers()
            self.wfile.write(data)
        except Exception as e:
            self.send_error(500, f"Error reading file: {e}")

    def get_template_folders(self):
        if not os.path.isdir(TEMPLATES_DIR):
            return []
        items = []
        for d in sorted(os.listdir(TEMPLATES_DIR)):
            full = os.path.join(TEMPLATES_DIR, d)
            if os.path.isdir(full) and not d.startswith("."):
                items.append(d)
        return items

    def handle_api_scan(self):
        disk_folders = self.get_template_folders()
        t_path = os.path.join(BASE_DIR, "templates.json")
        known_slugs = set()
        if os.path.exists(t_path):
            try:
                with open(t_path, "r", encoding="utf-8") as f:
                    t_list = json.load(f)
                    known_slugs = {t.get("slug") for t in t_list if t.get("slug")}
            except Exception:
                pass

        folders_status = {}
        for slug in disk_folders:
            folders_status[slug] = check_screenshots(slug)

        new_slugs = [f for f in disk_folders if f not in known_slugs]
        new_templates = []
        for slug in new_slugs:
            st = folders_status[slug]
            name = slug.replace("-", " ").title()
            new_templates.append({
                "slug": slug,
                "name": name,
                "screenshotsStatus": st,
                "screenshots": st.get("paths") if st.get("allPresent") else {
                    "desktop": None, "tablet": None, "mobile": None
                }
            })

        self.send_json({
            "success": True,
            "totalOnDisk": len(disk_folders),
            "knownCount": len(known_slugs),
            "newFolders": new_slugs,
            "newTemplates": new_templates,
            "foldersStatus": folders_status,
            "allFolders": disk_folders
        })

    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        path = parsed.path
        query = urllib.parse.parse_qs(parsed.query)

        # API: Visitor Analytics
        if path == "/api/visits":
            a_path = os.path.join(BASE_DIR, "analytics.json")
            if os.path.isfile(a_path):
                try:
                    with open(a_path, "r", encoding="utf-8") as f:
                        self.send_json(json.load(f))
                        return
                except Exception:
                    pass
            self.send_json({
                "totalVisits": 0,
                "uniqueVisits": 0,
                "pages": {"index.html": 0, "standard.html": 0, "premium.html": 0},
                "lastVisit": None,
                "history": []
            })
            return

        # API: Status & Health
        if path == "/api/status":
            self.send_json({
                "status": "ok",
                "mode": "live_studio",
                "baseDir": BASE_DIR,
                "templatesDir": TEMPLATES_DIR,
                "templatesCount": len(self.get_template_folders())
            })
            return

        # API: Scan templates folder on disk
        if path == "/api/scan":
            self.handle_api_scan()
            return

        # API: Check screenshots for a specific template
        if path == "/api/template-screenshots":
            slug = query.get("slug", [""])[0]
            if not slug:
                self.send_json({"error": "Missing slug query parameter"}, 400)
                return
            status = check_screenshots(slug)
            self.send_json(status)
            return

        # API: Get current templates.json
        if path == "/api/templates":
            t_path = os.path.join(BASE_DIR, "templates.json")
            if os.path.exists(t_path):
                with open(t_path, "r", encoding="utf-8") as f:
                    data = json.load(f)
                self.send_json(data)
            else:
                self.send_json([])
            return

        # API: Get current site-config.json
        if path == "/api/config":
            c_path = os.path.join(BASE_DIR, "site-config.json")
            if os.path.exists(c_path):
                with open(c_path, "r", encoding="utf-8") as f:
                    data = json.load(f)
                self.send_json(data)
            else:
                self.send_json({})
            return

        # Routing for Editor
        if path in ["/", "/editor", "/editor/"]:
            ed_file = os.path.join(BASE_DIR, "launchkit-editor.html")
            if os.path.exists(ed_file):
                self.serve_file(ed_file, "text/html")
                return

        # Static files from BASE_DIR (index.html, standard.html, premium.html, templates/...)
        rel_path = path.lstrip("/")
        candidate = os.path.join(BASE_DIR, rel_path)
        if os.path.isfile(candidate):
            self.serve_file(candidate)
            return
        if os.path.isdir(candidate):
            idx = os.path.join(candidate, "index.html")
            if os.path.isfile(idx):
                self.serve_file(idx, "text/html")
                return

        self.send_error(404, f"Path not found: {path}")

    def do_POST(self):
        parsed = urllib.parse.urlparse(self.path)
        path = parsed.path

        content_length = int(self.headers.get('Content-Length', 0))
        post_data = self.rfile.read(content_length)

        try:
            body = json.loads(post_data.decode('utf-8'))
        except Exception:
            body = {}

        if path == "/api/visit":
            page = body.get("page", "index.html")
            is_new = body.get("isNewSession", False)
            a_path = os.path.join(BASE_DIR, "analytics.json")
            data = {
                "totalVisits": 0,
                "uniqueVisits": 0,
                "pages": {"index.html": 0, "standard.html": 0, "premium.html": 0},
                "lastVisit": None,
                "history": []
            }
            if os.path.isfile(a_path):
                try:
                    with open(a_path, "r", encoding="utf-8") as f:
                        data = json.load(f)
                except Exception:
                    pass

            data["totalVisits"] = data.get("totalVisits", 0) + 1
            if "pages" not in data:
                data["pages"] = {}
            data["pages"][page] = data["pages"].get(page, 0) + 1
            if is_new:
                data["uniqueVisits"] = data.get("uniqueVisits", 0) + 1
            now_iso = body.get("timestamp") or ""
            data["lastVisit"] = now_iso
            history = data.get("history", [])
            history.insert(0, {"page": page, "time": now_iso})
            data["history"] = history[:100]

            try:
                with open(a_path, "w", encoding="utf-8") as f:
                    json.dump(data, f, indent=2)
            except Exception:
                pass
            self.send_json({"success": True, "analytics": data})
            return

        if path == "/api/reset_visits":
            a_path = os.path.join(BASE_DIR, "analytics.json")
            data = {
                "totalVisits": 0,
                "uniqueVisits": 0,
                "pages": {"index.html": 0, "standard.html": 0, "premium.html": 0},
                "lastVisit": None,
                "history": []
            }
            try:
                with open(a_path, "w", encoding="utf-8") as f:
                    json.dump(data, f, indent=2)
            except Exception:
                pass
            self.send_json({"success": True, "analytics": data})
            return

        if path in ["/api/save", "/api/save_html"]:
            self.handle_api_save(body)
            return

        if path == "/api/save_templates":
            t_path = os.path.join(BASE_DIR, "templates.json")
            with open(t_path, "w", encoding="utf-8") as f:
                json.dump(body if isinstance(body, list) else body.get("templates", []), f, indent=2)
            self.send_json({"success": True, "file": "templates.json"})
            return

        if path == "/api/save_config":
            c_path = os.path.join(BASE_DIR, "site-config.json")
            with open(c_path, "w", encoding="utf-8") as f:
                json.dump(body, f, indent=2)
            self.send_json({"success": True, "file": "site-config.json"})
            return

        if path == "/api/upload-screenshot":
            self.handle_api_upload_screenshot(body)
            return

        self.send_error(404, "API endpoint not found")

    def handle_api_save(self, body):
        filename = body.get("filename", "index.html")
        html_content = body.get("html")
        templates_data = body.get("templates")
        config_data = body.get("config")
        features_data = body.get("features")

        updated_files = []

        if html_content:
            target_html = os.path.join(BASE_DIR, filename)
            os.makedirs(os.path.dirname(target_html), exist_ok=True)
            with open(target_html, "w", encoding="utf-8") as f:
                f.write(html_content)
            updated_files.append(filename)

        if templates_data is not None:
            t_path = os.path.join(BASE_DIR, "templates.json")
            with open(t_path, "w", encoding="utf-8") as f:
                json.dump(templates_data, f, indent=2)
            updated_files.append("templates.json")

        if config_data is not None:
            c_path = os.path.join(BASE_DIR, "site-config.json")
            with open(c_path, "w", encoding="utf-8") as f:
                json.dump(config_data, f, indent=2)
            updated_files.append("site-config.json")

        if features_data is not None:
            f_path = os.path.join(BASE_DIR, "features.json")
            with open(f_path, "w", encoding="utf-8") as f:
                json.dump(features_data, f, indent=2)
            updated_files.append("features.json")

        self.send_json({"success": True, "updated": updated_files})

    def handle_api_upload_screenshot(self, body):
        slug = body.get("slug")
        device_type = body.get("type", "desktop")
        image_data = body.get("data")

        if not slug or not image_data:
            self.send_json({"error": "Missing slug or data"}, 400)
            return

        if "," in image_data:
            image_data = image_data.split(",", 1)[1]

        try:
            binary = base64.b64decode(image_data)
        except Exception as e:
            self.send_json({"error": f"Invalid base64: {e}"}, 400)
            return

        target_dir = os.path.join(TEMPLATES_DIR, slug, "screenshots")
        os.makedirs(target_dir, exist_ok=True)
        target_file = os.path.join(target_dir, f"{device_type}.png")

        try:
            with open(target_file, "wb") as f:
                f.write(binary)
            self.send_json({
                "success": True,
                "path": f"templates/{slug}/screenshots/{device_type}.png",
                "bytes": len(binary)
            })
        except Exception as e:
            self.send_json({"error": f"Failed writing image: {e}"}, 500)

def run():
    server = http.server.HTTPServer(("", PORT), StudioHandler)
    print(f"LaunchKit Live Studio running at http://localhost:{PORT}")
    print(f"   Root directory: {BASE_DIR}")
    print(f"   Templates:      {TEMPLATES_DIR}")
    print("Press Ctrl+C to stop.")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nStopping Studio server...")
        server.server_close()

if __name__ == "__main__":
    run()
