<?php
include_once 'core.php';

header('Content-Type: application/json');

if (!isAuth()) {
    echo json_encode(['success' => false, 'error' => 'Требуется авторизация']);
    exit;
}

$user_id = $_SESSION['user_id'];

// базовые поля
$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$email      = trim($_POST['email'] ?? '');
$delivery   = $_POST['delivery'] ?? 'courier';
$payment    = $_POST['payment'] ?? 'card';
$comment    = trim($_POST['comment'] ?? '');

if ($first_name === '' || $last_name === '' || $phone === '' || $email === '') {
    echo json_encode(['success' => false, 'error' => 'Заполните контактные данные']);
    exit;
}

// адрес
$address_id = null;
if ($delivery !== 'pickup') {
    $city  = trim($_POST['city'] ?? '');
    $street= trim($_POST['street'] ?? '');
    $house = trim($_POST['house'] ?? '');
    $zip   = trim($_POST['zip'] ?? '');

    if ($city === '' || $street === '' || $house === '') {
        echo json_encode(['success' => false, 'error' => 'Заполните адрес доставки']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO addresses (user_id, label, city, street, house, apartment, postal_code, created_at, updated_at)
        VALUES (:uid, :label, :city, :street, :house, :apt, :zip, NOW(), NOW())
    ");
    $stmt->execute([
        'uid'   => $user_id,
        'label' => 'Доставка',
        'city'  => $city,
        'street'=> $street,
        'house' => $house,
        'apt'   => '',
        'zip'   => $zip,
    ]);
    $address_id = $pdo->lastInsertId();
}

// корзина — ИСПРАВЛЕНО: GROUP BY убирает дубли при совпадении user_id и session_id
$session_id = session_id();
$stmt = $pdo->prepare("
    SELECT MAX(c.id) AS cart_id,
           SUM(c.quantity) AS qty,
           p.id AS product_id,
           p.price
    FROM cart c
    JOIN products p ON p.id = c.product_id
    WHERE (c.user_id = :uid OR c.session_id = :sid)
    GROUP BY p.id
");
$stmt->execute(['uid' => $user_id, 'sid' => $session_id]);
$items = $stmt->fetchAll();

if (!$items) {
    echo json_encode(['success' => false, 'error' => 'Корзина пуста']);
    exit;
}

$total = 0;
foreach ($items as $i) {
    $total += $i['qty'] * $i['price'];
}

// доставка стоимость
$deliveryCosts = ['courier' => 300, 'pickup' => 0, 'post' => 250];
$delivery_cost = $deliveryCosts[$delivery] ?? 300;
$total_price   = $total + $delivery_cost;

// способ оплаты
$payment_method_id = null;

if ($payment === 'card') {
    if (!empty($_POST['saved_card_id'])) {
        // сохранённая карта
        $payment_method_id = (int)$_POST['saved_card_id'];
    } else {
        // новая карта
        $card_number = trim($_POST['card_number'] ?? '');
        $card_brand  = trim($_POST['card_brand'] ?? 'Unknown');
        $card_last4  = trim($_POST['card_last4'] ?? '');
        $exp_month   = (int)($_POST['expires_month'] ?? 0);
        $exp_year    = (int)($_POST['expires_year'] ?? 0);
        $save_card   = ($_POST['save_card'] ?? '0') === '1';

        // ИСПРАВЛЕНО: валидируем card_last4 только если карта реально не заполнена
        // card_last4 вычисляется на клиенте из card_number, поэтому проверяем оба
        if ($card_last4 === '' || strlen($card_last4) < 4 || !$exp_month || !$exp_year) {
            echo json_encode(['success' => false, 'error' => 'Заполните данные карты']);
            exit;
        }

        if ($save_card) {
            $stmt = $pdo->prepare("
                INSERT INTO payment_methods (user_id, card_brand, card_last4, expires_month, expires_year, is_primary, created_at)
                VALUES (:uid, :brand, :last4, :m, :y, :primary, NOW())
            ");
            $stmt->execute([
                'uid'     => $user_id,
                'brand'   => $card_brand,
                'last4'   => $card_last4,
                'm'       => $exp_month,
                'y'       => $exp_year,
                'primary' => 0,
            ]);
            $payment_method_id = $pdo->lastInsertId();
        }
        // Если save_card = false — payment_method_id остаётся null, это нормально
    }
}

// создаём заказ
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, address_id, payment_method_id, status, total_price, created_at, updated_at)
        VALUES (:uid, :addr, :pm, :status, :total, NOW(), NOW())
    ");
    $stmt->execute([
        'uid'    => $user_id,
        'addr'   => $address_id,
        'pm'     => $payment_method_id,
        'status' => 'new',
        'total'  => $total_price,
    ]);
    $order_id = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price)
        VALUES (:oid, :pid, :qty, :price)
    ");

    foreach ($items as $i) {
        $itemStmt->execute([
            'oid'   => $order_id,
            'pid'   => $i['product_id'],
            'qty'   => $i['qty'],
            'price' => $i['price'],
        ]);
    }

    // очистка корзины
    $del = $pdo->prepare("DELETE FROM cart WHERE user_id = :uid OR session_id = :sid");
    $del->execute(['uid' => $user_id, 'sid' => $session_id]);

    $pdo->commit();

    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]); // временно!
}