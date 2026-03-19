# CRUD Builder Guide

The **CRUD Builder** is the heart of the PHPMicroFramework. It empowers you to build fully functional data management interfaces (CRUD - Create, Read, Update, Delete) without writing a single line of PHP code.

## 1. Creating a New CRUD Module
Navigate to **System Admin -> CRUD Builder**.
- **Step 1: Select Table**: Choose any table from your database schema.
- **Step 2: Configure Fields**:
    - **Module Public Name**: The user-friendly name displayed on the dashboard (e.g., "Customer Database").
    - **Permissions**: Control whether users can **Add**, **Edit**, or **Delete** records.
    - **Field Configuration**:
        - **Label**: The display title for the form field and table header.
        - **Input Type**: Supports `text`, `number`, `email`, `tel`, `date`, `password` (auto-MD5), `textarea`, `select`, and `file`.
        - **Default Filter & Sort**: Define a baseline `WHERE` clause (e.g., `active=1`) and `ORDER BY` (e.g., `id DESC`) for the module.
        - **Multi-Table Joins**: Specify a "Join Table", "Key", and "Display Column" to show related labels (e.g. `role_name`) instead of IDs in the table view.
        - **Default Values**: Use constants like `{USER}`, `{DATE}`, `{DATETIME}`, or `{UPDATE_USER}`, `{UPDATE_DATE}`, `{UPDATE_DATETIME}` for automatic tracking.
        - **Validation Rules**: Add HTML5 validation attributes like `required`, `pattern`, or `min/max`.
        - **Display Override**: Inject custom HTML per column (e.g., `<a href="mailto:{email}">{name}</a>`) using `{column_name}` placeholders.
        - **Show in Table?**: Check whether this column should appear in the primary list view.

## 2. Virtual Columns
You can add **Virtual Columns** that do not exist in the database but are dynamically calculated or displayed in the table. These are excellent for:
- Aggregate values.
- Complex HTML links (e.g., "Action Buttons").
- Calculations using existing column data.

## 3. Custom Row Actions
Beyond basic CRUD operations, you can define **Custom Actions** in the builder. These actions can:
- **Trigger JavaScript**: Example: `alert('Record ID: {id}')`.
- **Navigate to a URL**: Example: `print_invoice.php?id={id}&status={status}`.

## 4. Custom Module JavaScript
For advanced form interactions (validation, dependencies, or real-time calculations), the builder includes a **"Custom Module JavaScript"** workspace at the bottom of Step 2.
- **Form Enhancements**: Add event listeners to input fields (e.g., `document.querySelector('[name=usr_cd]')`).
- **Dependency Logic**: Show or hide fields based on other selections.
- **Persistence**: These scripts are stored in the module configuration and injected into both the **Dynamic View** and **Compiled Fast Pages**.
- **Example**: 
  ```javascript
  document.querySelector('[name=unit_price]').addEventListener('input', (e) => {
      let qty = document.querySelector('[name=qty]').value;
      document.querySelector('[name=total]').value = e.target.value * qty;
  });
  ```

## 4. Compilation: Dynamic vs. Fast Pages
By default, CRUD modules are served dynamically via [view/dynamic_view.php](file:///d:/gitClones/PHPMicroFramework/view/dynamic_view.php). This is great during development.
For **production-grade performance**, you can **Compile** the module:
1. Go to **System Admin -> CRUD Modules**.
2. Click **Compile Fast Page**.
3. Toggle the module to **Fast Enabled**.

The system generates a standalone, high-performance PHP file in `view/compiled_views/`. These "Even Faster" pages use a **Direct-to-HTML** engine that bypasses all array processing and class overhead during rendering.

## 5. Automated Features
- **Search & Sort**: All list views include an integrated search bar and clickable, sortable column headers.
- **Pagination**: Large datasets are automatically paginated using framework-wide settings.
- **CSRF & Security**: Integrated protection for all data submission requests.

Next: **[Report Builder Guide](reports.md)**
