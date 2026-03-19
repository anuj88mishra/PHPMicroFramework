<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();

function tryMigrate($conn, $table) {
    echo "Processing $table...\n";
    $res = $conn->ExecSQL("ALTER TABLE $table DROP PRIMARY KEY, ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
    if ($res === 0) {
        echo "Failed to add id column to $table. Error: " . ($_SESSION['FERROR'] ?? 'Unknown Error') . "\n";
        // Maybe it's already got an id?
        // Check columns
        $cols = $conn->getTableColumns($table);
        foreach ($cols as $c) {
            if ($c['Field'] == 'id') {
                echo "Column 'id' already exists in $table.\n";
                return;
            }
        }
    } else {
        echo "Successfully added id column to $table.\n";
    }
}

tryMigrate($conn, "role_menus");
tryMigrate($conn, "user_roles");
tryMigrate($conn, "role_modules");
tryMigrate($conn, "role_reports");
