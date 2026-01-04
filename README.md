# WooCommerce Secure Custom Upload Field

A custom WordPress solution enabling users to upload multiple files (including HEIC/iPhone formats) directly from a specific product page, with security validations and Google reCAPTCHA integration.

## 🚀 Features
* **Multi-File Upload:** Supports up to 10 files per submission.
* **Format Support:** Explicit support for `.heic` & `.heif` (iPhone images).
* **Security & Validation:**
    * Server-side validation for file type and size.
    * **Rate Limiting:** IP-based restriction (max 3 uploads per day) to prevent spam.
    * Google reCAPTCHA v2 integration.
* **UX Enhancements:** Custom responsive CSS for reCAPTCHA bubbles on mobile.
* **Notifications:** Sends a consolidated email with attachments to the admin upon order.

## ⚙️ Configuration
Replace the following placeholders in the code before using:
* `YOUR_RECAPTCHA_SITE_KEY`
* `YOUR_RECAPTCHA_SECRET_KEY`
* Product ID: Currently set to `20690` (Change hook conditions as needed).

## 🛠️ Tech Stack
* PHP (WordPress/WooCommerce Hooks)
* jQuery (Frontend validation & UI)
* WordPress Transients API (For Rate Limiting)
