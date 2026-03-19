<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
print_r($conn->SQLCursor("SELECT id, module_name, table_name FROM crud_modules"));
