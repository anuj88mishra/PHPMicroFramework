<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
print_r($conn->SQLCursor("DESCRIBE crud_modules"));
