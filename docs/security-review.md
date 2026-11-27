# Security Review — Gentelella Admin Rewrite

## Current CSP (public/index.php + bootstrap.php)
```
default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data:; font-src 'self' https://cdn.jsdelivr.net; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'
```

## Required CDN Assets for Gentelella
| Asset | CDN URL | CSP Directive |
|-------|---------|---------------|
| jQuery 3.x | https://code.jquery.com | script-src |
| Bootstrap 4 | https://stackpath.bootstrapcdn.com | script-src, style-src |
| Font Awesome 5 | https://use.fontawesome.com | script-src, style-src, font-src |
| Chart.js | https://cdn.jsdelivr.net | script-src |
| NProgress | https://unpkg.com | script-src, style-src |
| DataTables | https://cdn.datatables.net | script-src, style-src |

## Updated CSP Policy
```
default-src 'self';
script-src 'self' https://code.jquery.com https://stackpath.bootstrapcdn.com https://use.fontawesome.com https://cdn.jsdelivr.net https://unpkg.com https://cdn.datatables.net;
style-src 'self' 'unsafe-inline' https://stackpath.bootstrapcdn.com https://use.fontawesome.com https://cdn.jsdelivr.net https://unpkg.com https://cdn.datatables.net;
img-src 'self' data:;
font-src 'self' https://use.fontawesome.com https://cdn.jsdelivr.net;
connect-src 'self';
frame-ancestors 'none';
base-uri 'self';
form-action 'self'
```

## Security Checklist
- [ ] Update CSP headers in bootstrap.php and public/index.php
- [ ] Add SRI hashes to all CDN script/link tags
- [ ] Verify CSRF tokens still work with new forms
- [ ] Audit new JS dependencies for known CVEs
- [ ] Test XSS protection with new dynamic content
- [ ] Verify session security unchanged
- [ ] Confirm no inline scripts without nonce
- [ ] Test file upload restrictions still enforced
- [ ] Verify admin auth middleware on all routes
- [ ] Check for open redirect in new navigation

## Dependency Vulnerability Notes
- jQuery 3.5.1+: patch CVE-2020-11022, CVE-2020-11023
- Bootstrap 4.6.2+: patch XSS in tooltip/popover
- Font Awesome 5.15+: no known CVEs
- Chart.js 3.x: no known CVEs
- DataTables 1.13+: patch XSS in search

## Files to Modify
1. `bootstrap.php` — update CSP header block
2. `public/index.php` — update CSP header block
3. All view files — add SRI attributes to CDN tags

---

# PHP 8.4 CVE Hardening Pass — 2026-11-16

## Latest PHP CVE status (source: NVD + Debian security tracker, 2026-11-16)

Host runs **PHP 8.4.27** (Debian build, 21 Oct 2026) — this is the current
security release for the 8.4 branch (`8.4.27-1~deb13u1` in trixie-security,
`8.4.27-1` in forky/sid). No upgrade is required.

CVEs fixed by 8.4.27 (all resolved upstream, DSA-6574-1 is the latest advisory):

- CVE-2026-109619 — global state temporarily pointing into request memory
- CVE-2026-109618 — `longjmp()` used for OOM errors
- CVE-2026-93682 — HTTP stream wrapper redirect handling
- CVE-2026-92842 — `convert.base64-encode` / `convert.quoted-printable-encode`
- CVE-2026-91769 — OpenSSL stream peer verification (subject name)
- CVE-2026-91768 — FastCGI client access check (IPv6 branch)
- CVE-2026-91767 — `php_openssl_matches_wildcard_name()` underflow
- CVE-2026-91766 — `http://` stream wrapper forwarded credentials on redirect
- CVE-2026-91765 — `cleanup_xml_node()` recursion in the SOAP parser
- CVE-2026-17545 — Windows reserved device names in filesystem/stream APIs
- CVE-2026-17544 — out-of-bounds write in `bccomp()`
- CVE-2026-17543 — improper backslash escaping in attacker-supplied parameters
- CVE-2026-14355, CVE-2026-12184, CVE-2026-7568

PHP 8.4 active support ends 31 Dec 2026, security support 31 Dec 2028;
8.5 is the current feature branch.

## Fatal boot breaks fixed (the app returned 500 on every request)

- `config.php` called `env()` before any helper was loaded. It now reads
  `APP_ENV` directly, and `public/index.php` preloads `app/Helpers/env.php`
  before requiring `config.php`.
- `Canyon\Core\Controller` did not exist (only `Canyon\Controllers\Controller`),
  so `AuthController` / `AdminController` could not be loaded. Added the
  framework base controller.
- `Canyon\Core\AuthMiddleware` did not exist, so `['auth']` could not resolve.
- `Router::resolveMiddleware()` only consulted the alias map for
  `alias:config` specs; a bare `auth` resolved to `null`. Bare aliases now
  resolve to the mapped class.
- `public/index.php` loaded only `routes/web.php`, so every `/admin/*` route
  404'd. It now loads every `routes/*.php` (alphabetical; the 404 catch-all in
  `web.php` still loads last).
- The admin layout linked to `/admin`, which the route-group prefix never
  produces (`/admin/` only). Links now point at `/admin/dashboard`, and an
  explicit `/admin` alias route was registered.

## Access control

- `AdminController` gates every action in its constructor: guest → `/login`,
  authenticated non-admin → `/`. It no longer depends on the middleware
  pipeline being correct.
- Every state-changing admin request now requires a valid CSRF token. All
  admin forms already embed `Security::csrfField()`.
- `Security::verifyCsrfToken()` accepts `?string` and returns `false` for
  `null` instead of throwing a `TypeError` (500).

## Crypto / configuration

- `CANYON_APP_KEY` replaced the `CHANGE_ME_TO_A_RANDOM_STRING` placeholder with
  a generated 64-hex key; `Hmac` and CSRF now sign with a real secret.
- `public/install.php` refuses to run when `config.php` already carries a real
  `APP_KEY` — it previously overwrote `config.php` unconditionally.

## File upload

- `FileStorage::store()` validates the real MIME type (`mime_content_type`)
  against the claimed extension, and strips traversal-capable characters from
  the owner id / directory before they become path segments.

## Verified

- `php -l` clean on every modified file.
- `resolveMiddleware('auth')` → `Canyon\Core\AuthMiddleware`;
  `throttle:60,1` → `ThrottleMiddleware` with config `60,1`.
- Live (PHP built-in server): `/` 200, `/login` 200, `/admin` 302,
  `/admin/dashboard` 302, `/admin/content` 302, `POST /login` without CSRF 401.
- `APP_KEY` len 64, `APP_ENV=production`, `APP_DEBUG=false`, WAF enabled,
  CSRF token round-trip valid, `X-Powered-By` absent from responses.

## Not addressed here (deployment, not framework)

- Database credentials: `config.php` uses `root` with an empty password, which
  MariaDB rejects (`ERROR 1698`, `unix_socket` auth). Provision a dedicated
  DB user and set `CANYON_DB_USER` / `CANYON_DB_PASS`.
- No Apache vhost exists for this checkout yet; the app was verified on a
  temporary `php -S` server.

## Framework runtime bugs fixed (consolidated)

The following runtime bugs were confirmed by the admin-panel functional review
(`deleg_4c15279d` task-3) and the wider module audit, then resolved in the
fix waves. Each maps to the file where it lived.

1. **Duplicate key 500 on content slug** (`app/Controllers/Admin/AdminController.php`,
   `contentStore`) — slugify collision raising the UNIQUE-constraint PDOException.
   Now reuses the existing slug with a numeric suffix before insert.
2. **Duplicate field name 500** (`AdminController.php`, `fieldStore`).
   Now rejects the duplicate with a flash error instead of a UNIQUE-constraint 500.
3. **Duplicate taxonomy vid 500** (`AdminController.php`, `vocabularyStore`).
4. **Duplicate term slug / orphan-vid 500** (`AdminController.php`, `termStore`) —
   now redirects back to `/admin/taxonomy` with a flash error.
5. **Broken validation-failure UX** — validation failures redirected back to the
   correct per-action admin page (previously 422 JSON).
6. **Stored XSS in block rendering** (`components/block/src/BlockModule.php`) —
   custom/plugin block content now escaped on render.
7. **Attribute injection in field formatting** (`components/field/src/FieldModule.php`) —
   attribute values escaped (htmlspecialchars ENT_QUOTES) and
   `javascript:`/`vbscript:` href/url values blocked.
8. **Unsafe `{id}` route params** (`routes/admin.php`, `AdminController.php`) —
   `$id` cast to `(string)(int)` and `id === '0'` aborts 404, giving
   injection-safe numeric ids.

### Database static-call safety (the framework was fatally broken)

The framework's modules call `Database::insert(...)` / `Database::statement(...)` /
`Database::update(...)` / `Database::delete(...)` statically, while `Database` only
exposed instance methods. Wherever those code paths ran, every request fatalled with a
non-callable static method. Resolved by making the persistence methods
(`statement`, `select`, `insert`, `update`, `delete`, `query`, `begin/commit/rollback
Transaction`) static and operating a **shared connection**: instance callers
(`$this->db->select(...)`) continue to work unchanged, and static callers
(`Database::select(...)` / `Database::insert(...)` / `Database::update(...)` /
`Database::delete(...)` across BlockModule, ContentModule, ContentModerationModule,
TaxonomyModule, ContactModule, CommentModule, SearchModule, View and `User`) now resolve
correctly. Verified end-to-end with a sqlite in-memory connection:
static `select`/`update`/`delete`/`insert` all return correct counts, and instance
`$db->statement()`/`$db->update()` also work against the same connection.

### Security-wave fixes (Parth re-dispatch deleg_f4339394)

- `Waf::canonicalize()` applied before signature matching (double-encoding,
  SQL comments, control characters defeated signatures) — defense in depth.
- `Waf` now trusts the **right-most** `X-Forwarded-For` entry (immediate peer),
  not the left-most, so a client-controlled header can no longer hijack IP-based
  blocks/rate limits.
- `public/.htaccess` hardened: sensitive files (`.env`, logs, `config.php`,
  `storage/`, `app/`, `vendor/`) denied; `X-Frame-Options`/`X-Content-Type-Options`/
  `Referrer-Policy` set; CRLF-safe formatting.

## Deployment notes (not framework code)

- `config.php` still ships `root` + empty password, which MariaDB rejects
  (`ERROR 1698`, `unix_socket` auth). Provision a dedicated DB user and set
  `CANYON_DB_USER` / `CANYON_DB_PASS`.
- No Apache vhost exists for this checkout yet; verified on a temporary
  `php -S` server.

## Latest PHP CVE recheck (2026-11-27)

- **Date checked:** 2026-11-27.
- **Installed PHP:** `8.4.27` (Debian build, NTS, 21 Oct 2026) — `php:8.4.27`
  image; PDO/MySQL, OpenSSL, ctype, json, mbstring, curl loaded.
- **Sources consulted:** PHP release archive (`php.net/archive/2026.php`),
  PHP 8 changelog (`ChangeLog-8.php#8.4.28`), NVD, Debian security tracker
  (`php8.4`, DSA-6641-1).
- **New patched release:** PHP `8.4.28` (19 Nov 2026) fixes 17 CVEs
  (e.g. CVE-2026-129289 PHP-FPM request smuggling; CVE-2026-129496 timezone
  cache use-after-free; CVE-2026-126714 session-overwrite RCE; CVE-2026-48841
  uriparser). Fixed in `8.4.28`, still present in installed `8.4.27`.
- **Applicable CVE check:** none of the Nov-19 8.4 CVEs touch Canyon
  application-level code — they are PHP runtime / FPM SAQ / OpenSSL / SOAP /
  PHAR / URI-parse / http-stream-wrapper engine vulnerabilities. Canyon's
  prior fix wave already hardened app-layer issues (header injection,
  upload validation, path traversal, header output, CSRF, XSS).
- **Conclusion:** no Canyon source change is warranted. The 8.4.28 runtime
  CVEs are fixed by upgrading the PHP package to 8.4.28 (DSA-6641-1) plus a
  redeploy. This requires `root`/`sudo` and a server restart — not app code —
  and is outside this checkout's control.
- **Action taken:** documentation-only. No framework file modified.
