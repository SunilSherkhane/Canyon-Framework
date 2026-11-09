# Dashboard Widget Requirements — Gentelella Admin

## KPI Cards (Top Row)
| Card | Icon | Color | Data Source | Query |
|------|------|-------|-------------|-------|
| Total Content | fa-file-alt | #1ABB9C | content table | COUNT(*) |
| Total Fields | fa-list | #3498DB | fields table | COUNT(*) |
| Taxonomies | fa-tags | #F0AD4E | taxonomies table | COUNT(*) |
| Blocks | fa-cubes | #D9534F | blocks table | COUNT(*) |

## Chart Widgets (Second Row)
### 1. Content by Status (Doughnut Chart)
- **Data:** Published vs Draft vs Archived
- **Source:** content table GROUP BY status
- **Colors:** #1ABB9C (published), #F0AD4E (draft), #D9534F (archived)

### 2. Content Creation Trend (Line Chart)
- **Data:** Content created per day (last 30 days)
- **Source:** content table GROUP BY DATE(created_at)
- **Color:** #1ABB9C

### 3. Top Taxonomies (Bar Chart)
- **Data:** Term count per vocabulary
- **Source:** taxonomy_terms JOIN vocabularies
- **Color:** #3498DB

## Recent Activity Feed (Third Row, Left)
- Last 10 content changes (create/edit/delete)
- Show: action icon, content title, user, timestamp
- Source: activity log or content.updated_at

## Quick Stats Panel (Third Row, Right)
- Total users
- Last login
- Disk usage
- Cache status

## Recent Content Table (Bottom)
- DataTables with 10 rows
- Columns: Title, Status, Type, Updated, Actions
- Source: content table ORDER BY updated_at DESC

## Chart.js Configuration
```javascript
// Line chart config
{
  type: 'line',
  data: { labels: [...], datasets: [{ label: 'Content Created', data: [...], borderColor: '#1ABB9C', fill: false }] },
  options: { responsive: true, maintainAspectRatio: false }
}
```

## Data Binding Plan
1. AdminController::dashboard() — new method
2. Query counts from each table
3. Pass data to view as $stats array
4. Render KPI cards with PHP foreach
5. Render charts with inline JS using passed data
6. Activity feed from content.updated_at ORDER BY DESC LIMIT 10
