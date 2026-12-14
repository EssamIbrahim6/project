<?php
// config/db.php - PDO connection for real_estate_db
date_default_timezone_set('Africa/Cairo');

$host = '127.0.0.1';
$port = '3307';
$dbname = 'real_estate_db';
$charset = 'utf8mb4';
$username = 'root';
$password = '';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection error.');
}
