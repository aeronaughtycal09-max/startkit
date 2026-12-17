# LaunchKit Showcase Website & Studio Editor

Complete, production-ready showcase portfolio and visual editor for coming-soon landing page templates.

---

## 📁 Package Contents

- **`launchkit-editor.html`**: Visual studio editor, theme customizer, template manager, and page generator.
- **`index.html`**: Basic Tier Showcase Page (features grand studio hero, dynamic offerings grid with 62 vector icons, category features box, directory table with smooth anchor scrolling, and private visitor analytics).
- **`standard.html`**: Standard Tier Showcase Page.
- **`premium.html`**: Premium Flagship Showcase Page.
- **`site-config.json`**: Studio branding, color theme, category pricing, and hero offerings configuration.
- **`templates.json`**: 30 template definitions, tier assignments, and metadata.
- **`features.json`**: Master features and capabilities database.
- **`analytics.json`**: Private visitor analytics and telemetry data.
- **`studio.py` / `studio.js`**: Zero-dependency local live studio development servers with direct disk-save and analytics APIs.
- **`start-studio.sh` / `start-studio.bat`**: One-click startup scripts for Mac/Linux and Windows.
- **`templates/`**: All 30 standalone coming-soon landing page templates with live demos and desktop, tablet, and mobile device screenshots.

---

## 🚀 Quick Start

### 1. Opening Directly in Browser (No Server Needed)
- Double-click **`launchkit-editor.html`** to open the studio editor.
- Double-click **`index.html`** to view the Basic tier showcase page.
- Double-click **`standard.html`** or **`premium.html`** to view the other category pages.

### 2. Running with Local Studio Server (Recommended for Direct Disk Saves)
- **Mac / Linux**: Run `./start-studio.sh` or `python3 studio.py`
- **Windows**: Double-click `start-studio.bat` or run `python studio.py`
- Open your browser to `http://localhost:3000/launchkit-editor.html`
- Changes in the editor automatically auto-sync directly to `index.html`, `standard.html`, `premium.html`, `site-config.json`, and `templates.json`.

---

## 🔒 Private Visitor Analytics (Owner Only)

Visits are tracked silently in the background and are **completely invisible to regular public visitors**.

To view your analytics as the owner:
1. **In the Editor**: View the **`👁️ [X] Visits`** badge in the top header bar or visit **Section 7 in Tab 4 (Content & Settings)** for detailed breakdown per category page.
2. **On Live Pages**:
   - Press **`Ctrl + Shift + V`** (or **`Cmd + Shift + V`** on Mac) on any page to toggle the floating Owner Analytics HUD.
   - Or open any page with `?stats=1` (e.g. `index.html?stats=1`).
