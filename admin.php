<?php
include_once 'core.php';

// Простая защита — только авторизованный пользователь с id=1 (или добавь поле is_admin в users)
if (!isAuth()) {
    header("Location: login.php");
    exit;
}
// Проверяем что это админ
$currentUser = getUser();
if (!$currentUser['is_admin']) {
    header("Location: index.php");
    exit;
}

// ── AJAX-обработчики ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'];

    // Сохранить товар (добавить или обновить)
    if ($action === 'save_product') {
        try {
            $id          = (int)($_POST['id'] ?? 0);
            $name        = trim($_POST['name'] ?? '');
            $price       = (float)($_POST['price'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $category_id = (int)($_POST['category_id'] ?? 0);
            $color       = trim($_POST['color'] ?? '');
            $sizes_raw   = trim($_POST['sizes'] ?? '');
            // Преобразуем "S,M,L,XL" -> ["S","M","L","XL"]
            if ($sizes_raw === '' || $sizes_raw === '[]') {
                $sizes = '[]';
            } else {
                $arr   = array_map('trim', explode(',', $sizes_raw));
                $arr   = array_filter($arr, fn($v) => $v !== '');
                $sizes = json_encode(array_values($arr), JSON_UNESCAPED_UNICODE);
            }

            if ($name === '') {
                echo json_encode(['success' => false, 'error' => 'Введите название товара']);
                exit;
            }

            // Генерация уникального slug без расширения intl
            $slug = mb_strtolower($name);
            $rus  = ['а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п','р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я'];
            $lat  = ['a','b','v','g','d','e','yo','zh','z','i','j','k','l','m','n','o','p','r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya'];
            $slug = str_replace($rus, $lat, $slug);
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
            $slug = trim($slug, '-') ?: 'product';
            $slug = $slug . '-' . time(); // гарантирует уникальность

            if ($id) {
                $stmt = $pdo->prepare("UPDATE products SET name=:n, price=:p, description=:d, category_id=:c, color=:col, sizes=:s, slug=:sl, updated_at=NOW() WHERE id=:id");
                $stmt->execute(['n'=>$name,'p'=>$price,'d'=>$description,'c'=>$category_id,'col'=>$color,'s'=>$sizes,'sl'=>$slug,'id'=>$id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (name,price,description,category_id,color,sizes,slug,created_at,updated_at) VALUES(:n,:p,:d,:c,:col,:s,:sl,NOW(),NOW())");
                $stmt->execute(['n'=>$name,'p'=>$price,'d'=>$description,'c'=>$category_id,'col'=>$color,'s'=>$sizes,'sl'=>$slug]);
                $id = $pdo->lastInsertId();
            }

            // Загрузка изображения
            if (!empty($_FILES['image']['tmp_name'])) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = 'product_' . $id . '_' . time() . '.' . $ext;
                $uploadDir = 'assets/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $path = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $path)) {
                    $pdo->prepare("UPDATE product_images SET is_main=0 WHERE product_id=?")->execute([$id]);
                    $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_main) VALUES(?,?,1)")->execute([$id, '/' . $path]);
                }
            }

            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    // Удалить / скрыть товар — здесь просто помечаем через отсутствие (нет поля active, можно добавить)
    if ($action === 'delete_product') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    // Обновить статус заказа
    if ($action === 'update_order_status') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $allowed = ['new','processing','shipped','delivered','cancelled'];
        if (in_array($status, $allowed)) {
            $pdo->prepare("UPDATE orders SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Недопустимый статус']);
        }
        exit;
    }

    // Получить товары заказа
    if ($action === 'get_order_items') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT oi.quantity, oi.price,
                   p.name, pi.image_path
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'items' => $stmt->fetchAll()]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Неизвестное действие']);
    exit;
}

// ── Данные для страницы ───────────────────────────────────────

// Дашборд — статистика
$ordersToday    = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$ordersYesterday= $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()-INTERVAL 1 DAY")->fetchColumn();
$revenueMonth   = $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND status!='cancelled'")->fetchColumn();
$newClients     = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$productsCount  = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Последние 5 заказов для дашборда
$latestOrders = $pdo->query("
    SELECT o.id, o.total_price, o.status, o.created_at,
           u.first_name, u.last_name
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC LIMIT 5
")->fetchAll();

// Топ товаров
$topProducts = $pdo->query("
    SELECT p.name, SUM(oi.quantity) AS total_qty,
           pi.image_path
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main=1
    GROUP BY p.id
    ORDER BY total_qty DESC LIMIT 5
")->fetchAll();
$maxQty = $topProducts ? max(array_column($topProducts, 'total_qty')) : 1;

// Все заказы
$allOrders = $pdo->query("
    SELECT o.id, o.total_price, o.status, o.created_at,
           u.first_name, u.last_name,
           COUNT(oi.id) AS items_count
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
")->fetchAll();

// Товары
$allProducts = $pdo->query("
    SELECT p.*, c.name AS category_name, pi.image_path
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main=1
    ORDER BY p.created_at DESC
")->fetchAll();

// Категории для селекта
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Клиенты
$allClients = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
           COUNT(o.id) AS orders_count,
           COALESCE(SUM(o.total_price),0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id AND o.status != 'cancelled'
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

// Статусы на русском
$statusLabels = [
    'new'        => ['label' => 'Новый',      'class' => 'badge-new'],
    'processing' => ['label' => 'В обработке','class' => 'badge-process'],
    'shipped'    => ['label' => 'В пути',     'class' => 'badge-process'],
    'delivered'  => ['label' => 'Доставлен',  'class' => 'badge-done'],
    'cancelled'  => ['label' => 'Отменён',    'class' => 'badge-cancel'],
    'pending'    => ['label' => 'Ожидает',    'class' => 'badge-new'],
];

function statusLabel($status, $statusLabels) {
    return $statusLabels[$status] ?? ['label' => $status, 'class' => 'badge-new'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Админ — MADE IN OMSK</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/style-admin.css">
<style>
/* ── Разворачиваемые заказы ── */
.order-row:hover { background: #fafafa; }
.order-expand-icon { display:inline-block; font-size:10px; color:#999; margin-right:6px; transition:transform 0.15s; user-select:none; }
.order-items-row td { border-top: none !important; }
.order-items-detail { background: #fafafa; border-top: 1px dashed #e0e0e0; }

.order-items-table { width:100%; border-collapse:collapse; padding:8px 16px; }
.order-items-table tr { border-bottom: 1px solid #f0f0f0; }
.order-items-table tr:last-child { border-bottom:none; }
.order-items-table td { padding: 10px 12px; font-size:13px; letter-spacing:0.5px; vertical-align:middle; }

.order-item-thumb {
  width:36px; height:42px;
  background:#e8e8e4 center/cover no-repeat;
  border:1px solid #e0e0e0;
  flex-shrink:0;
}
.oi-name  { font-weight:bold; letter-spacing:1px; }
.oi-qty   { color:#666; }
.oi-price { color:#666; }
.oi-total { font-weight:bold; text-align:right; white-space:nowrap; }
</style>
</head>
<body>

<header class="admin-header">
  <div class="admin-header-left">
    <span class="admin-logo">MADE IN OMSK</span>
    <span class="admin-badge">admin</span>
  </div>
  <nav class="admin-nav">
    <button class="admin-nav-btn active" onclick="switchSection('dashboard', this)">Дашборд</button>
    <button class="admin-nav-btn" onclick="switchSection('orders', this)">Заказы</button>
    <button class="admin-nav-btn" onclick="switchSection('products', this)">Товары</button>
    <button class="admin-nav-btn" onclick="switchSection('clients', this)">Клиенты</button>
  </nav>
  <div class="admin-header-right">
    <span class="admin-user"><?= esc($currentUser['first_name'] ?? 'Админ') ?></span>
    <button class="admin-logout" onclick="window.location='logout.php'">Выйти</button>
  </div>
</header>

<main class="admin-main">

  <!-- ─ ДАШБОРД ─ -->
  <section class="admin-section active" id="section-dashboard">
    <h1 class="section-title">Дашборд</h1>

    <div class="stats-grid">
      <div class="stat-card">
        <p class="stat-label">Заказы сегодня</p>
        <p class="stat-value"><?= (int)$ordersToday ?></p>
        <p class="stat-delta <?= $ordersToday >= $ordersYesterday ? 'positive' : 'negative' ?>">
          <?= $ordersToday >= $ordersYesterday ? '+' : '' ?><?= (int)$ordersToday - (int)$ordersYesterday ?> за вчера
        </p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Выручка за месяц</p>
        <p class="stat-value"><?= number_format($revenueMonth, 0, '', ' ') ?> ₽</p>
        <p class="stat-delta neutral">текущий месяц</p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Новых клиентов</p>
        <p class="stat-value"><?= (int)$newClients ?></p>
        <p class="stat-delta neutral">за этот месяц</p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Товаров в каталоге</p>
        <p class="stat-value"><?= (int)$productsCount ?></p>
        <p class="stat-delta neutral">всего</p>
      </div>
    </div>

    <div class="dashboard-grid">
      <div class="dash-block">
        <h2 class="block-title">Последние заказы</h2>
        <table class="admin-table">
          <thead>
            <tr><th>№</th><th>Клиент</th><th>Сумма</th><th>Статус</th></tr>
          </thead>
          <tbody>
            <?php foreach ($latestOrders as $o):
              $s = statusLabel($o['status'], $statusLabels); ?>
            <tr>
              <td>#<?= $o['id'] ?></td>
              <td><?= esc($o['first_name'] . ' ' . mb_substr($o['last_name'],0,1)) ?>.</td>
              <td><?= number_format($o['total_price'], 0, '', ' ') ?> ₽</td>
              <td><span class="badge <?= $s['class'] ?>"><?= $s['label'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$latestOrders): ?>
            <tr><td colspan="4" style="text-align:center;color:#999">Заказов пока нет</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="dash-block">
        <h2 class="block-title">Топ товаров</h2>
        <div class="top-products">
          <?php foreach ($topProducts as $tp):
            $pct = $maxQty > 0 ? round($tp['total_qty'] / $maxQty * 100) : 0; ?>
          <div class="top-product-row">
            <?php if ($tp['image_path']): ?>
            <div class="top-product-img" style="background-image:url('<?= esc($tp['image_path']) ?>');background-size:cover;"></div>
            <?php else: ?>
            <div class="top-product-img"></div>
            <?php endif; ?>
            <div class="top-product-info">
              <p class="top-product-name"><?= esc($tp['name']) ?></p>
              <div class="top-product-bar-wrap"><div class="top-product-bar" style="width:<?= $pct ?>%"></div></div>
            </div>
            <span class="top-product-count"><?= (int)$tp['total_qty'] ?> шт.</span>
          </div>
          <?php endforeach; ?>
          <?php if (!$topProducts): ?>
          <p style="color:#999;font-size:13px">Данных пока нет</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ─ ЗАКАЗЫ ─ -->
  <section class="admin-section" id="section-orders">
    <div class="section-header">
      <h1 class="section-title">Заказы</h1>
      <div class="section-controls">
        <input class="admin-search" type="text" placeholder="Поиск по номеру или клиенту..." oninput="filterTable('orders-tbody', this.value)">
        <select class="admin-select" onchange="filterByStatus(this.value)">
          <option value="">Все статусы</option>
          <option value="new">Новый</option>
          <option value="processing">В обработке</option>
          <option value="shipped">В пути</option>
          <option value="delivered">Доставлен</option>
          <option value="cancelled">Отменён</option>
        </select>
      </div>
    </div>
    <table class="admin-table admin-table-full">
      <thead>
        <tr><th>Номер</th><th>Дата</th><th>Клиент</th><th>Товаров</th><th>Сумма</th><th>Статус</th><th>Действия</th></tr>
      </thead>
      <tbody id="orders-tbody">
        <?php foreach ($allOrders as $o):
          $s = statusLabel($o['status'], $statusLabels); ?>
        <tr class="order-row" data-status="<?= esc($o['status']) ?>" data-id="<?= $o['id'] ?>" onclick="toggleOrderItems(<?= $o['id'] ?>, this)" style="cursor:pointer">
          <td>
            <span class="order-expand-icon" id="icon-<?= $o['id'] ?>">▶</span>
            #<?= $o['id'] ?>
          </td>
          <td><?= date('d.m.Y', strtotime($o['created_at'])) ?></td>
          <td><?= esc(($o['first_name'] ?? '—') . ' ' . ($o['last_name'] ?? '')) ?></td>
          <td><?= (int)$o['items_count'] ?> шт.</td>
          <td><?= number_format($o['total_price'], 0, '', ' ') ?> ₽</td>
          <td><span class="badge <?= $s['class'] ?>" id="order-status-badge-<?= $o['id'] ?>"><?= $s['label'] ?></span></td>
          <td class="table-actions" onclick="event.stopPropagation()">
            <select class="admin-select-sm" onchange="updateOrderStatus(<?= $o['id'] ?>, this.value, this)">
              <?php foreach ($statusLabels as $val => $lbl): ?>
              <option value="<?= $val ?>" <?= $o['status'] === $val ? 'selected' : '' ?>><?= $lbl['label'] ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr class="order-items-row" id="items-row-<?= $o['id'] ?>" style="display:none">
          <td colspan="7" style="padding:0">
            <div class="order-items-detail" id="items-detail-<?= $o['id'] ?>">
              <div style="padding:12px 20px;color:#999;font-size:13px">Загрузка...</div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$allOrders): ?>
        <tr><td colspan="7" style="text-align:center;color:#999">Заказов пока нет</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </section>

  <!-- ─ ТОВАРЫ ─ -->
  <section class="admin-section" id="section-products">
    <div class="section-header">
      <h1 class="section-title">Товары</h1>
      <div class="section-controls">
        <input class="admin-search" type="text" placeholder="Поиск товара..." oninput="filterTable('products-tbody', this.value)">
        <button class="btn-primary" onclick="openProductModal(0)">+ Добавить товар</button>
      </div>
    </div>
    <table class="admin-table admin-table-full">
      <thead>
        <tr><th>Фото</th><th>Название</th><th>Категория</th><th>Цена</th><th>Действия</th></tr>
      </thead>
      <tbody id="products-tbody">
        <?php foreach ($allProducts as $p): ?>
        <tr>
          <td>
            <?php if ($p['image_path']): ?>
            <div class="table-img" style="background-image:url('<?= esc($p['image_path']) ?>');background-size:cover;background-position:center;"></div>
            <?php else: ?>
            <div class="table-img"></div>
            <?php endif; ?>
          </td>
          <td class="td-bold"><?= esc($p['name']) ?></td>
          <td><?= esc($p['category_name'] ?? '—') ?></td>
          <td><?= number_format($p['price'], 0, '', ' ') ?> ₽</td>
          <td class="table-actions">
            <button class="btn-table" onclick="openProductModal(<?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">Ред.</button>
            <button class="btn-table btn-danger-sm" onclick="deleteProduct(<?= $p['id'] ?>, this)">Удалить</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$allProducts): ?>
        <tr><td colspan="5" style="text-align:center;color:#999">Товаров пока нет</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </section>

  <!-- ─ КЛИЕНТЫ ─ -->
  <section class="admin-section" id="section-clients">
    <div class="section-header">
      <h1 class="section-title">Клиенты</h1>
      <input class="admin-search" type="text" placeholder="Поиск по имени или email..." oninput="filterTable('clients-tbody', this.value)">
    </div>
    <table class="admin-table admin-table-full">
      <thead>
        <tr><th>Имя</th><th>Email</th><th>Заказов</th><th>Сумма покупок</th><th>Дата регистрации</th></tr>
      </thead>
      <tbody id="clients-tbody">
        <?php foreach ($allClients as $c): ?>
        <tr>
          <td class="td-bold"><?= esc($c['first_name'] . ' ' . $c['last_name']) ?></td>
          <td><?= esc($c['email']) ?></td>
          <td><?= (int)$c['orders_count'] ?></td>
          <td><?= number_format($c['total_spent'], 0, '', ' ') ?> ₽</td>
          <td><?= date('d.m.Y', strtotime($c['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$allClients): ?>
        <tr><td colspan="5" style="text-align:center;color:#999">Клиентов пока нет</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </section>

</main>

<!-- ══ МОДАЛКА: товар ══ -->
<div class="modal" id="modal-product">
  <div class="modal-box">
    <div class="modal-header">
      <h2 class="modal-title" id="modal-product-title">Добавить товар</h2>
      <button class="modal-close" onclick="closeModal('modal-product')">✕</button>
    </div>
    <form id="product-form" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_product">
      <input type="hidden" name="id" id="pf-id" value="0">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Название</label>
          <input class="form-input" type="text" name="name" id="pf-name" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Цена, ₽</label>
            <input class="form-input" type="number" name="price" id="pf-price" min="0" required>
          </div>
          <div class="form-group">
            <label class="form-label">Категория</label>
            <select class="form-input" name="category_id" id="pf-category">
              <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= esc($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Цвет</label>
            <input class="form-input" type="text" name="color" id="pf-color" placeholder="Чёрный">
          </div>
          <div class="form-group">
            <label class="form-label">Размеры (через запятую)</label>
            <input class="form-input" type="text" name="sizes" id="pf-sizes" placeholder="S,M,L,XL">
            <small style="color:#999;font-size:11px;letter-spacing:1px">Пример: S,M,L,XL — или оставьте пустым</small>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Описание</label>
          <textarea class="form-textarea" name="description" id="pf-description" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Фото товара</label>
          <input class="form-input" type="file" name="image" accept="image/*">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modal-product')">Отмена</button>
        <button type="submit" class="btn-primary" id="pf-submit">Сохранить</button>
      </div>
    </form>
  </div>
</div>

<script>
const statusLabels = <?= json_encode($statusLabels) ?>;

function switchSection(id, btn) {
  document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.admin-nav-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('section-' + id).classList.add('active');
  btn.classList.add('active');
}

function filterTable(tbodyId, query) {
  const q = query.toLowerCase();
  document.querySelectorAll('#' + tbodyId + ' tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

function filterByStatus(status) {
  document.querySelectorAll('#orders-tbody tr').forEach(row => {
    row.style.display = (!status || row.dataset.status === status) ? '' : 'none';
  });
}

function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

document.querySelectorAll('.modal').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) m.classList.remove('active'); });
});

// ── Товар: открыть модалку ──
function openProductModal(id, data) {
  document.getElementById('pf-id').value = id || 0;
  document.getElementById('modal-product-title').textContent = id ? 'Редактировать товар' : 'Добавить товар';
  document.getElementById('pf-name').value        = data ? data.name : '';
  document.getElementById('pf-price').value       = data ? data.price : '';
  document.getElementById('pf-description').value = data ? (data.description || '') : '';
  document.getElementById('pf-color').value       = data ? (data.color || '') : '';
  // sizes хранится как JSON-массив, показываем через запятую
  const sizesVal = data && data.sizes ? (() => { try { const a = JSON.parse(data.sizes); return Array.isArray(a) ? a.join(',') : data.sizes; } catch(e) { return data.sizes; } })() : '';
  document.getElementById('pf-sizes').value       = sizesVal;
  if (data && data.category_id) {
    document.getElementById('pf-category').value = data.category_id;
  }
  openModal('modal-product');
}

// ── Товар: сохранить ──
document.getElementById('product-form').addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = document.getElementById('pf-submit');
  btn.textContent = 'Сохраняю...';
  btn.disabled = true;

  fetch('admin.php', { method: 'POST', body: new FormData(this) })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        btn.textContent = '✓ Сохранено';
        setTimeout(() => { location.reload(); }, 900);
      } else {
        btn.textContent = 'Ошибка';
        btn.disabled = false;
        alert(res.error || 'Ошибка сохранения');
      }
    })
    .catch(() => { btn.textContent = 'Ошибка сети'; btn.disabled = false; });
});

// ── Товар: удалить ──
function deleteProduct(id, btn) {
  if (!confirm('Удалить товар #' + id + '?')) return;
  const fd = new FormData();
  fd.append('action', 'delete_product');
  fd.append('id', id);
  fetch('admin.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => { if (res.success) btn.closest('tr').remove(); });
}

// ── Заказ: развернуть товары ──
const loadedOrders = {};

function toggleOrderItems(id, row) {
  const itemsRow   = document.getElementById('items-row-' + id);
  const detail     = document.getElementById('items-detail-' + id);
  const icon       = document.getElementById('icon-' + id);
  const isOpen     = itemsRow.style.display !== 'none';

  if (isOpen) {
    itemsRow.style.display = 'none';
    icon.textContent = '▶';
    return;
  }

  itemsRow.style.display = '';
  icon.textContent = '▼';

  if (loadedOrders[id]) return; // уже загружено

  const fd = new FormData();
  fd.append('action', 'get_order_items');
  fd.append('id', id);

  fetch('admin.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      loadedOrders[id] = true;
      if (!res.success || !res.items.length) {
        detail.innerHTML = '<div style="padding:12px 20px;color:#999;font-size:13px">Товары не найдены</div>';
        return;
      }
      let html = '<table class="order-items-table">';
      res.items.forEach(item => {
        const img = item.image_path
          ? `<div class="order-item-thumb" style="background-image:url('${item.image_path}')"></div>`
          : `<div class="order-item-thumb"></div>`;
        html += `<tr>
          <td style="width:44px">${img}</td>
          <td class="oi-name">${item.name}</td>
          <td class="oi-qty">${item.quantity} шт.</td>
          <td class="oi-price">${Number(item.price).toLocaleString('ru-RU')} ₽</td>
          <td class="oi-total">${(item.quantity * item.price).toLocaleString('ru-RU')} ₽</td>
        </tr>`;
      });
      html += '</table>';
      detail.innerHTML = html;
    })
    .catch(() => {
      detail.innerHTML = '<div style="padding:12px 20px;color:#8b0000;font-size:13px">Ошибка загрузки</div>';
    });
}

// ── Заказ: обновить статус ──
function updateOrderStatus(id, status, sel) {
  const fd = new FormData();
  fd.append('action', 'update_order_status');
  fd.append('id', id);
  fd.append('status', status);
  sel.disabled = true;

  fetch('admin.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      sel.disabled = false;
      if (res.success) {
        const badge = document.getElementById('order-status-badge-' + id);
        if (badge && statusLabels[status]) {
          badge.textContent = statusLabels[status].label;
          badge.className = 'badge ' + statusLabels[status].class;
        }
        // Обновляем data-status для фильтра
        sel.closest('tr').dataset.status = status;
      } else {
        alert('Не удалось обновить статус');
      }
    })
    .catch(() => { sel.disabled = false; });
}
</script>

</body>
</html>