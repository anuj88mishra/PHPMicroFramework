<?php
require 'config.php';
require 'class/Conn.php';
$conn = new Conn();
$conn->ExecSQL("ALTER TABLE crud_modules ADD COLUMN default_where TEXT AFTER table_name");
$conn->ExecSQL("ALTER TABLE crud_modules ADD COLUMN default_sort TEXT AFTER default_where");
echo "Columns added.";
