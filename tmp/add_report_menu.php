<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();

// Check if it already exists
$exists = $conn->SQLFetch("SELECT id FROM menus WHERE label = 'Report Builder'");
if (!$exists) {
    $conn->ExecSQL("INSERT INTO menus (label, link, parent_id, sort_order, is_active) VALUES ('Report Builder', 'view/report_builder.php', 2, 105, 1)");
    $menuId = $conn->getLastInsertId();
    
    // Assign to Administrator role
    $adminRole = $conn->SQLFetch("SELECT id FROM roles WHERE role_name = 'Administrator'");
    if ($adminRole) {
        $conn->ExecSQL("INSERT INTO role_menus (role_id, menu_id) VALUES (?, ?)", "$adminRole~$menuId");
    }
    echo "Report Builder menu added!";
} else {
    echo "Report Builder menu already exists.";
}
