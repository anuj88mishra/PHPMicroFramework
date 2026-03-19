<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
print_r($conn->getTableColumns('crud_modules'));
