<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '127.0.0.1'; 
$port = '3307';      
$db   = 'halisaha_db';
$user = 'root';
$pass = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     echo "Bağlantı kurulamadı. Hata: " . $e->getMessage();
     exit;
}
?>