<?php
include_once 'core.php';

// Определяем идентификатор корзины
$user_id = isAuth() ? $_SESSION['user_id'] : null;
$session_id = session_id();

// Загружаем товары корзины
$stmt = $pdo->prepare("
    SELECT 
        c.id AS cart_id,
        c.quantity AS qty,
        p.id AS product_id,
        p.name,
        p.price,
        pi.image_path
    FROM cart c
    JOIN products p ON p.id = c.product_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    WHERE 
        (c.user_id = :uid AND :uid IS NOT NULL)
        OR 
        (c.session_id = :sid AND :uid IS NULL)
");
$stmt->execute([
    'uid' => $user_id,
    'sid' => $session_id
]);

$items = $stmt->fetchAll();

$pageStyles = ['style-cart.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="cart-section">

    <div class="cart-items">

      <h1 class="cart-title">Корзина</h1>
      <hr class="cart-divider">

      <?php if (empty($items)): ?>

        <div class="cart-empty">
          <p class="cart-empty-text">Корзина пуста</p>
          <a class="btn-continue" href="catalog.php">Перейти в каталог</a>
        </div>

      <?php else: ?>

        <?php foreach ($items as $item): ?>
          <div class="cart-item" id="item-<?= $item['cart_id'] ?>">

            <div class="cart-item-img"
                 style="background-image:url('<?= '/' . ltrim($item['image_path'], '/') ?>')">
            </div>

            <div class="cart-item-info">
              <p class="cart-item-name"><?= esc($item['name']) ?></p>
            </div>

            <div class="cart-item-qty">
              <button class="qty-btn" onclick="changeQty(<?= $item['cart_id'] ?>, -1)">−</button>
              <span class="qty-val" id="qty-<?= $item['cart_id'] ?>"><?= $item['qty'] ?></span>
              <button class="qty-btn" onclick="changeQty(<?= $item['cart_id'] ?>, 1)">+</button>
            </div>

            <p class="cart-item-price" id="price-<?= $item['cart_id'] ?>">
              <?= number_format($item['price'] * $item['qty'], 0, '', ' ') ?> ₽
            </p>

            <button class="cart-item-remove" onclick="removeItem(<?= $item['cart_id'] ?>)" title="Удалить">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6" y1="6" x2="18" y2="18"/>
              </svg>
            </button>

          </div>

          <hr class="cart-divider">
        <?php endforeach; ?>

      <?php endif; ?>

    </div>

    <!-- ПРАВАЯ ЧАСТЬ -->
    <div class="cart-summary">

      <h2 class="summary-title">Итого</h2>
      <hr class="cart-divider">

      <?php
        $total_count = 0;
        $total_price = 0;

        foreach ($items as $i) {
          $total_count += $i['qty'];
          $total_price += $i['qty'] * $i['price'];
        }
      ?>

      <div class="summary-rows">
        <div class="summary-row">
          <span>Товары (<?= $total_count ?>)</span>
          <span id="total-price"><?= number_format($total_price, 0, '', ' ') ?> ₽</span>
        </div>
        <div class="summary-row">
          <span>Доставка</span>
          <span class="summary-free">Бесплатно</span>
        </div>
      </div>

      <hr class="cart-divider">

      <div class="promo-wrap">
        <input class="promo-input" type="text" placeholder="Промокод" id="promo-input">
        <button class="btn-promo" onclick="applyPromo()">Применить</button>
      </div>
      <p class="promo-msg" id="promo-msg"></p>

      <hr class="cart-divider">

      <div class="summary-row summary-total">
        <span>К оплате</span>
        <span id="final-price"><?= number_format($total_price, 0, '', ' ') ?> ₽</span>
      </div>

      <button class="btn-checkout" onclick="window.location='checkout.php'">Оформить заказ</button>

      <a class="btn-back" href="catalog.php">← Продолжить покупки</a>

    </div>

  </section>
</main>

<?php include_once 'footer.php'; ?>

<script>
function changeQty(id, delta) {
  fetch("/cart_update.php?id=" + id + "&delta=" + delta)
    .then(() => location.reload());
}

function removeItem(id) {
  fetch("/cart_remove.php?id=" + id)
    .then(() => location.reload());
}

function applyPromo() {
  document.getElementById('promo-msg').textContent = "Промокод недействителен";
}
</script>
