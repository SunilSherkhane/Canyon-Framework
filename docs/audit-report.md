# Architecture Audit Report — Canyon Admin Panel

## Current State
- **Framework:** Canyon PHP (custom), CoreUI CSS
- **Layout:** `resources/views/layouts/admin.php` — minimal, no sidebar/navbar, no responsive design
- **AdminController:** `app/Controllers/Admin/AdminController.php` — handles content, fields, taxonomy, blocks, search
- **Views:** 7 admin views (content list/create/edit, fields, taxonomy, blocks, search/rebuild)
- **Routes:** `routes/admin.php` — 13 routes under `/admin` prefix with auth middleware
- **Assets:** `/assets/css/admin.css` (CoreUI-based)

## Legacy Patterns Identified
1. **No sidebar navigation** — flat top nav with 5 links, no icons, no grouping
2. **No dashboard/home** — admin lands on content list, no KPI overview
3. **No responsive design** — fixed layout, no mobile breakpoints
4. **No dark mode** — single light theme
5. **No chart widgets** — no data visualization
6. **Minimal CSS** — CoreUI only, no custom design tokens
7. **No breadcrumbs** — no navigation hierarchy
8. **No user profile dropdown** — no top-right user menu
9. **No search** — no global admin search
10. **No notifications** — no alert bell or activity feed

## Gaps vs Gentelella Template
| Feature | Current | Gentelella | Gap |
|---------|---------|------------|-----|
| Sidebar | Flat top nav | Collapsible dark sidebar with icons & submenus | Major |
| Top navbar | None | White bar with search, notifications, user dropdown | Major |
| Dashboard | None | KPI cards + Chart.js charts + activity feed | Major |
| Cards/Panels | Basic | White cards with colored headers & shadows | Moderate |
| Tables | Basic HTML | DataTables with sort/search/pagination | Moderate |
| Forms | Basic | Bootstrap 4 styled with validation | Moderate |
| Progress bar | None | NProgress loading bar | Minor |
| Responsive | None | Full mobile breakpoints | Major |
| Dark mode | None | Dark sidebar + light content | Moderate |
| Breadcrumbs | None | Breadcrumb navigation | Minor |

## View Migration Plan

### Phase 1: Layout Shell
- Create new `layouts/admin.php` with sidebar + navbar + footer
- Add Gentelella CSS/JS dependencies
- Implement sidebar collapse toggle

### Phase 2: Dashboard
- Create `admin/dashboard.php` view
- Add KPI cards, Chart.js charts, activity feed

### Phase 3: Content Views
- Restyle content list/create/edit views
- Add DataTables to content list
- Style forms with Bootstrap 4

### Phase 4: Remaining Views
- Restyle fields, taxonomy, blocks, search views
- Add breadcrumbs to all views

## File Impact
- `resources/views/layouts/admin.php` — full rewrite
- `resources/views/admin/*` — all 7 views restyled
- `public/assets/css/` — new Gentelella theme CSS
- `public/assets/js/` — new Gentelella JS dependencies
- `app/Controllers/Admin/AdminController.php` — add dashboard action
- `routes/admin.php` — add dashboard route
