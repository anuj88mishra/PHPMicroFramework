# Installation & Setup

Setting up **PHPMicroFramework** is straightforward.

## 1. Prerequisites
- **PHP 7.4+** with PDO enabled.
- **MySQL** or **PostgreSQL** database.
- (Optional but recommended) A web server like Apache or Nginx.

## 2. Configuration
The main configuration file is [config.php](file:///d:/gitClones/PHPMicroFramework/config.php).
You should set your database credentials here:
```php
define("DB_HOST", "localhost");
define("DB_NAME", "your_db_name");
define("DB_USER", "your_user");
define("DB_PASS", "your_password");
define("DB_DRIVER", "mysql");  // or "pgsql"
```

## 3. Database Initialization
Once configured, run the following command in your terminal from the root directory:
```bash
php init_db.php
```
This script will:
1. Create all necessary system tables (`users`, `menus`, `crud_modules`, `reports`).
2. Set up RBAC tables (`roles`, `user_roles`, `role_modules`, `role_menus`, `role_reports`).
3. Create the default **Administrator** role.
4. Create the default **System Administrator** user:
   - **Username**: `admin`
   - **Password**: `admin123`
5. Map the standard system tools (`CRUD Builder`, `Menu Editor`, `Report Builder`, etc.) to the Administrator role.

## 4. First Login
After initialization, visit: `http://localhost/PHPMicroFramework/login/index.php` and log in with the admin credentials.

## 5. Directory Structure
- `class/`: Core framework logic (`Gen.php`, `Conn.php`, `Compiler.php`, etc.).
- `view/`: Standard UI files and builders.
- `view/reports/`: Generated report files are stored here.
- `template/`: UI headers, footers, and navbar components.
- `uploads/`: Directory for file uploads from form fields.
- `docs/`: Complete framework documentation.

Next: **[CRUD Builder Guide](crud_builder.md)**
