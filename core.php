<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO(
        "mysql:host=127.0.1.27;port=3306;dbname=diplom;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных");
}

function isAuth() {
    return isset($_SESSION['user_id']);
}

function getUser() {
    global $pdo;
    if (!isAuth()) return null;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function esc($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function pluralize($n) {
    $n = abs((int)$n);

    if ($n % 10 === 1 && $n % 100 !== 11) {
        return 'товар';
    }
    if (in_array($n % 10, [2,3,4]) && !in_array($n % 100, [12,13,14])) {
        return 'товара';
    }
    return 'товаров';
}

function getProducts() {
    global $pdo;
    return $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
}

function getProduct($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}


