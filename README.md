# Advanced Coming Soon Mode

A flexible, client-friendly WordPress plugin that displays a customizable **Coming Soon / Maintenance** page to visitors while allowing admins, approved IP addresses, or anyone with a secret preview link to bypass it.

This plugin is ideal for agencies and developers who want a branded, editable Coming Soon mode without relying on third-party SaaS platforms — everything stays native to WordPress.

---

## Features

### 🔒 Access Control
- Enable/disable Coming Soon mode at any time.
- Secret preview key (query param):  
  `https://example.com/?preview_key=your-secret-key`
- Automatic cookie for preview access.
- IP allowlist — bypass the Coming Soon page based on visitor IP.
- Admins, logged-in users, wp-login, REST API, cron, and feeds are never blocked.

### 🎨 Fully Customizable Frontend
- Background color picker  
- Text color picker  
- Accent (title) color picker  
- Custom font-family (full CSS string)
- Optional Google Fonts URL (auto-injected `<link>`)

### 🖼 Logo Management
- Upload/select a logo from the WordPress Media Library.
- Live preview in the admin UI.
- Remove/reset logo with one click.

### 📝 Custom Message (TinyMCE)
- Rich-text editor (TinyMCE) for the Coming Soon message.
- Supports HTML, formatting, links, and basic media.

### 📱 Preview QR Code
- Automatically generated QR code of the secret preview link.
- Handy for client device testing (phone/tablet).

---

## Installation

1. Upload the plugin directory to:
   ```
   wp-content/plugins/advanced-coming-soon-mode/
   ```

2. Activate the plugin through:
   **WP Admin → Plugins → Advanced Coming Soon Mode**

3. Configure settings under:
   **WP Admin → Settings → Coming Soon Mode**

---

## Usage

### Enable Coming Soon Mode
Turn on the “Enable Coming Soon Mode” checkbox.  
Once enabled, all visitors **except** approved users will see the Coming Soon page.

### Preview the Site While It's Hidden
Use the secret key shown in the admin screen:

```
https://example.com/?preview_key=your-secret-key
```

Opening this sets a secure cookie and allows the visitor to browse normally.

### Allow IP Addresses
Add one IP per line to the allowlist:

```
123.45.67.89
98.76.54.32
```

These visitors bypass the Coming Soon screen automatically.

---

## Customizing the Coming Soon Page

### Logo
You can select a logo using the **Media Library picker**.  
It will appear above the heading.

### Custom Message
Uses TinyMCE so you can add:
- paragraphs
- bold/italic text
- links
- HTML fragments
- inline styles

### Colors
Set custom:
- background color
- text color
- accent color

### Fonts
Add a Google Fonts CSS URL if you want branding consistency:

Example:

```
https://fonts.googleapis.com/css2?family=Montserrat:wght@300;600&display=swap
```

Then set a matching **font-family**:

```
"Montserrat", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif
```

---

## How It Works (Technical Overview)

- Hooks into `template_redirect` at priority `0`.
- Immediately checks:
  - logged-in user
  - admin/login pages
  - REST requests
  - wp-cron
  - feeds
  - IP allowlist
  - preview cookie
  - preview key in URL
- If blocked, outputs a **full HTML document** and halts normal rendering using `exit`.

The Coming Soon page is intentionally simple, performant, and dependency-free.

---

## Security Notes

- Secret preview keys should be unique per site.
- Logo URLs and message content are sanitized.
- Colors use `sanitize_hex_color`.
- Font-family strings are sanitized safely.
- Direct access to wp-admin is always allowed for logged-in users.

---

## Uninstalling

Simply deactivate the plugin.  
Settings are stored in a single option:

```
acsm_settings
```

You can delete it manually from `wp_options` if you want a full cleanup.
