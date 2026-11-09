# QA Baseline & Checklist — Gentelella Admin Rewrite

## Baseline Performance (Current Admin Panel)
| Metric | Value |
|--------|-------|
| Page load time (admin login) | ~200ms |
| Total page size | ~50KB |
| HTTP requests | ~5 (CSS, JS, fonts) |
| Lighthouse score | N/A (no audit yet) |

## Target Performance (Post-Rewrite)
| Metric | Target |
|--------|--------|
| Page load time | < 1s |
| Total page size | < 500KB (with CDN) |
| HTTP requests | < 15 |
| Lighthouse score | > 80 |

## Browser Compatibility Matrix
| Browser | Version | Status | Notes |
|---------|---------|--------|-------|
| Chrome | 90+ | ✅ Primary | Full support |
| Firefox | 88+ | ✅ Primary | Full support |
| Safari | 14+ | ✅ Primary | Full support |
| Edge | 90+ | ✅ Primary | Chromium-based |
| Opera | 76+ | ⚠️ Secondary | Should work |
| IE 11 | — | ❌ Not supported | Bootstrap 4 drops IE |

## QA Checklist

### Layout & Navigation
- [ ] Sidebar renders correctly on desktop
- [ ] Sidebar collapses on mobile (< 768px)
- [ ] Sidebar toggle button works
- [ ] All menu items link correctly
- [ ] Active menu item highlighted
- [ ] Top navbar renders with search + user dropdown
- [ ] Breadcrumbs show correct path
- [ ] Footer displays correctly

### Dashboard
- [ ] KPI cards display correct counts
- [ ] Charts render (line, bar, doughnut)
- [ ] Recent activity feed shows latest items
- [ ] DataTables sortable/searchable/paginated
- [ ] Empty states display correctly

### Content Management
- [ ] Content list displays with DataTables
- [ ] Create form submits successfully
- [ ] Edit form pre-fills correctly
- [ ] Delete confirmation dialog works
- [ ] Success/error alerts display

### Forms
- [ ] All inputs styled with Bootstrap 4
- [ ] Validation messages display
- [ ] Required field indicators show
- [ ] Form submission works

### Responsive
- [ ] Mobile sidebar collapses
- [ ] Cards stack on mobile
- [ ] Tables scroll horizontally
- [ ] Touch targets ≥ 44px

### Security
- [ ] CSP headers updated
- [ ] CSRF tokens present in forms
- [ ] Auth middleware on all routes
- [ ] No XSS in dynamic content

### Performance
- [ ] Page load < 1s
- [ ] Images optimized
- [ ] CSS/JS minified
- [ ] CDN assets cached

### Accessibility
- [ ] Keyboard navigation works
- [ ] Focus indicators visible
- [ ] ARIA labels on interactive elements
- [ ] Color contrast ≥ 4.5:1
