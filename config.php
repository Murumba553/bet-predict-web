<?php
// Localhost (XAMPP) Database Connection
$host = 'localhost';
$db   = 'betwins';      // Your database name (create it in phpMyAdmin)
$user = 'root';         // Default XAMPP username
$pass = '';             // Default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>