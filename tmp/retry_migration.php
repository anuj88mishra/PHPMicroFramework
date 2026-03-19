<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
try {
    echo "Dropping PK from role_menus...\n";
    $conn->ExecSQL("ALTER TABLE role_menus DROP PRIMARY KEY");
    echo "Adding id to role_menus...\n";
    $conn->ExecSQL("ALTER TABLE role_menus ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
    echo "Success!\n";
} catch (Exception $e) {
    echo "Failed: " . $e->getMessage() . "\n";
}
try {
    echo "Dropping PK from user_roles...\n";
    $conn->ExecSQL("ALTER TABLE user_roles DROP PRIMARY KEY");
    echo "Adding id to user_roles...\n";
    $conn->ExecSQL("ALTER TABLE user_roles ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
    echo "Success!\n";
} catch (Exception $e) {
    echo "Failed: " . $e->getMessage() . "\n";
}
try {
    echo "Dropping PK from role_modules...\n";
    $conn->ExecSQL("ALTER TABLE role_modules DROP PRIMARY KEY");
    echo "Adding id to role_modules...\n";
    $conn->ExecSQL("ALTER TABLE role_modules ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
    echo "Success!\n";
} catch (Exception $e) {
    echo "Failed: " . $e->getMessage() . "\n";
}
try {
    echo "Dropping PK from role_reports...\n";
    $conn->ExecSQL("ALTER TABLE role_reports DROP PRIMARY KEY");
    echo "Adding id to role_reports...\n";
    $conn->ExecSQL("ALTER TABLE role_reports ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
    echo "Success!\n";
} catch (Exception $e) {
    echo "Failed: " . $e->getMessage() . "\n";
}
