<?php
include_once 'core.php';

if (!isset($_GET['id'])) {
    exit("no id");
}

$product_id = (int)$_GET['id'];

// Определяем идентификатор корзины
$user_id = isAuth() ? $_SESSION['user_id'] : null;
$session_id = session_id();

// Проверяем, есть ли уже такой товар в корзине
$stmt = $pdo->prepare("
    SELECT id, quantity 
    FROM cart 
    WHERE product_id = :pid 
      AND (
            (user_id = :uid AND :uid IS NOT NULL)
            OR 
            (session_id = :sid AND :uid IS NULL)
          )
    LIMIT 1
");
$stmt->execute([
    'pid' => $product_id,
    'uid' => $user_id,
    'sid' => $session_id
]);

$existing = $stmt->fetch();

// Если товар уже есть → увеличиваем количество
if ($existing) {

    $stmt = $pdo->prepare("
        UPDATE cart 
        SET quantity = quantity + 1, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$existing['id']]);

    exit("updated");
}

// Если товара нет → добавляем новую запись
$stmt = $pdo->prepare("
    INSERT INTO cart (user_id, session_id, product_id, quantity, created_at, updated_at)
    VALUES (:uid, :sid, :pid, 1, NOW(), NOW())
");
$stmt->execute([
    'uid' => $user_id,
    'sid' => $session_id,
    'pid' => $product_id
]);

echo "added";
?>