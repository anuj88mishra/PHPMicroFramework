# RBAC & Security Guide

The **PHPMicroFramework** includes a robust **Role-Based Access Control (RBAC)** system. This ensures that every part of the application—from menu items to modules and reports—is protected and accessible only to specific roles.

## 1. Core Entities
1. **Roles**: Group of permissions (e.g., `Administrator`, `Sales Manager`, `HR Viewer`).
2. **Users**: Individual accounts that are assigned one or more roles.
3. **Menus**: Specific links in the application navigation.
4. **Modules**: CRUD interfaces created via the **CRUD Builder**.
5. **Reports**: Custom SQL views created via the **Report Builder**.

## 2. Default Roles
- **Administrator**: This is the built-in system role.
- **Permissions**: The Administrator role is automatically assigned access to all system builder tools (`Menu Editor`, `CRUD Builder`, `Report Builder`, etc.).
- **Auto-Sync**: When you create a new CRUD module or report, the Administrator role is automatically granted access.
- **Primary Keys**: Every mapping table (e.g., `user_roles`, `role_modules`) uses an auto-incrementing `id` as its primary key, allowing them to be managed as standard CRUD modules without composite key complexities.

## 3. Managing Access
Manage your roles and permissions through **System Admin -> Security Management**.
- **Assigning Menus**: Control which links appear for a specific role in the main navigation.
- **Assigning Modules**: Grant permission to access specific CRUD modules.
- **Assigning Reports**: Distribute custom reports to specific user roles.
- **Assigning Users**: Assign multiple roles to a user account, combining their permissions.

## 4. Permission Enforcements
Permissions are enforced at two levels:
1. **Dynamic Level**: The `dynamic_view.php` and dynamic report pages check `role_modules` and `role_reports` tables before rendering.
2. **Compiler Level**: When you generate a **Fast Page** (located in `view/compiled_views/` or `view/compiled_reports/`), the permissions check is embedded directly into the PHP file, ensuring that the page remains protected even after compilation.

## 5. Session Management
Access control is managed via `$_SESSION`.
- `$_SESSION['ROLES']`: List of user role names.
- `$_SESSION['ROLE_IDS']`: List of numeric role IDs.
- Permissions are checked on every page load through [headerAuth.php](file:///d:/gitClones/PHPMicroFramework/template/headerAuth.php).

## 6. Security Best Practices
- **Password Hashing**: User passwords are stored as MD5 hashes (you may upgrade to `password_hash` in `class/Conn.php`).
- **XSS Protection**: All output is automatically sanitized via `htmlspecialchars` through the `Gen` class.
- **SQLi Prevention**: The `Conn` class uses prepared statements (`PDO`) for all database operations.

Next: **[Theming & Customization](customization.md)**
