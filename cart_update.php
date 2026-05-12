<?php
include_once 'core.php';

$id = $_GET['id'];
$delta = (int)$_GET['delta'];

$stmt = $pdo->prepare("
    UPDATE cart 
    SET quantity = GREATEST(1, quantity + ?) 
    WHERE id = ?
");
$stmt->execute([$delta, $id]);
?>