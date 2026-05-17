<?php
// db.php - Database connection using MySQLi

$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP password
$dbname = 'agimat_db';

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed. Did you create 'agimat_db' in XAMPP? Error: " . $conn->connect_error);
}
?>