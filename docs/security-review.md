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
