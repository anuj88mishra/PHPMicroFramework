<?php
require 'config.php';
require 'class/Conn.php';

$conn = new Conn();

// Create reports table
$sql1 = "CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_name VARCHAR(100) UNIQUE NOT NULL,
    report_query TEXT NOT NULL,
    config TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->ExecSQL($sql1);

// Create role_reports mapping
$sql2 = "CREATE TABLE IF NOT EXISTS role_reports (
    role_id INT NOT NULL,
    report_id INT NOT NULL,
    PRIMARY KEY (role_id, report_id)
)";
$conn->ExecSQL($sql2);

echo "Reports tables created successfully!";
