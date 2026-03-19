<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
$res = $conn->SQLFetchRow("SELECT config FROM crud_modules WHERE id = 5");
print_r(json_decode($res['config'], true));
