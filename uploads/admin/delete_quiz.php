<?php
session_start();
require '../db_connect.php';
if ($_SESSION['role'] !== 'admin' || !isset($_GET['id'])) header("Location: dashboard.php");

$id = $_GET['id'];
$pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$id]);
$pdo->prepare("DELETE FROM quizzes WHERE quiz_id = ?")->execute([$id]);

header("Location: manage_quizzes.php");
exit();
?>