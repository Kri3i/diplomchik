<?php
include_once "header.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Получаем данные формы
$first_name = trim($_POST["first_name"] ?? "");
$last_name  = trim($_POST["last_name"] ?? "");
$phone      = trim($_POST["phone"] ?? "");
$email      = trim($_POST["email"] ?? "");

$delivery   = $_POST["delivery"] ?? "courier";
$city       = trim($_POST["city"] ?? "");
$street     = trim($_POST["street"] ?? "");
$house      = trim($_POST["house"] ?? "");
$zip        = trim($_POST["zip"] ?? "");

$payment    = $_POST["payment"] ?? "card";
$comment    = trim($_POST["comment"] ?? "");

// Сохранённая карта
$saved_card = $_POST["saved_card"] ?? "";

// Новая карта
$card_number = preg_replace("/\D/", "", $_POST["card_number"] ?? "");
$card_month  = trim($_POST["card_month"] ?? "");
$card_year   = trim($_POST["card_year"] ?? "");
$save_card   = isset($_POST["save_card"]);

// Корзина
$cart = $_SESSION["cart"] ?? [];

if (empty($cart)) {
    header("Location: cart.php");
    exit;
}

// Считаем итог
$total = 0;
foreach ($cart as $id => $qty) {
    $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $price = $stmt->fetchColumn();
    $total += $price * $qty;
}

// Стоимость доставки
$delivery_cost = match ($delivery) {
    "courier" => 300,
    "pickup"  => 0,
    "post"    => 250,
    default   => 300
};

$final_total = $total + $delivery_cost;

// Формируем адрес
$full_address = "$city, $street, $house, $zip";

// Создаём заказ
$stmt = $pdo->prepare("
    INSERT INTO orders (user_id, total, address, payment_method, delivery_method, comment, status, created_at)
    VALUES (:uid, :total, :addr, :pay, :del, :comment, 'new', NOW())
");

$stmt->execute([
    "uid"     => $user_id,
    "total"   => $final_total,
    "addr"    => $full_address,
    "pay"     => $payment,
    "del"     => $delivery,
    "comment" => $comment
]);

$order_id = $pdo->lastInsertId();

// Записываем товары
foreach ($cart as $product_id => $qty) {

    $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $price = $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, price, quantity)
        VALUES (:oid, :pid, :price, :qty)
    ");

    $stmt->execute([
        "oid"   => $order_id,
        "pid"   => $product_id,
        "price" => $price,
        "qty"   => $qty
    ]);
}

// Сохранение карты (если нужно)
if ($payment === "card" && empty($saved_card) && $save_card && strlen($card_number) >= 12) {

    $brand = "Card";
    if (str_starts_with($card_number, "4")) $brand = "Visa";
    if (str_starts_with($card_number, "5")) $brand = "Mastercard";

    $stmt = $pdo->prepare("
        INSERT INTO saved_cards (user_id, card_brand, card_last4, expires_month, expires_year)
        VALUES (:uid, :brand, :last4, :m, :y)
    ");

    $stmt->execute([
        "uid"   => $user_id,
        "brand" => $brand,
        "last4" => substr($card_number, -4),
        "m"     => (int)$card_month,
        "y"     => (int)$card_year
    ]);
}

// Очищаем корзину
unset($_SESSION["cart"]);
?>

<main>
  <div class="order-success" style="display:flex;">
    <div class="order-success-box">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
        <circle cx="12" cy="12" r="10"/><polyline points="9,12 11,14 15,10"/>
      </svg>
      <h2 class="success-title">Заказ оформлен!</h2>
      <p class="success-text">
        Мы отправили подтверждение на вашу почту.<br>
        Номер заказа: <strong>#<?= $order_id ?></strong>
      </p>
      <a class="btn-success" href="catalog.php">Продолжить покупки</a>
    </div>
  </div>
</main>

<?php include_once "footer.php"; ?>
