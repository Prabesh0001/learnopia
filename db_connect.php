<?php
// db_connect.php - Database connection for Learnopia

$host = 'localhost';
$dbname = 'learnopia';
$username = 'root';
$password = '';  // XAMPP default: empty password

// If you changed MySQL port to 3307 earlier, uncomment the next line:
// $host = 'localhost:3307';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set PDO to throw exceptions on errors
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Default fetch mode as associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>