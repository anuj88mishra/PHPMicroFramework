<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();

// Module 4: Manage User Roles
$res4 = $conn->SQLFetchRow("SELECT config FROM crud_modules WHERE id = 4");
if ($res4) {
    $cfg = json_decode($res4['config'], true);
    $cfg['fields']['user_id']['join_table'] = 'users';
    $cfg['fields']['user_id']['join_key'] = 'id';
    $cfg['fields']['user_id']['join_display'] = 'usr_name';
    $cfg['fields']['role_id']['join_table'] = 'roles';
    $cfg['fields']['role_id']['join_key'] = 'id';
    $cfg['fields']['role_id']['join_display'] = 'role_name';
    $conn->ExecSQL("UPDATE crud_modules SET config = ? WHERE id = 4", json_encode($cfg));
}

// Module 5: Manage Role Menus
$res5 = $conn->SQLFetchRow("SELECT config FROM crud_modules WHERE id = 5");
if ($res5) {
    $cfg = json_decode($res5['config'], true);
    $cfg['fields']['role_id']['join_table'] = 'roles';
    $cfg['fields']['role_id']['join_key'] = 'id';
    $cfg['fields']['role_id']['join_display'] = 'role_name';
    $cfg['fields']['menu_id']['join_table'] = 'menus';
    $cfg['fields']['menu_id']['join_key'] = 'id';
    $cfg['fields']['menu_id']['join_display'] = 'label';
    $conn->ExecSQL("UPDATE crud_modules SET config = ? WHERE id = 5", json_encode($cfg));
}

// Module 6: Manage Role Modules
$res6 = $conn->SQLFetchRow("SELECT config FROM crud_modules WHERE id = 6");
if ($res6) {
    $cfg = json_decode($res6['config'], true);
    $cfg['fields']['role_id']['join_table'] = 'roles';
    $cfg['fields']['role_id']['join_key'] = 'id';
    $cfg['fields']['role_id']['join_display'] = 'role_name';
    $cfg['fields']['module_id']['join_table'] = 'crud_modules';
    $cfg['fields']['module_id']['join_key'] = 'id';
    $cfg['fields']['module_id']['join_display'] = 'module_name';
    $conn->ExecSQL("UPDATE crud_modules SET config = ? WHERE id = 6", json_encode($cfg));
}

echo "RBAC module configurations updated with table joins.\n";
