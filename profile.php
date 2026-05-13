<?php
include_once 'core.php';

if (!isAuth()) {
    header("Location: login.php");
    exit;
}

$user    = getUser();
$user_id = $_SESSION['user_id'];

// Заказы
$ordersStmt = $pdo->prepare("
    SELECT o.id, o.total_price, o.status, o.created_at,
           COUNT(oi.id) AS items_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$ordersStmt->execute([$user_id]);
$orders = $ordersStmt->fetchAll();

// Товары каждого заказа
$orderItems = [];
foreach ($orders as $o) {
    $s = $pdo->prepare("
        SELECT oi.quantity, oi.price, p.name, pi.image_path
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
        WHERE oi.order_id = ?
    ");
    $s->execute([$o['id']]);
    $orderItems[$o['id']] = $s->fetchAll();
}

// Способы оплаты
$cardsStmt = $pdo->prepare("SELECT * FROM payment_methods WHERE user_id = ? ORDER BY is_primary DESC, created_at DESC");
$cardsStmt->execute([$user_id]);
$cards = $cardsStmt->fetchAll();

// Адреса
$addrStmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY created_at DESC");
$addrStmt->execute([$user_id]);
$addresses = $addrStmt->fetchAll();

// Статусы
$statusLabels = [
    'new'        => ['label' => 'Новый',       'class' => 'status-new'],
    'pending'    => ['label' => 'Ожидает',      'class' => 'status-new'],
    'processing' => ['label' => 'В обработке',  'class' => 'status-process'],
    'shipped'    => ['label' => 'В пути',       'class' => 'status-process'],
    'delivered'  => ['label' => 'Доставлен',    'class' => 'status-done'],
    'cancelled'  => ['label' => 'Отменён',      'class' => 'status-cancel'],
];

// AJAX: удалить карту
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_card') {
    header('Content-Type: application/json');
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM payment_methods WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    echo json_encode(['success' => true]);
    exit;
}

// AJAX: удалить адрес
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_address') {
    header('Content-Type: application/json');
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    echo json_encode(['success' => true]);
    exit;
}

$saved = isset($_GET['saved']);

$pageStyles = ['style-profile.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="profile-section">

    <!-- САЙДБАР -->
    <aside class="profile-sidebar">
      <button class="sidebar-link active" onclick="switchTab('personal', this)">Личные данные</button>
      <button class="sidebar-link" onclick="switchTab('orders', this)">
        Заказы <?php if (count($orders)): ?><span class="sidebar-count"><?= count($orders) ?></span><?php endif; ?>
      </button>
      <button class="sidebar-link" onclick="switchTab('payment', this)">Способы оплаты</button>
      <button class="sidebar-link" onclick="switchTab('address', this)">Адреса</button>
      <button class="sidebar-logout" onclick="logout()">Выйти</button>
    </aside>

    <div class="profile-content">

      <!-- ЛИЧНЫЕ ДАННЫЕ -->
      <div class="tab-panel active" id="tab-personal">
        <?php if ($saved): ?>
          <div class="profile-notice profile-notice-ok">Данные сохранены</div>
        <?php endif; ?>
        <form class="profile-form" method="POST" action="profile_save.php">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Имя</label>
              <input class="form-input" type="text" name="first_name" value="<?= esc($user['first_name']) ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Фамилия</label>
              <input class="form-input" type="text" name="last_name" value="<?= esc($user['last_name']) ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Отображаемое имя</label>
            <input class="form-input" type="text" name="display_name" value="<?= esc($user['display_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input class="form-input" type="email" name="email" value="<?= esc($user['email']) ?>">
          </div>
          <hr class="form-divider">
          <p class="form-section-title">Смена пароля</p>
          <div class="form-group">
            <label class="form-label">Действующий пароль</label>
            <div class="input-wrap">
              <input class="form-input" type="password" name="current_password" id="cur-pass" placeholder="••••••••">
              <button class="input-toggle" type="button" onclick="togglePass('cur-pass')">👁</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Новый пароль</label>
            <div class="input-wrap">
              <input class="form-input" type="password" name="new_password" id="new-pass" placeholder="Минимум 6 символов">
              <button class="input-toggle" type="button" onclick="togglePass('new-pass')">👁</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Подтвердите новый пароль</label>
            <div class="input-wrap">
              <input class="form-input" type="password" name="repeat_password" id="rep-pass" placeholder="••••••••">
              <button class="input-toggle" type="button" onclick="togglePass('rep-pass')">👁</button>
            </div>
          </div>
          <button class="btn-save" type="submit">Сохранить</button>
        </form>
      </div>

      <!-- ЗАКАЗЫ -->
      <div class="tab-panel" id="tab-orders">
        <?php if (empty($orders)): ?>
          <div class="profile-empty">
            <p class="profile-empty-text">У вас пока нет заказов</p>
            <a href="catalog.php" class="btn-save" style="text-decoration:none;text-align:center">Перейти в каталог</a>
          </div>
        <?php else: ?>
          <div class="orders-list">
            <?php foreach ($orders as $o):
              $sl = $statusLabels[$o['status']] ?? ['label' => $o['status'], 'class' => 'status-new'];
              $its = $orderItems[$o['id']] ?? [];
            ?>
            <div class="order-card">
              <div class="order-header">
                <div>
                  <span class="order-num">Заказ #<?= $o['id'] ?></span>
                  <span class="order-date"><?= date('d.m.Y, H:i', strtotime($o['created_at'])) ?></span>
                </div>
                <span class="order-status <?= $sl['class'] ?>"><?= $sl['label'] ?></span>
              </div>
              <div class="order-items">
                <?php foreach ($its as $item): ?>
                <div class="order-item">
                  <div class="order-item-img" style="<?= $item['image_path'] ? 'background-image:url(' . esc($item['image_path']) . ');background-size:cover;background-position:center;' : '' ?>"></div>
                  <div class="order-item-info">
                    <p class="order-item-name"><?= esc($item['name']) ?></p>
                    <p class="order-item-meta"><?= $item['quantity'] ?> шт.</p>
                  </div>
                  <p class="order-item-price"><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽</p>
                </div>
                <?php endforeach; ?>
              </div>
              <div class="order-footer">
                <span class="order-total">Итого: <?= number_format($o['total_price'], 0, '', ' ') ?> ₽</span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- СПОСОБЫ ОПЛАТЫ -->
      <div class="tab-panel" id="tab-payment">
        <?php if (empty($cards)): ?>
          <div class="profile-empty">
            <p class="profile-empty-text">Нет сохранённых карт</p>
            <p class="profile-empty-hint">Карты сохраняются при оформлении заказа</p>
          </div>
        <?php else: ?>
          <div class="payment-list">
            <?php foreach ($cards as $card): ?>
            <div class="payment-card" id="card-<?= $card['id'] ?>">
              <div class="payment-icon">💳</div>
              <div class="payment-info">
                <p class="payment-name"><?= esc($card['card_brand']) ?> •••• <?= esc($card['card_last4']) ?></p>
                <p class="payment-exp">Действует до: <?= sprintf('%02d/%02d', $card['expires_month'], $card['expires_year']) ?></p>
              </div>
              <?php if ($card['is_primary']): ?><span class="payment-badge">Основная</span><?php endif; ?>
              <button class="payment-remove" onclick="deleteCard(<?= $card['id'] ?>)">Удалить</button>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <p class="profile-hint">Карты сохраняются при оформлении заказа, если отмечен чекбокс «Сохранить карту».</p>
      </div>

      <!-- АДРЕСА -->
      <div class="tab-panel" id="tab-address">
        <?php if (empty($addresses)): ?>
          <div class="profile-empty">
            <p class="profile-empty-text">Нет сохранённых адресов</p>
            <p class="profile-empty-hint">Адреса сохраняются при оформлении заказа с доставкой</p>
          </div>
        <?php else: ?>
          <div class="address-list">
            <?php foreach ($addresses as $addr): ?>
            <div class="address-card" id="addr-<?= $addr['id'] ?>">
              <div>
                <p class="address-name"><?= esc($addr['label'] ?: 'Адрес') ?></p>
                <p class="address-text">
                  <?= esc($addr['city']) ?>, <?= esc($addr['street']) ?>, д. <?= esc($addr['house']) ?>
                  <?php if ($addr['apartment']): ?>, кв. <?= esc($addr['apartment']) ?><?php endif; ?>
                  <?php if ($addr['postal_code']): ?><br><?= esc($addr['postal_code']) ?><?php endif; ?>
                </p>
              </div>
              <div class="address-actions">
                <button class="btn-remove-addr" onclick="deleteAddress(<?= $addr['id'] ?>)">Удалить</button>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <p class="profile-hint">Адреса сохраняются при оформлении заказа с курьером или Почтой России.</p>
      </div>

    </div>
  </section>
</main>

<?php include_once 'footer.php'; ?>

<script>
function switchTab(tab, btn) {
  document.querySelectorAll('.tab-panel').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + tab).classList.add('active');
  document.querySelectorAll('.sidebar-link').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}

function togglePass(id) {
  const input = document.getElementById(id);
  input.type = input.type === 'password' ? 'text' : 'password';
}

function logout() { window.location = 'logout.php'; }

function deleteCard(id) {
  if (!confirm('Удалить карту?')) return;
  const fd = new FormData();
  fd.append('action', 'delete_card');
  fd.append('id', id);
  fetch('profile.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        const el = document.getElementById('card-' + id);
        el.style.opacity = '0'; el.style.transition = 'opacity 0.25s';
        setTimeout(() => el.remove(), 260);
      }
    });
}

function deleteAddress(id) {
  if (!confirm('Удалить адрес?')) return;
  const fd = new FormData();
  fd.append('action', 'delete_address');
  fd.append('id', id);
  fetch('profile.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        const el = document.getElementById('addr-' + id);
        el.style.opacity = '0'; el.style.transition = 'opacity 0.25s';
        setTimeout(() => el.remove(), 260);
      }
    });
}

const urlTab = new URLSearchParams(location.search).get('tab');
if (urlTab) {
  const btn = document.querySelector('.sidebar-link[onclick*="' + urlTab + '"]');
  if (btn) switchTab(urlTab, btn);
}
</script>