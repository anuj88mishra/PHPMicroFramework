<?php
require_once __DIR__ . '/../template/headerAuth.php';
require_once BASE_DIR . 'class/Conn.php';
require_once BASE_DIR . 'class/Gen.php';

$conn = new Conn();
$gen = new Gen();

$pageId = $_GET['id'] ?? null;
$pageSlug = $_GET['page'] ?? null;

$page = null;
if ($pageId) {
    $page = $conn->SQLFetchRow("SELECT * FROM custom_pages WHERE id = ?", (int)$pageId);
} elseif ($pageSlug) {
    $page = $conn->SQLFetchRow("SELECT * FROM custom_pages WHERE page_slug = ?", $pageSlug);
}

if (!$page) {
    echo "<div class='notification is-danger'><h3 class='title is-5'>Page Not Found</h3><p>The requested custom page could not be located.</p><a href='page_builder.php' class='button is-light mt-3'>Back to Page Builder</a></div>";
    require_once BASE_DIR . 'template/footer.php';
    exit();
}

// RBAC Check
$pId = (int)$page['id'];
if (!empty($_SESSION['ROLE_IDS'])) {
    $roleIds = $_SESSION['ROLE_IDS'];
    $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
    $hasRoleMapping = $conn->SQLFetch("SELECT count(1) FROM role_pages WHERE page_id = ?", $pId);
    if ($hasRoleMapping > 0) {
        $authCheck = $conn->SQLFetch("SELECT count(1) FROM role_pages WHERE page_id = ? AND role_id IN ($placeholders)", $pId . "~" . implode('~', $roleIds));
        if ($authCheck == 0) {
            $_SESSION['NOTIFYMESSAGE'] = ERR['ACCESS_DENIED'];
            $_SESSION['NOTIFYCLASS'] = 'notification is-danger';
            HtmlClass::redirect(BASE_URL . "index.php");
        }
    }
}

$isAdmin = isset($_SESSION['ROLES']) && in_array('Administrator', $_SESSION['ROLES']);
?>

<div class="level">
    <div class="level-left">
        <h1 class="title"><?= htmlspecialchars($page['page_name']) ?></h1>
    </div>
    <div class="level-right">
        <?php if ($isAdmin): ?>
            <a href="<?= BASE_URL ?>view/page_builder.php?id=<?= $pId ?>" class="button is-small is-light">
                <i class="fas fa-edit mr-1"></i> Edit in Builder
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="page-content mb-5">
<?php
// === Custom PHP Code Block ===
if (!empty(trim($page['custom_php'] ?? ''))) {
    $cleanPhp = trim($page['custom_php']);
    $cleanPhp = preg_replace('/^<\?(php)?/i', '', $cleanPhp);
    $cleanPhp = preg_replace('/\?>$/', '', $cleanPhp);
    try {
        eval($cleanPhp);
    } catch (\Throwable $e) {
        if (defined('DEBUG') && DEBUG) {
            echo "<div class='notification is-danger'><button class='delete'></button><strong>Custom PHP Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<?php if (!empty($page['custom_html'])): ?>
    <?= $page['custom_html'] ?>
<?php endif; ?>
</div>

<?php if (!empty($page['custom_js'])): ?>
<script>
<?= $page['custom_js'] ?>
</script>
<?php endif; ?>

<?php require_once BASE_DIR . 'template/footer.php'; ?>
