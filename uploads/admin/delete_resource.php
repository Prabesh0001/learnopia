<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$resource_id = $_GET['id'];

// Fetch to get thumbnail path
$stmt = $pdo->prepare("SELECT thumbnail FROM resources WHERE resource_id = ?");
$stmt->execute([$resource_id]);
$resource = $stmt->fetch();

if ($resource) {
    // Delete thumbnail file if exists
    if ($resource['thumbnail'] && file_exists('../' . $resource['thumbnail'])) {
        unlink('../' . $resource['thumbnail']);
    }

    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM resources WHERE resource_id = ?");
    $stmt->execute([$resource_id]);
}

header("Location: dashboard.php?deleted=1");
exit();
?>