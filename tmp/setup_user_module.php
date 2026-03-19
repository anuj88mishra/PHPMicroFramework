<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();

$moduleName = "User Management";
$tableName = "users";
$config = [
    'fields' => [
        'id' => ['label' => 'ID', 'type' => 'number', 'show_table' => 1],
        'usr_cd' => ['label' => 'Login ID', 'type' => 'text', 'show_table' => 1, 'validation' => 'required'],
        'usr_name' => ['label' => 'Full Name', 'type' => 'text', 'show_table' => 1, 'validation' => 'required'],
        'user_alias' => ['label' => 'Email/Alias', 'type' => 'email', 'show_table' => 1],
        'usr_passwd' => ['label' => 'Password', 'type' => 'password', 'options' => ''], 
        'rec_ind' => ['label' => 'Status', 'type' => 'text', 'options' => 'A', 'show_table' => 1],
        'created_at' => ['label' => 'Created At', 'type' => 'datetime', 'options' => '{DATETIME}', 'show_table' => 1]
    ],
    'permissions' => [
        'allow_add' => 1,
        'allow_edit' => 1,
        'allow_delete' => 1
    ],
    'custom_actions' => []
];

$configJson = json_encode($config);

// 1. Check if already exists
$existing = $conn->SQLFetch("SELECT id FROM crud_modules WHERE module_name = ?", $moduleName);
if ($existing) {
    $conn->ExecSQL("UPDATE crud_modules SET config = ? WHERE id = ?", $configJson . "~" . $existing);
    $moduleId = $existing;
    echo "Updated existing User Management module (ID: $moduleId).\n";
} else {
    $conn->ExecSQL("INSERT INTO crud_modules (module_name, table_name, config) VALUES (?, ?, ?)", $moduleName."~".$tableName."~".$configJson);
    $moduleId = $conn->getLastInsertId();
    echo "Created new User Management module (ID: $moduleId).\n";
}

// 2. Assign Administrator role
$adminRole = $conn->SQLFetch("SELECT id FROM roles WHERE role_name = 'Administrator'");
if ($adminRole) {
    $conn->ExecSQL("INSERT INTO role_modules (role_id, module_id) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM role_modules WHERE role_id = ? AND module_id = ?)", "$adminRole~$moduleId~$adminRole~$moduleId");
}

// 3. Update Menu
$conn->ExecSQL("UPDATE menus SET link = ? WHERE link = 'view/list.php'", "view/dynamic_view.php?id=$moduleId");
echo "Menu updated to point to dynamic_view.php?id=$moduleId\n";
