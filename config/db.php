<?php
// Database settings - XAMPP defaults (user "root", empty password)
define('DB_HOST', 'localhost');
define('DB_NAME', 'food_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Keep PHP and MySQL on the same clock (used for reports, reset links, order times)
date_default_timezone_set('Asia/Kolkata');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Is MySQL running in XAMPP and is database.sql imported?');
}
