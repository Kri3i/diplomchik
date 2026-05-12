<?php
include_once 'core.php';

$id = $_GET['id'];

$stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
$stmt->execute([$id]);
?>