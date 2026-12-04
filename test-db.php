<?php
require 'config.php';
$count = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
echo "Connected! Subjects in database: $count"; 