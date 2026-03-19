<?php
include __DIR__."/../template/headerAuth.php";

$conn = new Conn();

// Array of security modules we want to manage
$security_modules = [
    'roles' => [
        'name' => 'Roles Management',
        'table' => 'roles',
        'icon' => 'fas fa-user-tag',
        'desc' => 'Define and manage user roles (e.g., Administrator, Editor).'
    ],
    'user_roles' => [
        'name' => 'User Assignments',
        'table' => 'user_roles',
        'icon' => 'fas fa-user-shield',
        'desc' => 'Assign specific roles to registered users.'
    ],
    'role_menus' => [
        'name' => 'Menu Permissions',
        'table' => 'role_menus',
        'icon' => 'fas fa-list',
        'desc' => 'Control which navigation menus each role can access.'
    ],
    'role_modules' => [
        'name' => 'Module Access',
        'table' => 'role_modules',
        'icon' => 'fas fa-cubes',
        'desc' => 'Grant or restrict role-based access to CRUD modules.'
    ]
];

// Get existing module IDs from crud_modules table
$existing_modules = $conn->SQLCursor("SELECT id, module_name, table_name FROM crud_modules WHERE table_name IN ('roles', 'user_roles', 'role_menus', 'role_modules')");
$module_map = [];
if ($existing_modules) {
    foreach ($existing_modules as $mod) {
        $module_map[$mod['table_name']] = $mod['id'];
    }
}
?>

<div class="section pt-0">
    <div class="container">
        <div class="level mb-6">
            <div class="level-left">
                <div>
                    <h1 class="title is-2 has-text-weight-bold mb-1">Unified Security Management</h1>
                    <p class="subtitle is-6 has-text-grey">Control system access, roles, and functional permissions in one place.</p>
                </div>
            </div>
            <div class="level-right">
                <span class="tag is-info is-light is-medium">RBAC Enabled</span>
            </div>
        </div>

        <div class="columns is-multiline">
            <?php foreach ($security_modules as $table => $info): ?>
                <div class="column is-6">
                    <div class="card security-card h-100 is-clickable" onclick="location.href='<?= isset($module_map[$table]) ? 'dynamic_view.php?id='.$module_map[$table] : 'crud_builder.php?step=2&table='.$table ?>'">
                        <div class="card-content">
                            <div class="media mb-4">
                                <div class="media-left">
                                    <span class="icon is-large has-text-primary">
                                        <i class="<?= $info['icon'] ?> fa-2x"></i>
                                    </span>
                                </div>
                                <div class="media-content">
                                    <p class="title is-4 mb-1"><?= $info['name'] ?></p>
                                    <p class="is-size-7 has-text-grey uppercase">Table: <code><?= $info['table'] ?></code></p>
                                </div>
                            </div>
                            <div class="content mb-4">
                                <p class="is-size-6 has-text-grey-darker"><?= $info['desc'] ?></p>
                            </div>
                            <div class="level is-mobile mt-auto">
                                <div class="level-left">
                                    <?php if (isset($module_map[$table])): ?>
                                        <span class="tag is-success is-light">
                                            <span class="icon is-small mr-1"><i class="fas fa-check"></i></span>
                                            Configured
                                        </span>
                                    <?php else: ?>
                                        <span class="tag is-warning is-light">
                                            <span class="icon is-small mr-1"><i class="fas fa-tools"></i></span>
                                            Setup Required
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="level-right">
                                    <button class="button is-link is-light is-small">
                                        <?= isset($module_map[$table]) ? 'Manage' : 'Configure' ?>
                                        <span class="icon is-small ml-1"><i class="fas fa-arrow-right"></i></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- System Users Card -->
        <div class="columns mt-4">
            <div class="column is-12">
                <div class="box has-background-light border-dashed">
                    <div class="level">
                        <div class="level-left">
                            <div>
                                <h3 class="title is-5 mb-1">User Management</h3>
                                <p class="is-size-7 has-text-grey">Manage system users, login credentials, and account status.</p>
                            </div>
                        </div>
                        <div class="level-right">
                            <a href="list.php" class="button is-dark is-outlined">
                                <span class="icon"><i class="fas fa-users-cog"></i></span>
                                <span>Go to Users</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.security-card {
    transition: all 0.3s ease;
    border: 1px solid #f0f0f0;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    height: 100%;
}
.security-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    border-color: #3273dc;
}
.border-dashed {
    border: 2px dashed #dbdbdb;
    box-shadow: none;
}
.uppercase {
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.h-100 {
    height: 100%;
}
</style>

<?php include __DIR__."/../template/footer.php"; ?>
