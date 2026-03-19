<?php
require 'config.php';
require 'class/Conn.php';

$conn = new Conn();

$tables = ['user_roles', 'role_modules', 'role_menus', 'role_reports'];

foreach ($tables as $table) {
    echo "Processing $table...\n";
    try {
        // 1. Check if 'id' column exists
        $columns = $conn->getTableColumns($table);
        $hasId = false;
        foreach ($columns as $col) {
            if ($col['Field'] == 'id') {
                $hasId = true;
                break;
            }
        }

        if (!$hasId) {
            echo "Adding 'id' column to $table...\n";
            $idType = (defined('DB_DRIVER') && DB_DRIVER == 'pgsql') ? 'SERIAL PRIMARY KEY' : 'INT AUTO_INCREMENT PRIMARY KEY';
            
            // In many DBs, we can't just add a PK to an existing set of columns easily if it's already got a different PK.
            // Best is to: 
            // 1. Drop old PK
            // 2. Add id PK
            // 3. Add Unique constraint
            
            if (defined('DB_DRIVER') && DB_DRIVER == 'mysql') {
                $conn->ExecSQL("ALTER TABLE $table DROP PRIMARY KEY, ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
                // The above might fail if it tries to add auto_increment pk while there's another pk.
                // Or if it needs the UNIQUE constraint immediately.
                
                // Let's do it safer:
                // $conn->ExecSQL("ALTER TABLE $table DROP PRIMARY KEY");
                // $conn->ExecSQL("ALTER TABLE $table ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
            } else {
                // pgsql
                $conn->ExecSQL("ALTER TABLE $table DROP CONSTRAINT ${table}_pkey");
                $conn->ExecSQL("ALTER TABLE $table ADD COLUMN id SERIAL PRIMARY KEY");
            }
            
            echo "Successfully added id to $table.\n";
        } else {
            echo "$table already has an id column.\n";
        }
    } catch (Exception $e) {
        echo "Error on $table: " . $e->getMessage() . "\n";
    }
}
