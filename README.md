# ShortLink — Database-Free PHP URL Shortener

ShortLink creates random 5-character short URLs or custom aliases, redirects visitors, counts clicks, generates downloadable QR codes, and keeps a private recent-link list in each visitor's browser. It uses locked JSON files instead of a database.

## Author & Copyright

**Monir Hasan** — Sales Manager & Affiliate Specialist at **iMonetizeit**

Copyright © 2026 Monir Hasan. All rights reserved.

-[![Live Free URL Shortener](https://img.shields.io/badge/Live%20Tool-URL%20Shortener-00C853?style=for-the-badge)](https://rent-girls.online/)
-[![Portfolio](https://img.shields.io/badge/Portfolio-monirimonetizeit.com-0A66C2?style=for-the-badge)](https://monirimonetizeit.com/)
-[![GitHub](https://img.shields.io/badge/GitHub-imonetizeitbd-181717?style=for-the-badge&logo=github)](https://github.com/imonetizeitbd)
-[![Gravatar](https://img.shields.io/badge/Gravatar-Profile-1E8CBE?style=for-the-badge&logo=gravatar)](https://gravatar.com/imonetizeitbd)
-[![Crunchbase](https://img.shields.io/badge/Crunchbase-Profile-0288D1?style=for-the-badge&logo=crunchbase)](https://www.crunchbase.com/person/monir-hasan-d607)
-[![Google Knowledge Panel](https://img.shields.io/badge/Google-Knowledge%20Panel-4285F4?style=for-the-badge&logo=google)](https://www.google.com/search?kgmid=/g/11nr27v1wt)

## Requirements

- Apache or LiteSpeed with `.htaccess` and `mod_rewrite` enabled
- PHP 7.4 or newer; a currently supported PHP 8.x release is recommended
- Standard PHP JSON support (enabled by default)
- Write access for PHP to `urls.json` and `ratelimit.json`
- Internet access in the browser for the Tailwind CSS and QR-code CDNs

No Composer packages, PHP extensions outside a standard installation, MySQL, or command-line setup are required.

## Files

- `index.php` — responsive HTML5/Tailwind interface and all Vanilla JavaScript
- `api.php` — validation, rate limiting, JSON storage, statistics, and redirects
- `.htaccess` — clean URLs, static-file handling, JSON protection, and security headers
- `urls.json` — short-code mappings and click counts
- `ratelimit.json` — fixed-window request counters keyed by hashed IP addresses
- `README.md` — this guide

## cPanel / Shared Hosting Setup

1. **Choose the installation location.**
   - For links such as `https://example.com/abc12`, upload the files directly into `public_html`.
   - For links such as `https://example.com/short/abc12`, create `public_html/short` and upload the files there. The included relative rewrite rules support subdirectories without editing `RewriteBase`.

2. **Upload all application files.** Enable “show hidden files” in cPanel File Manager so `.htaccess` is included. Do not rename `urls.json` or `ratelimit.json`.

3. **Select PHP 7.4 or newer** in cPanel's PHP version selector.

4. **Check ownership and permissions.** PHP must be able to read and write both JSON files. Typical cPanel permissions are:
   - Installation directory: `0755`
   - `index.php`, `api.php`, `.htaccess`: `0644`
   - JSON files: `0640` when PHP runs as the hosting-account user

   The application sets JSON files to `0640` after writing. If your host uses a different PHP worker user, ask the host to grant that user write access or adjust group ownership. Avoid making the files world-writable. If the JSON files are absent, PHP also needs write permission on the installation directory so it can create them.

5. **Visit the installation URL** and create a test link. Open the generated link in a new tab and confirm that its click count increases after refreshing counts.

6. **Enable SSL** with cPanel's AutoSSL/Let's Encrypt tools. Once HTTPS works, you can uncomment the three optional HTTPS redirect lines in `.htaccess`.

## Configuration

The default settings work without changes. At the top of `api.php`:

- `APP_BASE_URL` — leave as an empty string for automatic detection. If a reverse proxy causes API-generated URLs to use the wrong scheme or path, set the full public installation URL, for example `https://example.com/short`, without a trailing slash.
- `RATE_LIMIT_MAX` — valid shortening attempts allowed per IP in each window; default `10`.
- `RATE_LIMIT_WINDOW` — window length in seconds; default `600` (10 minutes).
- `MAX_RECENT_CODES` — maximum codes accepted by one statistics request; default `50`.

Rate limiting applies to link creation, not redirects or click-count reads. Forwarding headers are deliberately not trusted for client IP detection. If your host puts PHP behind a trusted reverse proxy, configure that proxy to provide the real client address as `REMOTE_ADDR`.

## JSON Storage

Each entry in `urls.json` uses its short code or custom alias as the object key:

```json
{
    "urls": {
        "my-offer": {
            "url": "[https://example.com/products/summer-offer](https://example.com/products/summer-offer)",
            "created_at": "2026-12-16T12:00:00+00:00",
            "clicks": 0
        }
    },
    "created_at": "2026-12-16T12:00:00+00:00"
}
```

Both files are opened in `c+` mode and protected with `flock(LOCK_EX)`. Decoding, duplicate checks, click increments, and writes happen while holding the lock. This prevents simultaneous requests from overwriting one another. Missing or empty files are initialized automatically.

The application refuses to overwrite malformed JSON. If storage becomes invalid, restore the affected file from a backup instead of deleting link data. Back up `urls.json` regularly through cPanel; the rate-limit file does not need a long-term backup.

`.htaccess` denies direct HTTP access to both JSON files. Test this by visiting `https://your-domain.example/urls.json`; Apache/LiteSpeed should return `403`, while PHP can still read and write the file locally.

## API

Both clean endpoints and direct `api.php?action=...` requests use the same backend. The frontend uses the clean endpoints.

### Create a short link

`POST /api/shorten`

Send an `application/json` body. The `alias` property is optional; omit it or send an empty string for a random code.

```json
{
    "url": "[https://example.com/a/long/page?utm_source=newsletter](https://example.com/a/long/page?utm_source=newsletter)",
    "alias": "my-offer"
}
```

Example request when installed at the domain root:

```bash
curl -X POST '[https://example.com/api/shorten](https://example.com/api/shorten)' \
  -H 'Content-Type: application/json' \
  -d '{"url":"[https://example.com/a/long/page](https://example.com/a/long/page)","alias":"my-offer"}'
```

A successful request returns HTTP `201`:

```json
{
    "success": true,
    "data": {
        "code": "my-offer",
        "short_url": "[https://example.com/my-offer](https://example.com/my-offer)",
        "original_url": "[https://example.com/a/long/page](https://example.com/a/long/page)",
        "created_at": "2026-12-16T12:00:00+00:00",
        "clicks": 0
    }
}
```

Custom aliases must contain 3–32 characters using only lowercase `a–z`, numbers, `-`, and `_`. Duplicate aliases return HTTP `409`; invalid input returns `422`; rate limiting returns `429` with a `Retry-After` header.

### Retrieve click counts

`GET /api/stats?codes=abc12,my-offer`

```json
{
    "success": true,
    "data": {
        "links": {
            "abc12": {
                "original_url": "[https://example.com/a/long/page](https://example.com/a/long/page)",
                "created_at": "2026-12-16T12:00:00+00:00",
                "clicks": 4
            }
        }
    }
}
```

Unknown codes are omitted. Up to 50 codes can be requested at once. Statistics responses use `Cache-Control: no-store`.

### Visit a short link

`GET /abc12` returns a `302` redirect and increments its click count atomically. `HEAD` resolves the link without incrementing the count. Unknown codes return a styled `404` page.

## Browser Features

- Recent links are stored under `shortlink.recent.v1` in that browser's `localStorage`; they are not a server-wide public feed.
- Counts refresh on page load, on demand, and every 30 seconds while the page is visible.
- Removing a recent-link entry only deletes that browser history entry. The short URL remains active. To disable a link completely, remove its mapping from `urls.json` while preserving valid JSON.
- Dark/light preference is stored separately under `shortlink.theme` and follows the operating-system preference until explicitly set.
- Clipboard copying uses the modern Clipboard API on secure origins and a browser-compatible fallback on HTTP.
- QR codes are generated locally in the browser by the QRCode library; the destination URL is not sent to a third-party QR image API. The downloaded PNG is rendered at 512 × 512 pixels.

## Troubleshooting

**The homepage works but clean short links return 404**

Confirm that `.htaccess` was uploaded, `mod_rewrite` is enabled, and the virtual host allows overrides (`AllowOverride All` or the equivalent FileInfo permission). Nginx does not read `.htaccess`; use Apache/LiteSpeed or translate the rewrite rules for Nginx.

**Every page returns HTTP 500**

Check the cPanel Apache/PHP error log first. Confirm the PHP version and file syntax. Some highly restricted hosts disallow `Options` or specific `.htaccess` directives; ask the host which overrides are permitted rather than disabling storage protection.

**The API reports a storage or permissions error**

Confirm that both JSON files exist, are owned by the hosting account, and are writable by PHP. Also check available disk space and whether the hosting account has reached its file or disk quota. The server response is intentionally generic; the detailed storage error is written to the PHP error log.

**QR codes do not appear**

Check the browser console and network access to `cdn.jsdelivr.net`. Content blockers or a restrictive Content Security Policy added by the host can block the library. Link creation and copying continue to work without it. Tailwind styles similarly require access to `cdn.tailwindcss.com`.

**Recent links disappeared**

Browser history is specific to the browser, device, and origin. Private browsing, cleared site data, a different domain, or switching between `www` and the bare domain creates a separate local history. The short links themselves remain in `urls.json`.

**A custom alias cannot be opened**

Use only the documented lowercase characters. Aliases `api` and `index`, and names that collide with files or directories in the installation folder, are reserved automatically.

## Security Notes

- Destinations are checked with `filter_var(..., FILTER_VALIDATE_URL)`, restricted to HTTP/HTTPS, limited to 2,048 characters, and revalidated before every redirect.
- Dynamic HTML in the PHP error page is escaped with `htmlspecialchars`. Frontend URL values are assigned with `textContent` and validated before becoming link destinations; API JSON is encoded with safe hexadecimal escaping flags.
- Link creation accepts JSON only and uses same-origin browser requests. No permissive CORS headers are enabled.
- Security headers are sent by PHP and reinforced by `.htaccess` when `mod_headers` is available.
- For public production use, HTTPS is strongly recommended so clipboard access and transport security work consistently.
