<?php
require_once __DIR__ . '/template/headerAuth.php';
?>

<div class="box">
    <h1 class="title">Welcome to <?= SITE_TITLE ?></h1>
    <p class="subtitle mt-3">Hello, <strong><?= htmlspecialchars($_SESSION['USER_NAME']) ?></strong>!</p>
    
    <div class="content mt-5">
        <p>You are currently logged in with the following roles: 
        <span class="tag is-info is-light"><?= implode('</span> <span class="tag is-info is-light">', $_SESSION['ROLES']) ?></span></p>
    </div>

    <div class="columns is-multiline mt-6">
        <div class="column is-4">
            <div class="notification is-link is-light">
                <h3 class="title is-5"><i class="fas fa-plus-circle mr-2"></i> Quick Start</h3>
                <p>Ready to build? Head over to the <strong>CRUD Builder</strong> to start generating modules from your database tables.</p>
                <a href="view/crud_builder.php" class="button is-link is-small mt-3">Open Builder</a>
            </div>
        </div>
        <div class="column is-4">
            <div class="notification is-success is-light">
                <h3 class="title is-5"><i class="fas fa-list mr-2"></i> Manage Modules</h3>
                <p>View, edit, or compile your existing CRUD modules to optimized fast-loading pages.</p>
                <a href="view/crud_list.php" class="button is-success is-small mt-3">View Modules</a>
            </div>
        </div>
        <div class="column is-4">
            <div class="notification is-warning is-light">
                <h3 class="title is-5"><i class="fas fa-bars mr-2"></i> Navigation</h3>
                <p>Customize the application's navigation structure and dropdowns with the graphical editor.</p>
                <a href="view/menu_editor.php" class="button is-warning is-small mt-3">Edit Menus</a>
            </div>
        </div>
        <div class="column is-4">
            <div class="notification is-info is-light">
                <h3 class="title is-5"><i class="fas fa-chart-line mr-2"></i> Reports</h3>
                <p>Design complex SQL analytics reports with custom actions, export options, and fast compilation.</p>
                <a href="view/report_builder.php" class="button is-info is-small mt-3">Report Builder</a>
            </div>
        </div>
        <div class="column is-4">
            <div class="notification is-primary is-light">
                <h3 class="title is-5"><i class="fas fa-file-code mr-2"></i> Page Builder</h3>
                <p>Build custom dynamic pages with server-side PHP logic, JavaScript, and custom layouts.</p>
                <a href="view/page_builder.php" class="button is-primary is-small mt-3">Page Builder</a>
            </div>
        </div>
        <div class="column is-4">
            <div class="notification is-danger is-light">
                <h3 class="title is-5"><i class="fas fa-user-shield mr-2"></i> Security</h3>
                <p>Manage role-based access control, user assignments, and granular functional permissions.</p>
                <a href="view/security_dashboard.php" class="button is-danger is-small mt-3">Security Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/template/footer.php'; ?>
