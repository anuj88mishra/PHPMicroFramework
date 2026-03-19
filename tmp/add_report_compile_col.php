<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
$conn->ExecSQL("ALTER TABLE reports ADD COLUMN is_compiled TINYINT DEFAULT 0 AFTER config");
echo "Column added.";
