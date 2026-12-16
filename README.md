# 📱 Chudhary Mobile Store

A fast, lightweight **PHP + SQLite** shop website for a mobile phone store — live at **[chudharymobile.com](https://chudharymobile.com)**.

Customers browse phones & accessories and order in one tap on **WhatsApp** — no cart, no checkout, no database server needed.

## ✨ Features
- 🛍️ Product catalogue for phones and accessories (brand, grade, PTA status, price / old price, sold-out toggle)
- 💬 "Order on WhatsApp" button with the product name and price pre-filled
- 🔐 Simple admin panel (`admin.php`) — first-visit password setup, CSRF protection, add / edit / delete products with photos
- 📦 Bulk product import from `import/import.json`
- 📍 Google Maps pin, reviews link and opening hours
- 🔎 SEO ready: per-product pages, `sitemap.php`, `robots.txt`, Open Graph image
- 📱 Mobile-first responsive design

## 🛠️ Tech
PHP 8 · SQLite (PDO) · Vanilla JS · CSS

## 🚀 Install
1. Upload all files to `public_html` (keep the hidden `.htaccess` files).
2. Make `data/` and `uploads/` writable (755 / 775).
3. Edit `config.php` with your shop name, WhatsApp number, address and map pin.
4. Open `/admin.php`, set the admin password and add products.

> On Nginx hosting, block web access to the `data/` folder.

---
Developed by **[Shahrukh Chudhary](https://shahrukhdev.com)** — WordPress & Custom Web Developer
