<?php
session_start();

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'blood_donation_db';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

function patientName($name) {
    $n = trim($name);
    return $n !== '' ? htmlspecialchars($n) : '<span style="color:var(--ink-soft);font-style:italic;">Not Disclosed</span>';
}

function isLoggedIn() {
    return isset($_SESSION['donor_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}
?>
