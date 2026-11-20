<?php
include __DIR__."/../template/headerAuth.php";
include BASE_DIR."class/Gen.php";

$conn = new Conn();
$gen = new Gen();

if (!function_exists('ensureCustomPagesTable')) {
    /**
     * Ensure custom_pages and role_pages tables exist
     */
    function ensureCustomPagesTable($conn) {
        $idType = (defined('DB_DRIVER') && DB_DRIVER == 'pgsql') ? 'SERIAL PRIMARY KEY' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $conn->ExecSQL("CREATE TABLE IF NOT EXISTS custom_pages (
            id $idType,
            page_name VARCHAR(100) NOT NULL UNIQUE,
            page_slug VARCHAR(100) NOT NULL UNIQUE,
            custom_php TEXT,
            custom_js TEXT,
            custom_html TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $conn->ExecSQL("CREATE TABLE IF NOT EXISTS role_pages (
            id $idType,
            role_id INT,
            page_id INT,
            UNIQUE (role_id, page_id)
        )");
    }
}

ensureCustomPagesTable($conn);

// Handle deletion
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $page = $conn->SQLFetchRow("SELECT * FROM custom_pages WHERE id = ?", $delId);
    if ($page) {
        $slug = $page['page_slug'];
        @unlink(BASE_DIR . "view/pages/" . $slug . ".php");
        $conn->ExecSQL("DELETE FROM role_pages WHERE page_id = ?", $delId);
        $conn->ExecSQL("DELETE FROM menus WHERE link = ? OR link = ?", ["view/pages/$slug.php", "view/page_view.php?id=$delId"]);
        $conn->ExecSQL("DELETE FROM custom_pages WHERE id = ?", $delId);

        $_SESSION['NOTIFYMESSAGE'] = "Page '" . htmlspecialchars($page['page_name']) . "' deleted successfully!";
        $_SESSION['NOTIFYCLASS'] = "notification is-warning";
    }
    HtmlClass::redirect("page_builder.php");
}

$editID = isset($_GET['id']) ? (int)$_GET['id'] : null;
$pageData = null;
if ($editID) {
    $pageData = $conn->SQLFetchRow("SELECT * FROM custom_pages WHERE id = ?", $editID);
}

// Handle save / update
if (isset($_POST['save_page'])) {
    $page_name = trim($_POST['page_name'] ?? '');
    if (empty($page_name)) {
        $_SESSION['NOTIFYMESSAGE'] = "Page Name is required.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("page_builder.php" . ($editID ? "?id=$editID" : ""));
    }

    $rawSlug = !empty($_POST['page_slug']) ? trim($_POST['page_slug']) : $page_name;
    $page_slug = preg_replace('/[^a-z0-9_\-]/i', '_', strtolower($rawSlug));
    $page_slug = trim(preg_replace('/_+/', '_', $page_slug), '_');
    if (empty($page_slug)) {
        $page_slug = 'page_' . time();
    }

    $custom_php = $_POST['custom_php'] ?? '';
    $custom_js = $_POST['custom_js'] ?? '';
    $custom_html = $_POST['custom_html'] ?? '';
    $addToMenu = !empty($_POST['add_to_menu']);

    $pagesDir = BASE_DIR . "view/pages/";
    if (!is_dir($pagesDir)) {
        mkdir($pagesDir, 0755, true);
    }

    if ($editID && $pageData) {
        $oldSlug = $pageData['page_slug'];
        if ($oldSlug !== $page_slug) {
            @unlink($pagesDir . $oldSlug . ".php");
            $conn->ExecSQL("UPDATE menus SET link = ? WHERE link = ?", ["view/pages/$page_slug.php", "view/pages/$oldSlug.php"]);
        }

        $conn->ExecSQL(
            "UPDATE custom_pages SET page_name = ?, page_slug = ?, custom_php = ?, custom_js = ?, custom_html = ? WHERE id = ?",
            [$page_name, $page_slug, $custom_php, $custom_js, $custom_html, $editID]
        );
        $savedPageID = $editID;
        $_SESSION['NOTIFYMESSAGE'] = "Page '" . htmlspecialchars($page_name) . "' updated successfully!";
    } else {
        // Check uniqueness of slug or name
        $existing = $conn->SQLFetch("SELECT id FROM custom_pages WHERE page_name = ? OR page_slug = ?", [$page_name, $page_slug]);
        if ($existing) {
            $page_slug = $page_slug . '_' . time();
        }

        $conn->ExecSQL(
            "INSERT INTO custom_pages (page_name, page_slug, custom_php, custom_js, custom_html) VALUES (?, ?, ?, ?, ?)",
            [$page_name, $page_slug, $custom_php, $custom_js, $custom_html]
        );
        $savedPageID = (int)$conn->SQLFetch("SELECT id FROM custom_pages WHERE page_slug = ?", [$page_slug]);

        // Auto-assign Administrator role in role_pages
        $adminRoleId = $conn->SQLFetch("SELECT id FROM roles WHERE role_name = 'Administrator'");
        if ($adminRoleId && $savedPageID) {
            $conn->ExecSQL("INSERT INTO role_pages (role_id, page_id) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM role_pages WHERE role_id = ? AND page_id = ?)", [$adminRoleId, $savedPageID, $adminRoleId, $savedPageID]);
        }
        $_SESSION['NOTIFYMESSAGE'] = "Page '" . htmlspecialchars($page_name) . "' created successfully!";
    }

    // Handle Add to Navigation Menu
    if ($addToMenu && $savedPageID) {
        $menuLink = "view/pages/$page_slug.php";
        $existingMenu = $conn->SQLFetch("SELECT id FROM menus WHERE link = ?", [$menuLink]);
        if (!$existingMenu) {
            $conn->ExecSQL("INSERT INTO menus (label, link, parent_id, sort_order) VALUES (?, ?, NULL, 200)", [$page_name, $menuLink]);
            $newMenuID = $conn->SQLFetch("SELECT id FROM menus WHERE link = ?", [$menuLink]);
            $adminRoleId = $conn->SQLFetch("SELECT id FROM roles WHERE role_name = 'Administrator'");
            if ($adminRoleId && $newMenuID) {
                $conn->ExecSQL("INSERT INTO role_menus (role_id, menu_id) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM role_menus WHERE role_id = ? AND menu_id = ?)", [$adminRoleId, $newMenuID, $adminRoleId, $newMenuID]);
            }
        }
    }

    // Generate physical standalone page file view/pages/{slug}.php
    $escapedPageName = addslashes($page_name);
    $generatedCode = '<?php
require_once __DIR__ . \'/../../template/headerAuth.php\';
require_once BASE_DIR . \'class/Conn.php\';
require_once BASE_DIR . \'class/Gen.php\';

$conn = new Conn();
$gen = new Gen();
$pageId = ' . (int)$savedPageID . ';
$pageName = \'' . $escapedPageName . '\';

// RBAC Check
if (!empty($_SESSION[\'ROLE_IDS\'])) {
    $roleIds = $_SESSION[\'ROLE_IDS\'];
    $placeholders = implode(\',\', array_fill(0, count($roleIds), \'?\'));
    $hasRoleMapping = $conn->SQLFetch("SELECT count(1) FROM role_pages WHERE page_id = ?", $pageId);
    if ($hasRoleMapping > 0) {
        $authCheck = $conn->SQLFetch("SELECT count(1) FROM role_pages WHERE page_id = ? AND role_id IN ($placeholders)", $pageId . "~" . implode(\'~\', $roleIds));
        if ($authCheck == 0) {
            $_SESSION[\'NOTIFYMESSAGE\'] = ERR[\'ACCESS_DENIED\'];
            $_SESSION[\'NOTIFYCLASS\'] = \'notification is-danger\';
            HtmlClass::redirect(BASE_URL . "index.php");
        }
    }
}
?>
<div class="level">
    <div class="level-left">
        <h1 class="title"><?= htmlspecialchars($pageName) ?></h1>
    </div>
    <div class="level-right">
        <a href="<?= BASE_URL ?>view/page_builder.php?id=<?= $pageId ?>" class="button is-small is-light">
            <i class="fas fa-edit mr-1"></i> Edit in Builder
        </a>
    </div>
</div>

<div class="page-content mb-5">
<?php
// === Custom PHP Code Block ===
$customPhpCode = <<<\'PAGE_PHP_SNIPPET\'
' . $custom_php . '
PAGE_PHP_SNIPPET;

if (!empty(trim($customPhpCode))) {
    $cleanPhp = trim($customPhpCode);
    $cleanPhp = preg_replace(\'/^<\\?(php)?/i\', \'\', $cleanPhp);
    $cleanPhp = preg_replace(\'/\\?>$/\', \'\', $cleanPhp);
    try {
        eval($cleanPhp);
    } catch (\\Throwable $e) {
        if (defined(\'DEBUG\') && DEBUG) {
            echo "<div class=\'notification is-danger\'><button class=\'delete\'></button><strong>Custom PHP Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<?php if (!empty(<<<\'PAGE_HTML_SNIPPET\'
' . $custom_html . '
PAGE_HTML_SNIPPET
)): ?>
' . $custom_html . '
<?php endif; ?>
</div>

<?php if (!empty(<<<\'PAGE_JS_SNIPPET\'
' . $custom_js . '
PAGE_JS_SNIPPET
)): ?>
<script>
' . $custom_js . '
</script>
<?php endif; ?>

<?php require_once BASE_DIR . \'template/footer.php\'; ?>';

    file_put_contents($pagesDir . $page_slug . ".php", $generatedCode);

    $_SESSION['NOTIFYCLASS'] = "notification is-success";
    HtmlClass::redirect("page_builder.php?id=" . $savedPageID);
}

// Fetch all pages for listing
$allPages = $conn->SQLCursor("SELECT * FROM custom_pages ORDER BY created_at DESC");
?>

<div class="level">
    <div class="level-left">
        <div>
            <h1 class="title">Page Builder</h1>
            <p class="subtitle is-6 has-text-grey">Create custom dynamic pages with server-side PHP logic and client-side JavaScript.</p>
        </div>
    </div>
    <div class="level-right">
        <?php if ($editID): ?>
            <a href="page_builder.php" class="button is-primary is-light">
                <i class="fas fa-plus mr-1"></i> Create New Page
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="<?= $gen->boxClass ?>">
    <form method="POST" action="page_builder.php<?= $editID ? "?id=$editID" : "" ?>">
        <?php if ($editID): ?>
            <input type="hidden" name="edit_id" value="<?= $editID ?>">
        <?php endif; ?>

        <div class="columns">
            <div class="column is-6">
                <div class="<?= $gen->fieldGroupClass ?>">
                    <label class="<?= $gen->labelClass ?>">Page Name *</label>
                    <div class="<?= $gen->fieldControlClass ?>">
                        <input class="<?= $gen->fieldInputClass ?>" type="text" name="page_name" placeholder="e.g. System Health Dashboard" value="<?= htmlspecialchars($pageData['page_name'] ?? '') ?>" required>
                    </div>
                    <p class="help">Human-readable title displayed at the top of the page.</p>
                </div>
            </div>
            <div class="column is-6">
                <div class="<?= $gen->fieldGroupClass ?>">
                    <label class="<?= $gen->labelClass ?>">Page Slug / Filename</label>
                    <div class="<?= $gen->fieldControlClass ?>">
                        <input class="<?= $gen->fieldInputClass ?>" type="text" name="page_slug" placeholder="e.g. system_health" value="<?= htmlspecialchars($pageData['page_slug'] ?? '') ?>">
                    </div>
                    <p class="help">Generated route: <code>view/pages/<?= htmlspecialchars($pageData['page_slug'] ?? 'your_slug') ?>.php</code></p>
                </div>
            </div>
        </div>

        <hr>

        <div class="<?= $gen->fieldGroupClass ?>">
            <label class="<?= $gen->labelClass ?>">
                <i class="fab fa-php mr-1 has-text-link"></i> Custom PHP Code Block
            </label>
            <p class="is-size-7 mb-2 has-text-grey">
                Server-side PHP code executed during page rendering. Pre-bound instances: <code>$conn</code> (Database connection) and <code>$gen</code> (HTML Generator).
            </p>
            <div class="<?= $gen->fieldControlClass ?>">
                <textarea class="textarea is-family-code is-size-7" name="custom_php" rows="10" placeholder="// Example: Fetch data and display in Bulma cards&#10;$usersCount = $conn->SQLFetch('SELECT count(1) FROM users');&#10;echo '<div class=&quot;notification is-info is-light&quot;>Total Registered Users: <strong>' . $usersCount . '</strong></div>';"><?= htmlspecialchars($pageData['custom_php'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="<?= $gen->fieldGroupClass ?>">
            <label class="<?= $gen->labelClass ?>">
                <i class="fab fa-js-square mr-1 has-text-warning"></i> Custom JavaScript Code Block
            </label>
            <p class="is-size-7 mb-2 has-text-grey">
                Client-side JavaScript code injected into the page before the closing <code>&lt;/body&gt;</code> tag.
            </p>
            <div class="<?= $gen->fieldControlClass ?>">
                <textarea class="textarea is-family-code is-size-7" name="custom_js" rows="8" placeholder="// Example: Interactive DOM logic or Chart.js rendering&#10;document.addEventListener('DOMContentLoaded', () => {&#10;    console.log('Page loaded successfully');&#10;});"><?= htmlspecialchars($pageData['custom_js'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="<?= $gen->fieldGroupClass ?>">
            <label class="<?= $gen->labelClass ?>">
                <i class="fas fa-code mr-1 has-text-info"></i> Custom HTML / Content (Optional)
            </label>
            <p class="is-size-7 mb-2 has-text-grey">
                Static HTML layout or Bulma components rendered between the PHP execution and JavaScript blocks.
            </p>
            <div class="<?= $gen->fieldControlClass ?>">
                <textarea class="textarea is-family-code is-size-7" name="custom_html" rows="5" placeholder="<div class=&quot;box&quot;>&#10;    <h3 class=&quot;title is-5&quot;>Section Title</h3>&#10;    <p>Custom content goes here.</p>&#10;</div>"><?= htmlspecialchars($pageData['custom_html'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="<?= $gen->fieldGroupClass ?>">
            <div class="<?= $gen->fieldControlClass ?>">
                <label class="checkbox">
                    <input type="checkbox" name="add_to_menu" value="1" <?= $editID ? '' : 'checked' ?>>
                    Add link to navigation menu (under Main Menu)
                </label>
            </div>
        </div>

        <div class="buttons mt-5">
            <button type="submit" name="save_page" class="<?= $gen->buttonPrimaryClass ?> is-medium">
                <i class="fas fa-save mr-2"></i> <?= $editID ? 'Update Page' : 'Save & Generate Page' ?>
            </button>
            <?php if ($editID): ?>
                <a href="page_builder.php" class="button is-light is-medium">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<hr>

<h3 class="title is-4 mb-4">Existing Custom Pages</h3>
<?php if ($allPages): ?>
    <div class="table-container">
        <table class="table is-fullwidth is-striped is-hoverable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Page Name</th>
                    <th>Slug / Route</th>
                    <th>Created</th>
                    <th class="has-text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allPages as $p): 
                    $pageSlug = $p['page_slug'];
                    $standaloneUrl = "pages/$pageSlug.php";
                    $dynamicUrl = "page_view.php?id=" . $p['id'];
                ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td><strong><?= htmlspecialchars($p['page_name']) ?></strong></td>
                        <td><code>view/pages/<?= htmlspecialchars($pageSlug) ?>.php</code></td>
                        <td><?= date('d M Y, H:i', strtotime($p['created_at'])) ?></td>
                        <td class="has-text-right">
                            <div class="buttons is-right">
                                <a href="<?= $standaloneUrl ?>" class="button is-small is-link" target="_blank" title="View standalone generated page">
                                    <i class="fas fa-external-link-alt mr-1"></i> View
                                </a>
                                <a href="<?= $dynamicUrl ?>" class="button is-small is-info is-light" title="View dynamic DB-driven page">
                                    <i class="fas fa-eye mr-1"></i> Dynamic
                                </a>
                                <a href="page_builder.php?id=<?= $p['id'] ?>" class="button is-small is-warning is-light" title="Edit in Builder">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                <a href="page_builder.php?delete=<?= $p['id'] ?>" class="button is-small is-danger is-light" onclick="return confirm('Ensure you want to delete this page?')" title="Delete page">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="notification is-light">
        <p>No custom pages created yet. Use the form above to build your first page!</p>
    </div>
<?php endif; ?>

<?php include __DIR__."/../template/footer.php"; ?>
