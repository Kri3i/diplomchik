<?php
include_once 'core.php';

if (!isAuth()) {
    header("Location: login.php");
    exit;
}

$user = getUser();

// Получаем данные формы
$first_name  = trim($_POST['first_name']);
$last_name   = trim($_POST['last_name']);
$display_name = trim($_POST['display_name']);
$email       = trim($_POST['email']);

$current_password = $_POST['current_password'] ?? "";
$new_password     = $_POST['new_password'] ?? "";
$repeat_password  = $_POST['repeat_password'] ?? "";

// Проверка email на уникальность
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->execute([$email, $user['id']]);

if ($stmt->fetch()) {
    die("Email уже используется другим пользователем");
}

// Если пользователь хочет сменить пароль
if ($current_password || $new_password || $repeat_password) {

    // Проверяем текущий пароль
    if (!password_verify($current_password, $user['password_hash'])) {
        die("Неверный текущий пароль");
    }

    // Проверяем совпадение нового пароля
    if ($new_password !== $repeat_password) {
        die("Новые пароли не совпадают");
    }

    // Хешируем новый пароль
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

    // Обновляем пароль
    $stmt = $pdo->prepare("
        UPDATE users
        SET password_hash = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$new_hash, $user['id']]);
}

// Обновляем личные данные
$stmt = $pdo->prepare("
    UPDATE users
    SET first_name = ?, last_name = ?, display_name = ?, email = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([$first_name, $last_name, $display_name, $email, $user['id']]);

header("Location: profile.php?saved=1");
exit;
?>