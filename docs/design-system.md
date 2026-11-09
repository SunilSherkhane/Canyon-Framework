# Gentelella Design System — Canyon Admin Panel

## Color Palette
| Token | Value | Usage |
|-------|-------|-------|
| --sidebar-bg | #2A3F54 | Sidebar background |
| --sidebar-text | #E7E7E7 | Sidebar text |
| --sidebar-active | #1ABB9C | Active menu item |
| --content-bg | #F7F7F7 | Main content area |
| --card-bg | #FFFFFF | Card/panel background |
| --card-header | #1ABB9C | Card header accent |
| --primary | #1ABB9C | Primary action color |
| --primary-dark | #169F85 | Primary hover/dark |
| --danger | #E74C3C | Delete/error actions |
| --warning | #F39C12 | Warning states |
| --info | #3498DB | Info states |
| --success | #26B99A | Success states |
| --text-dark | #333333 | Body text |
| --text-muted | #73879C | Secondary text |
| --border | #DDDDDD | Borders |

## Typography
- **Font Family:** "Helvetica Neue", Roboto, Arial, sans-serif
- **Base Size:** 13px
- **Headings:** Bold, #2A3F54 (h1: 24px, h2: 20px, h3: 16px)
- **Body:** 13px, #73879C line-height 1.47
- **Labels:** 12px, uppercase, #73879C

## Spacing
- Sidebar width: 230px (collapsed: 70px)
- Navbar height: 55px
- Card padding: 10px 17px
- Content padding: 10px 20px
- Grid gap: 10px

## Component Specs

### Sidebar
- Dark navy background (#2A3F54)
- Collapsible to 70px (icons only)
- Menu items: icon (Font Awesome) + label
- Nested submenus with indent
- Active item: green left border (#1ABB9C)

### Top Navbar
- White background, 55px height
- Left: hamburger toggle + search box
- Right: notifications bell + user profile dropdown
- Box shadow: 0 1px 2px rgba(0,0,0,0.1)

### KPI Cards
- White card, colored top border (4px)
- Large number (24px bold)
- Label text below
- Icon in top-right corner
- Hover: slight lift shadow

### Chart Cards
- White card with green header bar
- Chart.js canvas inside
- Legend below chart
- Responsive sizing

### DataTables
- Striped rows
- Search input top-right
- Pagination bottom
- Sort arrows in headers
- 10 rows per page default

### Forms
- Bootstrap 4 form-control
- Labels above inputs
- Validation feedback (red border + message)
- Submit button: green (#1ABB9C)

### Buttons
- Primary: green (#1ABB9C), white text
- Danger: red (#E74C3C), white text
- Default: gray (#F0F0F0), dark text
- Size: sm (28px), md (34px), lg (40px)

## CSS Theme File
See: `public/assets/css/gentelella-theme.css`
