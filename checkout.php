<?php
include_once 'core.php';

if (!isAuth()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$session_id = session_id();

// корзина
$stmt = $pdo->prepare("
    SELECT c.id AS cart_id,
           c.quantity AS qty,
           p.id AS product_id,
           p.name,
           p.price,
           pi.image_path
    FROM cart c
    JOIN products p ON p.id = c.product_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    WHERE (c.user_id = :uid OR c.session_id = :sid)
");
$stmt->execute(['uid' => $user_id, 'sid' => $session_id]);
$items = $stmt->fetchAll();

if (!$items) {
    header("Location: cart.php");
    exit;
}

$total = 0;
foreach ($items as $i) {
    $total += $i['qty'] * $i['price'];
}

$user = getUser();

// сохранённые карты
$cardsStmt = $pdo->prepare("
    SELECT id, card_brand, card_last4, expires_month, expires_year, is_primary
    FROM payment_methods
    WHERE user_id = :uid
    ORDER BY is_primary DESC, created_at DESC
");
$cardsStmt->execute(['uid' => $user_id]);
$savedCards = $cardsStmt->fetchAll();

$pageStyles = ['style-checkout.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
<section class="checkout-section">

<!-- ЛЕВАЯ ЧАСТЬ -->
<form class="checkout-form-wrap" onsubmit="event.preventDefault(); placeOrder();">

<h1 class="checkout-title">Оформление заказа</h1>
<hr class="checkout-divider">

<!-- 01 Контактные данные -->
<div class="checkout-block">
  <h2 class="block-title"><span class="block-num">01</span> Контактные данные</h2>

  <div class="checkout-form">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Имя</label>
        <input class="form-input" type="text" id="first-name" name="first_name"
               value="<?= esc($user['first_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Фамилия</label>
        <input class="form-input" type="text" id="last-name" name="last_name"
               value="<?= esc($user['last_name'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Телефон</label>
        <input class="form-input" type="tel" id="phone" name="phone" placeholder="+7 (___) ___-__-__">
      </div>
      <div class="form-group">
        <label class="form-label">E-mail</label>
        <input class="form-input" type="email" id="email" name="email"
               value="<?= esc($user['email'] ?? '') ?>">
      </div>
    </div>
  </div>
</div>

<hr class="checkout-divider">

<!-- 02 Доставка -->
<div class="checkout-block">
  <h2 class="block-title"><span class="block-num">02</span> Способ доставки</h2>

  <div class="delivery-options">
    <label class="delivery-option">
      <input type="radio" name="delivery" value="courier" checked onchange="updateDelivery(this)">
      <div class="delivery-box">
        <div class="delivery-info">
          <p class="delivery-name">Курьер</p>
          <p class="delivery-desc">Доставка до двери, 2–4 дня</p>
        </div>
        <p class="delivery-price">300 ₽</p>
      </div>
    </label>

    <label class="delivery-option">
      <input type="radio" name="delivery" value="pickup" onchange="updateDelivery(this)">
      <div class="delivery-box">
        <div class="delivery-info">
          <p class="delivery-name">Самовывоз</p>
          <p class="delivery-desc">г. Омск, ул. Ленина 10</p>
        </div>
        <p class="delivery-price delivery-free">Бесплатно</p>
      </div>
    </label>

    <label class="delivery-option">
      <input type="radio" name="delivery" value="post" onchange="updateDelivery(this)">
      <div class="delivery-box">
        <div class="delivery-info">
          <p class="delivery-name">Почта России</p>
          <p class="delivery-desc">До отделения, 5–14 дней</p>
        </div>
        <p class="delivery-price">250 ₽</p>
      </div>
    </label>
  </div>

  <div class="address-form" id="address-form">
    <div class="form-group">
      <label class="form-label">Город</label>
      <input class="form-input" type="text" id="city" name="city" placeholder="Омск">
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Улица</label>
        <input class="form-input" type="text" id="street" name="street" placeholder="ул. Ленина">
      </div>
      <div class="form-group">
        <label class="form-label">Дом / Квартира</label>
        <input class="form-input" type="text" id="house" name="house" placeholder="10 / 42">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Индекс</label>
      <input class="form-input" type="text" id="zip" name="zip" placeholder="644000" style="max-width:200px;">
    </div>
  </div>
</div>

<hr class="checkout-divider">

<!-- 03 Оплата -->
<div class="checkout-block">
  <h2 class="block-title"><span class="block-num">03</span> Способ оплаты</h2>

  <div class="payment-options">
    <label class="payment-option">
      <input type="radio" name="payment" value="card" checked>
      <div class="payment-box">💳 Банковская карта</div>
    </label>

    <label class="payment-option">
      <input type="radio" name="payment" value="cash">
      <div class="payment-box">💵 Наличными при получении</div>
    </label>

    <label class="payment-option">
      <input type="radio" name="payment" value="sbp">
      <div class="payment-box">⚡ СБП</div>
    </label>
  </div>

  <?php if ($savedCards): ?>
  <div class="saved-cards fade-block visible" id="saved-cards-block" style="display:block;">
    <label class="form-label">Сохранённые карты</label>
    <select class="form-input" id="saved-card" name="saved_card_id">
      <option value="">Не использовать сохранённую</option>
      <?php foreach ($savedCards as $card): ?>
      <option value="<?= $card['id'] ?>">
        <?= esc($card['card_brand']) ?> •••• <?= esc($card['card_last4']) ?>
        (<?= sprintf('%02d/%02d', $card['expires_month'], $card['expires_year']) ?>)
      </option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>

  <div class="payment-card-form fade-block visible" id="payment-card-form" style="display:block; margin-top:20px;">
    <div class="form-group">
      <label class="form-label">
        Номер карты
        <span id="card-brand" class="card-brand-label"></span>
      </label>
      <input class="form-input" type="text" id="card-number" name="card_number" placeholder="0000 0000 0000 0000">
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Месяц</label>
        <input class="form-input" type="text" id="card-month" name="expires_month" placeholder="MM">
      </div>
      <div class="form-group">
        <label class="form-label">Год</label>
        <input class="form-input" type="text" id="card-year" name="expires_year" placeholder="YY">
      </div>
    </div>

    <div class="form-group">
      <label class="form-checkbox">
        <input type="checkbox" id="save-card" name="save_card" checked>
        <span>Сохранить карту для следующих заказов</span>
      </label>
    </div>
  </div>
</div>

<hr class="checkout-divider">

<!-- 04 Комментарий -->
<div class="checkout-block">
  <h2 class="block-title"><span class="block-num">04</span> Комментарий к заказу</h2>
  <div class="form-group">
    <textarea class="form-textarea" id="comment" name="comment"
              placeholder="Пожелания по доставке, упаковке и т.д." rows="3"></textarea>
  </div>
</div>

<button class="btn-order" type="submit">Подтвердить заказ</button>

<p class="order-agreement">
  Нажимая кнопку, вы соглашаетесь с <a href="#">условиями обработки данных</a>
</p>

</form>

<!-- ПРАВАЯ ЧАСТЬ -->
<div class="checkout-summary">

  <h2 class="summary-title">Ваш заказ</h2>
  <hr class="checkout-divider">

  <div class="summary-items">
    <?php foreach ($items as $item): ?>
      <div class="summary-item">
        <div class="summary-item-img"
             style="background-image:url('<?= '/' . ltrim($item['image_path'], '/') ?>')"></div>

        <div class="summary-item-info">
          <p class="summary-item-name"><?= esc($item['name']) ?></p>
          <p class="summary-item-meta"><?= $item['qty'] ?> шт.</p>
        </div>

        <p class="summary-item-price">
          <?= number_format($item['price'] * $item['qty'], 0, '', ' ') ?> ₽
        </p>
      </div>
    <?php endforeach; ?>
  </div>

  <hr class="checkout-divider">

  <div class="summary-rows">
    <div class="summary-row">
      <span>Товары</span>
      <span><?= number_format($total, 0, '', ' ') ?> ₽</span>
    </div>
    <div class="summary-row">
      <span>Доставка</span>
      <span id="delivery-cost">300 ₽</span>
    </div>
  </div>

  <hr class="checkout-divider">

  <div class="summary-row summary-total">
    <span>Итого</span>
    <span id="final-total"><?= number_format($total + 300, 0, '', ' ') ?> ₽</span>
  </div>

</div>

</section>
</main>

<!-- Попап -->
<div class="order-success" id="order-success">
  <div class="order-success-box">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
      <circle cx="12" cy="12" r="10"/><polyline points="9,12 11,14 15,10"/>
    </svg>
    <h2 class="success-title">Заказ оформлен!</h2>
    <p class="success-text">
      Мы отправили подтверждение на вашу почту.<br>
      Номер заказа: <strong>#00000</strong>
    </p>
    <a class="btn-success" href="catalog.php">Продолжить покупки</a>
  </div>
</div>

<script>
/* -----------------------------
   1. Стоимость доставки
----------------------------- */
const deliveryCosts = { courier: 300, pickup: 0, post: 250 };
let baseTotal = <?= (int)$total ?>;

function updateDelivery(radio) {
  const cost = deliveryCosts[radio.value];
  document.getElementById('delivery-cost').textContent =
      cost === 0 ? 'Бесплатно' : cost + ' ₽';

  document.getElementById('final-total').textContent =
      (baseTotal + cost).toLocaleString('ru-RU') + ' ₽';

  document.getElementById('address-form').style.display =
      radio.value === 'pickup' ? 'none' : 'flex';
}

/* -----------------------------
   2. Маска телефона
----------------------------- */
document.getElementById("phone").addEventListener("input", function() {
  let x = this.value.replace(/\D/g, "").substring(0, 11);
  let f = "+7 (";
  if (x.length > 1) f += x.substring(1, 4);
  if (x.length >= 4) f += ") " + x.substring(4, 7);
  if (x.length >= 7) f += "-" + x.substring(7, 9);
  if (x.length >= 9) f += "-" + x.substring(9, 11);
  this.value = f;
});

/* -----------------------------
   3. Маска карты + автодетект бренда
----------------------------- */
const cardNumberInput = document.getElementById("card-number");
const cardBrandLabel = document.getElementById("card-brand");

function detectBrand(num) {
  num = num.replace(/\s/g, "");

  if (/^4/.test(num)) return "Visa";
  if (/^5[1-5]/.test(num)) return "MasterCard";
  if (/^220[0-4]/.test(num)) return "МИР";

  return "";
}

cardNumberInput.addEventListener("input", function() {
  let v = this.value.replace(/\D/g, "").substring(0, 16);
  this.value = v.replace(/(.{4})/g, "$1 ").trim();

  const brand = detectBrand(v);
  cardBrandLabel.textContent = brand ? brand : "";
});

/* -----------------------------
   4. Переключение способов оплаты
----------------------------- */
const paymentRadios = document.querySelectorAll('input[name="payment"]');
const cardForm = document.getElementById('payment-card-form');
const savedCardsBlock = document.getElementById('saved-cards-block');
const savedCardSelect = document.getElementById('saved-card');

function updatePaymentVisibility() {
  const selected = document.querySelector('input[name="payment"]:checked').value;

  if (selected === 'card') {
    if (savedCardsBlock) {
      savedCardsBlock.style.display = 'block';
      requestAnimationFrame(() => savedCardsBlock.classList.add('visible'));
    }

    cardForm.style.display = 'block';
    requestAnimationFrame(() => cardForm.classList.add('visible'));

  } else {
    if (savedCardsBlock) {
      savedCardsBlock.classList.remove('visible');
      setTimeout(() => savedCardsBlock.style.display = 'none', 200);
    }

    cardForm.classList.remove('visible');
    setTimeout(() => cardForm.style.display = 'none', 200);
  }
}

paymentRadios.forEach(r => r.addEventListener('change', updatePaymentVisibility));
updatePaymentVisibility();

/* -----------------------------
   5. Выбор сохранённой карты
----------------------------- */
if (savedCardSelect) {
  savedCardSelect.addEventListener('change', function() {
    const useSaved = this.value !== "";

    cardNumberInput.disabled = useSaved;
    document.getElementById('card-month').disabled = useSaved;
    document.getElementById('card-year').disabled = useSaved;
    document.getElementById('save-card').disabled = useSaved;
  });
}

/* -----------------------------
   6. Убираем ошибку при вводе
----------------------------- */
document.querySelectorAll('.form-input, .form-textarea').forEach(inp => {
  inp.addEventListener('input', function() {
    this.classList.remove('input-error');
  });
});

/* -----------------------------
   7. Отправка заказа
----------------------------- */
function placeOrder() {
  const required = ['first-name', 'last-name', 'phone', 'email'];
  const delivery = document.querySelector('input[name="delivery"]:checked').value;

  if (delivery !== 'pickup') {
    required.push('city', 'street', 'house');
  }

  let valid = true;
  required.forEach(id => {
    const el = document.getElementById(id);
    if (!el || !el.value.trim()) {
      el.classList.add('input-error');
      valid = false;
    }
  });

  if (!valid) {
    const first = document.querySelector('.input-error');
    if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  const data = new FormData();

  data.append('first_name', document.getElementById('first-name').value);
  data.append('last_name', document.getElementById('last-name').value);
  data.append('phone', document.getElementById('phone').value);
  data.append('email', document.getElementById('email').value);
  data.append('delivery', delivery);

  if (delivery !== 'pickup') {
    data.append('city', document.getElementById('city').value);
    data.append('street', document.getElementById('street').value);
    data.append('house', document.getElementById('house').value);
    data.append('zip', document.getElementById('zip').value);
  }

  const payment = document.querySelector('input[name="payment"]:checked').value;
  data.append('payment', payment);

  // карта
  if (payment === 'card') {
    const savedId = savedCardSelect ? savedCardSelect.value : "";

    if (savedId) {
      data.append('saved_card_id', savedId);
    } else {
      const rawNum = cardNumberInput.value.replace(/\D/g, "");

      // Валидация: номер карты должен быть 16 цифр
      if (rawNum.length < 16) {
        cardNumberInput.classList.add('input-error');
        cardNumberInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      const expMonth = document.getElementById('card-month').value.trim();
      const expYear  = document.getElementById('card-year').value.trim();

      if (!expMonth || !expYear) {
        if (!expMonth) document.getElementById('card-month').classList.add('input-error');
        if (!expYear)  document.getElementById('card-year').classList.add('input-error');
        document.getElementById('card-month').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      const brand = detectBrand(rawNum);
      const last4 = rawNum.slice(-4);

      data.append('card_brand', brand || 'Unknown');
      data.append('card_last4', last4);
      data.append('expires_month', expMonth);
      data.append('expires_year', expYear);
      data.append('save_card', document.getElementById('save-card').checked ? '1' : '0');
    }
  }

  data.append('comment', document.getElementById('comment').value);

  // отправка
  fetch('order_create.php', {
    method: 'POST',
    body: data
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      document.querySelector('#order-success strong').textContent = '#' + res.order_id;
      document.getElementById('order-success').classList.add('active');
    } else {
      alert(res.error || 'Ошибка оформления заказа');
    }
  })
  .catch(() => alert('Ошибка сети'));
}
</script>

<?php include_once 'footer.php'; ?>