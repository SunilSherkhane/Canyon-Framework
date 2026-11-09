# Sprint Board — Gentelella Admin Rewrite

**Project:** Canyon Admin Panel → Gentelella Bootstrap Style
**Duration:** 4 weeks (Weeks 1–4)
**Team:** 9 bots
**Repo:** `/home/sunilsherkhane/htdocs/canyon`
**Owner:** Vance (VP Operations)

---

## Bot Roster

| Bot | Role | Primary Domain |
|-----|------|----------------|
| Astra | Architecture | Audit, migration plan, view structure |
| Vance | Operations | Sprint board, timeline, deployment runbook |
| Lyra | Design | Design system, CSS theme, responsive layout |
| Soren | Security | CSP, SRI, CVE audit, final sign-off |
| Rex | Product/Data | Dashboard widget specs, KPI/chart data |
| Maya | Content | Microcopy, labels, tooltips, empty states |
| Kael | Documentation | User guide, layout docs, final manual |
| Nico | Frontend Eng | Asset integration, JS, layout shell, DataTables |
| Orion | QA | Baseline, browser compat, regression, perf |

---

## Phase 1: Audit & Asset Setup (Week 1)

**Goal:** Establish design baseline, security baseline, asset plan, and QA baseline before any code changes.

| # | Task | Bot | Deliverable | Depends On | Status |
|---|------|-----|-------------|------------|--------|
| 1.1 | Architecture audit & view migration plan | Astra | `docs/audit-report.md` | — | ✅ Done |
| 1.2 | Sprint board & phase timeline | Vance | `docs/sprint-board.md` | 1.1 | ✅ Done |
| 1.3 | Design system & CSS theme tokens | Lyra | `docs/design-system.md` + `gentelella-theme.css` | 1.1 | ✅ Done |
| 1.4 | Security review & CSP update spec | Soren | `docs/security-review.md` | 1.1 | ✅ Done |
| 1.5 | Dashboard widget specs (KPIs/charts) | Rex | `docs/dashboard-widgets.md` | 1.1, 1.3 | ✅ Done |
| 1.6 | Microcopy guide | Maya | `docs/microcopy-guide.md` | 1.3 | ✅ Done |
| 1.7 | User guide outline | Kael | `docs/user-guide-outline.md` | 1.1 | ✅ Done |
| 1.8 | Asset integration plan (CDN + SRI) | Nico | `docs/asset-integration-plan.md` | 1.3, 1.4 | ✅ Done |
| 1.9 | QA baseline & browser compat matrix | Orion | `docs/qa-baseline.md` | 1.1 | ✅ Done |

**Milestone 1 — Audit & Assets Complete**
- Acceptance criteria:
  - All 9 Phase 1 deliverables committed under `docs/`
  - Design tokens approved by Lyra + Vance
  - CSP policy drafted by Soren, CDN list finalized by Nico
  - QA baseline browser matrix (Chrome/FF/Safari/Edge + mobile) defined
  - Git tag `pre-gentelella` cut on `master` (rollback anchor)
- Gate owner: Vance
- Exit: Proceed to Phase 2 only after tag pushed

---

## Phase 2: Layout Shell (Week 2)

**Goal:** Replace CoreUI layout with Gentelella sidebar + navbar + footer, responsive, CSP-compliant.

| # | Task | Bot | Deliverable | Depends On | Status |
|---|------|-----|-------------|------------|--------|
| 2.1 | New admin layout (sidebar + navbar + footer) | Lyra + Nico | `resources/views/layouts/admin.php` rewrite | 1.3, 1.8 | ⬜ Todo |
| 2.2 | Sidebar collapse toggle JS | Nico | `public/assets/js/sidebar.js` | 2.1 | ⬜ Todo |
| 2.3 | Responsive breakpoints & mobile drawer | Lyra | CSS media queries in theme | 2.1 | ⬜ Todo |
| 2.4 | Updated CSP headers | Soren | `bootstrap.php` + `public/index.php` | 1.4, 1.8 | ⬜ Todo |
| 2.5 | SRI hashes on CDN tags | Nico | Updated layout `<script>`/`<link>` tags | 2.4 | ⬜ Todo |
| 2.6 | Microcopy for new layout (labels/tooltips) | Maya | Updated view strings | 2.1 | ⬜ Todo |
| 2.7 | Layout section documentation | Kael | User guide §Layout | 2.1 | ⬜ Todo |
| 2.8 | Layout QA (browser compat + responsive) | Orion | QA report | 2.1, 2.3 | ⬜ Todo |
| 2.9 | Architecture sign-off on layout structure | Astra | Review note | 2.1 | ⬜ Todo |

**Milestone 2 — Layout Shell Functional**
- Acceptance criteria:
  - Layout renders on all breakpoints (≥320px)
  - Sidebar collapses/expands without layout shift
  - CSP headers pass with zero console violations
  - All 7 existing admin views still load (no 500s)
  - Orion sign-off on Chrome/FF/Safari/Edge
- Gate owner: Orion + Soren
- Exit: Phase 3 unblocked

---

## Phase 3: Dashboard & Widgets (Week 3)

**Goal:** Build dashboard with KPI cards, Chart.js charts, activity feed, DataTables.

| # | Task | Bot | Deliverable | Depends On | Status |
|---|------|-----|-------------|------------|--------|
| 3.1 | Dashboard view with KPI cards | Lyra + Rex | `resources/views/admin/dashboard.php` | 2.1, 1.5 | ⬜ Todo |
| 3.2 | KPI data queries (counts) | Rex | Controller methods in AdminController | 3.1 | ⬜ Todo |
| 3.3 | Chart.js integration (line/bar/doughnut) | Nico + Rex | Chart configs + canvas wiring | 3.1 | ⬜ Todo |
| 3.4 | Recent activity feed component | Nico | Activity component + data source | 3.1 | ⬜ Todo |
| 3.5 | DataTables for content list | Nico | `content/list.php` update | 2.1 | ⬜ Todo |
| 3.6 | Form styling (Bootstrap 4) | Lyra | `create.php`, `edit.php` updates | 2.1 | ⬜ Todo |
| 3.7 | Dashboard microcopy (KPI labels, empty states) | Maya | Copy strings | 3.1 | ⬜ Todo |
| 3.8 | Dashboard documentation | Kael | User guide §Dashboard | 3.1 | ⬜ Todo |
| 3.9 | Dashboard QA (functional + visual) | Orion | QA report | 3.1, 3.3, 3.4 | ⬜ Todo |
| 3.10 | Security check on new dynamic content | Soren | XSS/CSRF verification | 3.1, 3.6 | ⬜ Todo |

**Milestone 3 — Dashboard & Widgets Functional**
- Acceptance criteria:
  - All 4 KPI cards render with live counts
  - 3 charts render with real data
  - Activity feed shows last 10 changes
  - DataTables sort/search/paginate on content list
  - Forms submit + validate correctly
  - No XSS/CSRF regressions (Soren sign-off)
- Gate owner: Orion + Soren
- Exit: Phase 4 unblocked

---

## Phase 4: Polish & Deploy (Week 4)

**Goal:** Restyle remaining views, add breadcrumbs/NProgress, final audits, deploy.

| # | Task | Bot | Deliverable | Depends On | Status |
|---|------|-----|-------------|------------|--------|
| 4.1 | Restyle remaining views (fields, taxonomy, blocks, search) | Lyra + Nico | All admin views | 2.1 | ⬜ Todo |
| 4.2 | Breadcrumbs component on all pages | Nico | Breadcrumb partial + wiring | 4.1 | ⬜ Todo |
| 4.3 | NProgress loading bar | Nico | nprogress integration | 2.1 | ⬜ Todo |
| 4.4 | Final security audit | Soren | Security sign-off doc | 4.1, 3.10 | ⬜ Todo |
| 4.5 | Final microcopy review | Maya | Copy approval | 4.1 | ⬜ Todo |
| 4.6 | Complete user guide | Kael | Full admin user guide | 4.1, 3.8 | ⬜ Todo |
| 4.7 | Full regression testing | Orion | QA sign-off | 4.1, 4.2, 4.3 | ⬜ Todo |
| 4.8 | Performance optimization (minify, cache) | Orion + Nico | Asset pipeline | 4.7 | ⬜ Todo |
| 4.9 | Deployment runbook + deploy | Vance + Orion | Deploy doc + release | 4.4, 4.7, 4.8 | ⬜ Todo |
| 4.10 | Post-deploy smoke test | Orion | Smoke test report | 4.9 | ⬜ Todo |

**Milestone 4 — Full Admin Redesign Shipped**
- Acceptance criteria:
  - All admin views restyled and functional
  - Breadcrumbs on every page
  - NProgress on navigation
  - Security sign-off (Soren)
  - QA sign-off (Orion)
  - Performance budget met (Lighthouse ≥90)
  - Deployed to production, smoke test green
- Gate owner: Vance
- Exit: Project complete

---

## Dependency Map

```
Phase 1 (no external deps)
  1.1 → 1.2, 1.3, 1.4, 1.7, 1.9
  1.3 → 1.5, 1.6, 1.8
  1.4 → 1.8

Phase 2 (depends on Phase 1)
  1.3 + 1.8 → 2.1
  2.1 → 2.2, 2.3, 2.6, 2.7, 2.9
  1.4 + 1.8 → 2.4 → 2.5

Phase 3 (depends on Phase 2)
  2.1 + 1.5 → 3.1 → 3.2, 3.3, 3.4, 3.7, 3.8
  2.1 → 3.5, 3.6
  3.1 + 3.3 + 3.4 → 3.9
  3.1 + 3.6 → 3.10

Phase 4 (depends on Phase 3)
  2.1 → 4.1 → 4.2, 4.5, 4.6
  2.1 → 4.3
  4.1 + 3.10 → 4.4
  4.1 + 4.2 + 4.3 → 4.7 → 4.8 → 4.9 → 4.10
```

**Cross-cutting constraints:**
- Soren's CSP update (2.4) must precede Nico's asset integration (2.5, 1.8)
- Lyra's design system (1.3) must precede all view work (2.1, 3.1, 3.6, 4.1)
- Astra architecture sign-off (2.9) gates Phase 3 start
- No backend/DB changes — views, CSS, JS only (zero migration risk)

---

## Rollback Plan

**Trigger:** Critical failure in production (layout broken, CSP blocking assets, auth bypass, data loss risk).

1. **Pre-flight (before Phase 2):** Vance cuts git tag `pre-gentelella` on `master` and pushes to origin.
2. **Legacy assets preserved:** Old CoreUI CSS kept at `public/assets/css/admin-legacy.css`; old layout backed up as `resources/views/layouts/admin-legacy.php` before rewrite.
3. **Revert procedure:**
   ```bash
   git checkout pre-gentelella
   # or, if on master with commits:
   git revert --no-commit <phase-commits>
   git checkout -- resources/views/layouts/admin.php
   cp public/assets/css/admin-legacy.css public/assets/css/admin.css
   ```
4. **Database:** No migrations introduced — zero DB rollback needed.
5. **CSP:** Restore original CSP block from `docs/security-review.md` §Current CSP.
6. **Post-rollback validation:** Orion runs smoke test (login, content list, create/edit) within 15 min.
7. **Communication:** Vance notifies team; root-cause analysis within 24h; re-plan phase before re-attempt.

**Risk register:**
| Risk | Likelihood | Impact | Mitigation |
|------|-----------|--------|------------|
| CSP blocks CDN assets | Medium | High | Soren reviews before deploy; staging test |
| Responsive breakage on mobile | Medium | Medium | Orion browser matrix in Phase 2 |
| Chart data query perf | Low | Medium | Rex indexes + limits rows |
| Scope creep (dark mode) | Medium | Medium | Defer dark mode to v2 backlog |

---

## Status Legend

- ✅ Done
- 🔄 In Progress
- ⬜ Todo
- 🚫 Blocked

**Last updated:** Phase 1 complete; Phase 2 ready to start.
