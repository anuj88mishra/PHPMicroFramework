# Page Builder Guide

The **Page Builder** (`view/page_builder.php`) allows administrators to create and manage custom standalone or dynamic pages within PHPMicroFramework.

## Features

- **Page Name**: Specify a human-readable title for the page.
- **Slug / Route**: Automatically generated from the Page Name or explicitly defined (e.g. `system_health` -> `view/pages/system_health.php`).
- **Custom PHP Code Block**:
  - Executes server-side during page rendering.
  - Pre-bound variables:
    - `$conn`: Active database connection instance (`Conn`).
    - `$gen`: Framework UI generator instance (`Gen`).
    - Standard PHP superglobals (`$_GET`, `$_POST`, `$_SESSION`).
  - Errors are safely captured and displayed without breaking page execution.
- **Custom JavaScript Code Block**:
  - Injected before the closing `</body>` tag inside `<script>` elements.
  - Ideal for event listeners, AJAX calls, interactive controls, or Chart.js visualisations.
- **Custom HTML / Content (Optional)**:
  - Static HTML markup or Bulma components rendered between the PHP execution and JavaScript blocks.
- **Navigation Integration**:
  - Option to automatically link the newly created page to the application's navigation menu.
- **Dual Rendering Modes**:
  1. **Standalone Page**: Generated as a physical PHP file in `view/pages/{slug}.php`.
  2. **Dynamic Page Viewer**: Rendered on the fly via `view/page_view.php?id={id}` or `view/page_view.php?page={slug}`.
- **Role-Based Access Control (RBAC)**:
  - Mapped via `role_pages` table.
  - Protected by `headerAuth.php`.
  - Accessible to Administrators by default.
