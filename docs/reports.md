# Report Builder Guide

The **Report Builder** is a powerful tool to generate complex, sortable, and searchable reports from custom SQL queries.

## 1. Creating a New Report
Navigate to **System Admin -> Report Builder**.
- **Report Name**: How the report will appear in your list view (e.g., "Monthly Sales Analysis").
- **SQL Query**: Enter any standard SQL query.
    - **Pro Tip**: Use `AS` to rename columns in the report (e.g., `SELECT u.usr_name AS 'User Name' ...`).
    - **Pro Tip**: Use `JOIN`s or sub-queries for complex data fetching.
- **URL Parameters**: Use the `{param_name}` syntax in your SQL:
    - Example: `SELECT * FROM sales WHERE year = {yr}`.
    - When you visit the report, append `?yr=2024` to the URL.
- **Custom Row Actions**: Like CRUD modules, reports support custom buttons that trigger JS or URL navigation using row data.

## 2. Dynamic Discovery
- **Automatic Headers**: The framework automatically parses your SQL results to detect column names and create headers.
- **Sorting & Searching**: Even with complex SQL queries, the system adds a search bar and clickable column headers by wrapping your query in a optimized sub-query at runtime.
- **Pagination**: Large reports are automatically paginated using global framework settings.

## 3. Dynamic vs. Compiled (Fast) Reports
The framework now supports two modes for report delivery:
- **Dynamic Reports (`view/reports/`)**: Integrated with the developer-friendly `Gen` class, these reports are flexible and automatically support search/pagination for any SQL query.
- **Compiled Reports (`view/compiled_reports/`)**: For performance-critical reporting, you can click **Compile** in the report list. This generates a standalone, static HTML/PHP file (prefixed with `rep_`) that uses the **Even Faster** engine for ultra-low latency.

## 4. Storage & Persistence
- Reports are stored in the `reports` database table.
- Dynamic files reside in `view/reports/`.
- Compiled files reside in `view/compiled_reports/`.
- Deleting a report from the builder also deletes both the dynamic and compiled PHP files.

## 4. Best Practices
- **Security**: Be careful with custom SQL queries. Ensure users with report-building access are trusted administrators.
- **Performance**: For massive datasets, ensure your SQL query is indexed properly.
- **Parameters**: Always provide default values if you use placeholders, or ensure your URL includes the required parameters.

Next: **[RBAC & Security Guide](rbac.md)**
