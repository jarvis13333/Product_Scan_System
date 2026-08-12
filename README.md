# 📦 PRODUCT SCAN SYSTEM

A college assignment **barcode product lookup** system built with **PHP 8**, **MySQL**, **Bootstrap 5**, and a retro **pixel-art** web UI — live webcam scanning via **Quagga2**, optional USB barcode gun, product CRUD, scan history, and 1D barcode preview.

---

## ✨ Features

- 🏠 **Home Dashboard**: Hero CTA, manual barcode search, sample barcodes, and recent scans.
- 📷 **Live Scanner**: Webcam 1D barcode capture with Quagga2 (`@ericblade/quagga2`).
- ⌨️ **Manual Lookup**: Type a barcode on Home or Scan; empty / not-found validation.
- 🔫 **USB Barcode Gun**: HID wedge input — focus the field and scan.
- 🖼️ **Image Upload**: Decode a barcode from a photo when the camera is unavailable.
- 💡 **Scan Aids**: Brightness slider, auto-dim for bright phone screens, camera switch, beep on read.
- 📋 **Product Card**: Image, barcode, name, category, brand, price, stock, description.
- 📦 **Products CRUD**: Add products, list catalog, delete, and view a printable **CODE128** barcode (JsBarcode).
- 📜 **History**: MySQL scan log with delete-one and clear-all.
- 🎮 **Pixel UI**: 8-bit palette, hard-edge shadows, no rounded corners — Press Start 2P + VT323.
- 🔐 **Security**: Prepared statements, `htmlspecialchars()` output, no login/admin/cart (assignment scope).
- 📱 **Responsive**: Works on desktop, tablet, and phone (camera needs localhost or HTTPS).

---

## 🏗️ Tech Stack

| Category | Technology |
| --- | --- |
| 🖥️ Frontend | HTML5 / CSS3 / JavaScript (`assets/`) — pixel-art UI |
| 🔙 Backend | PHP 8+ · Apache (XAMPP) |
| 🗄️ Database | MySQL (`product_scan_system`) — tables `products`, `scan_history` |
| 📷 Scan Engine | Quagga2 — EAN-13 / EAN-8 / Code 128 / Code 39 / UPC-A / UPC-E / Codabar |
| 🏷️ Barcode Draw | JsBarcode (CODE128 preview on Products) |
| 🎨 UI | Bootstrap 5 · Bootstrap Icons · Press Start 2P · VT323 |
| 🔗 Architecture | Server-rendered PHP pages + client scanner module (`ProductScan`) |
| 🛠️ Local Dev | XAMPP (Apache + MySQL) |

---

## 🚀 Quick Start

### 1. Requirements

- **XAMPP** (Apache + MySQL) on Windows 10/11 (also works with PHP + MySQL on macOS / Linux)
- PHP **8+**
- A webcam (optional — manual entry and image upload still work)
- Browser with camera permission (Chrome / Edge recommended)

### 2. Install

1. Place the project, e.g. `C:\xampp\htdocs\Product_Scan_System`

2. Start **Apache** and **MySQL** in the XAMPP Control Panel.

3. Create the database:

   Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin) → **Import** → choose `database.sql` → **Go**.

   Or via command line:

   ```powershell
   cd C:\xampp\htdocs\Product_Scan_System
   mysql -u root < database.sql
   ```

4. Credentials (XAMPP defaults — edit `config/database.php` if yours differ):

   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'product_scan_system');
   ```

5. Open **http://localhost/Product_Scan_System/** in your browser.

---

## 🎬 Project Walkthrough

Click the preview image below to watch the full system walkthrough on Google Drive:

<a href="https://drive.google.com/file/d/YOUR_VIDEO_FILE_ID/view?usp=drive_link" target="_blank">
  <img src="https://github.com/user-attachments/assets/YOUR_THUMBNAIL_ID" alt="Watch Video Walkthrough" width="100%" style="border-radius: 8px; border: 1px solid #e1e4e8;" />
</a>

> Replace `YOUR_VIDEO_FILE_ID` with your Drive video ID, and `YOUR_THUMBNAIL_ID` with the cover image URL (GitHub attachment or any public image link).

---

## 🖼️ Project Screenshots

<table border="0">
  <tr>
    <td width="50%">
      <img src="https://github.com/user-attachments/assets/YOUR_SCREENSHOT_1" alt="Home / Dashboard" width="100%" style="border-radius: 8px; border: 1px solid #e1e4e8;" />
    </td>
    <td width="50%">
      <img src="https://github.com/user-attachments/assets/YOUR_SCREENSHOT_2" alt="Barcode Scanner" width="100%" style="border-radius: 8px; border: 1px solid #e1e4e8;" />
    </td>
  </tr>
  <tr>
    <td width="50%">
      <img src="https://github.com/user-attachments/assets/YOUR_SCREENSHOT_3" alt="Products / History" width="100%" style="border-radius: 8px; border: 1px solid #e1e4e8;" />
    </td>
    <td width="50%">
      <img src="https://github.com/user-attachments/assets/YOUR_SCREENSHOT_4" alt="Product Card / View" width="100%" style="border-radius: 8px; border: 1px solid #e1e4e8;" />
    </td>
  </tr>
</table>

> Replace each `YOUR_SCREENSHOT_n` with your uploaded image asset IDs (or local paths like `docs/screenshots/home.png` if you keep files in the repo).

---

## 🎬 How It Works

1. **Search** — enter a barcode on Home, or open **Scan**.
2. **Capture** — Start camera, upload an image, use a USB gun, or type the number.
3. **Lookup** — PHP queries `products` by barcode (prepared statement).
4. **Save** — every successful hit inserts a row into `scan_history`.
5. **Review** — see the product card, recent scans, full history, or the Products catalog.

The browser talks to local PHP pages only. Decoding runs in the browser (Quagga2); product data lives in MySQL.

---

## 🔌 Pages

Base: `http://localhost/Product_Scan_System`

| Method | Page | Description |
| --- | --- | --- |
| `GET` | `/index.php` | Dashboard — search + recent scans |
| `POST` | `/index.php` | Manual barcode lookup (`barcode`) |
| `GET` | `/scanner/scan.php` | Live camera scanner |
| `POST` | `/scanner/scan.php` | Lookup after scan / manual entry (`barcode`) |
| `GET` | `/products.php` | Catalog + add form |
| `GET` | `/products.php?view={id}` | Open barcode view modal |
| `POST` | `/products.php` | Add product (`add_product`) or delete (`delete_id`) |
| `GET` | `/history.php` | Scan history list |
| `POST` | `/history.php` | Delete one (`delete_id`) or clear all (`clear_all`) |
| `GET` | `/about.php` | Project info + sample barcodes |

### Lookup flow (shape)

```
POST barcode=8901030865482
  → found  → save scan_history → show product card
  → miss   → friendly "Product not found" alert
  → empty  → "Please enter a barcode number."
```

### Add product (fields)

| Field | Required | Notes |
| --- | --- | --- |
| `barcode` | yes | Unique |
| `product_name` | yes | Display name |
| `category` | no | Defaults to `General` |
| `brand` | no | Defaults to `N/A` |
| `price` | no | `DECIMAL(10,2)` |
| `stock` | no | Integer |
| `description` | no | Text |
| `image` | auto | `placeholder.png` on add |

---

## 📐 Domain Rules

- Barcodes are **1D only** (no QR). Supported: EAN-13, EAN-8, Code 128, Code 39, UPC-A, UPC-E, Codabar.
- Camera access requires **localhost** or **HTTPS**.
- Auto-start camera is **off** on page load (avoids Quagga race on init). Click **Start**.
- Successful lookups always write `scan_history`; failed lookups do not.
- Duplicate barcodes cannot be added (`barcode` is `UNIQUE`).
- Product View draws a **CODE128** SVG for scanning / print — not a QR code.
- No login, admin roles, cart, or payment (kept out of assignment scope).
- UI language is English; visual theme is pixel-art (sharp corners, hard shadows, 8-bit colors).

---

## 📁 Project Structure

```text
Product_Scan_System/
├── index.php                 # Home dashboard
├── products.php              # Catalog CRUD + barcode view
├── history.php               # Scan history
├── about.php                 # About + sample barcodes
├── database.sql              # Schema + seed products
├── README.md
├── config/
│   └── database.php          # MySQLi connection + helpers
├── scanner/
│   └── scan.php              # Webcam / gun / upload scanner
├── includes/
│   ├── header.php            # Nav shell
│   ├── footer.php            # Footer + Bootstrap JS
│   └── product_card.php      # Reusable product display
└── assets/
    ├── css/
    │   └── style.css         # Pixel-art theme
    ├── js/
    │   └── script.js         # ProductScan module (Quagga2)
    └── images/               # Product images (optional)
```

---

## 🧩 Frontend Behaviour

```js
// Home — fill sample barcode then submit
document.querySelector('.sample-barcode').click();
// POST index.php  { barcode: "8901030865482" }

// Scan page — start Quagga2 live stream
ProductScan.initScanner({
  readerId: 'qrReader',
  btnStart: 'startCamBtn',
  btnStop: 'stopCamBtn',
  btnSwitch: 'switchCamBtn',
  fileInputId: 'scanImageInput',
  hidInputId: 'hidInput',
  brightnessId: 'brightnessSlider',
  autoStart: false
});

// On confirmed read → hidden POST to scan.php
document.getElementById('autoBarcode').value = code;
document.getElementById('autoSubmitForm').submit();
```

Open the app after Apache + MySQL are running. Conversion of pixels → barcode digits happens in the browser; PHP only looks up and stores results.

---

## 🗄️ Database

MySQL database: `product_scan_system`  
Charset: `utf8mb4` / `utf8mb4_unicode_ci`

### Table `products`

| Field | Description |
| --- | --- |
| `id` | Primary key |
| `barcode` | Unique product barcode |
| `product_name` | Display name |
| `category` | Category label |
| `brand` | Brand name |
| `price` | Unit price |
| `stock` | On-hand quantity |
| `description` | Short text |
| `image` | Filename under `assets/images/` |
| `created_at` | Timestamp |

### Table `scan_history`

| Field | Description |
| --- | --- |
| `id` | Primary key |
| `barcode` | Scanned code (indexed) |
| `scanned_at` | Timestamp (indexed) |

History listing **LEFT JOIN**s `products` so deleted catalog rows still show the barcode.

---

## 📷 Camera / Scanner Notes

- Allow camera permission when the browser prompts you.
- Phone **screen** barcodes: drag the brightness slider down, tilt to cut glare, or prefer printed labels.
- Use **Switch Cam** if the wrong webcam opens.
- If the camera is blocked, use **Upload**, **USB gun**, or **manual entry**.
- Keep the tab in the foreground while scanning.

---

## ⚠️ Error Handling

Friendly messages for:

- Empty barcode input  
- Product not found  
- Duplicate barcode on add  
- Camera permission denied / no camera  
- Quagga2 failed to load  
- Database connection failure (dedicated error page)

| HTTP | When |
| --- | --- |
| `200` | Normal page responses (business errors shown as Bootstrap alerts) |
| `500` | MySQL connection failed (`config/database.php`) |

---

## 🔐 Security Notes

- All SQL uses **prepared statements** (`mysqli`).
- User-facing strings are escaped with `htmlspecialchars()`.
- History / product deletes require POST + numeric IDs.
- No file-upload pipeline on Products (image defaults to `placeholder.png`).
- Intentionally **no** auth, sessions, or payment.

---

## 📄 License

Created for educational / college assignment purposes.
