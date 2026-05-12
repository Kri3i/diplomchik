<?php
include_once 'core.php';

// Фильтры из GET
$category = $_GET['category'] ?? 'all';
$size     = $_GET['size'] ?? null;
$color    = $_GET['color'] ?? null;
$minPrice = $_GET['min'] ?? 0;
$maxPrice = $_GET['max'] ?? 100000;
$sort     = $_GET['sort'] ?? 'default';

// SQL
$sql = "
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE 1
";

$params = [];

// Категория
if ($category !== 'all') {
    $sql .= " AND c.slug = ? ";
    $params[] = $category;
}

// Размер (JSON)
if ($size) {
    $sql .= " AND JSON_CONTAINS(p.sizes, '\"$size\"') ";
}

// Цвет
if ($color) {
    $sql .= " AND p.color = ? ";
    $params[] = $color;
}

// Цена
$sql .= " AND p.price BETWEEN ? AND ? ";
$params[] = $minPrice;
$params[] = $maxPrice;

// Сортировка
switch ($sort) {
    case 'price-asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price-desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.name ASC";
        break;
    default:
        $sql .= " ORDER BY p.id DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageStyles = ['style-catalog.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="catalog-section">

    <div class="catalog-header">
      <div>
        <h1 class="catalog-title">Одежда</h1>
        <p class="catalog-count">
          <?= count($products) . ' ' . pluralize(count($products)) ?>
        </p>
      </div>

      <div class="catalog-controls">

        <a class="filter-btn <?= $category=='all'?'active':'' ?>" href="catalog.php">Все</a>
        <a class="filter-btn <?= $category=='tshirts'?'active':'' ?>" href="catalog.php?category=tshirts">Футболки</a>
        <a class="filter-btn <?= $category=='hoodies'?'active':'' ?>" href="catalog.php?category=hoodies">Худи</a>
        <a class="filter-btn <?= $category=='caps'?'active':'' ?>" href="catalog.php?category=caps">Кепки</a>
        <a class="filter-btn <?= $category=='badges'?'active':'' ?>" href="catalog.php?category=badges">Значки</a>
        <a class="filter-btn <?= $category=='bags'?'active':'' ?>" href="catalog.php?category=bags">Сумки</a>

        <form method="GET">
          <select class="sort-select" name="sort" onchange="this.form.submit()">
            <option value="default"    <?= $sort=='default'?'selected':'' ?>>По умолчанию</option>
            <option value="price-asc"  <?= $sort=='price-asc'?'selected':'' ?>>Сначала дешевле</option>
            <option value="price-desc" <?= $sort=='price-desc'?'selected':'' ?>>Сначала дороже</option>
            <option value="name"       <?= $sort=='name'?'selected':'' ?>>По названию</option>
          </select>
        </form>

      </div>
    </div>

    <hr class="divider">

    <div class="catalog-body">

      <!-- ФИЛЬТРЫ -->
      <aside class="filters-sidebar">

        <div class="filter-group">
          <p class="filter-group-title">Размер</p>
          <div class="size-filters">
            <?php foreach (['XS','S','M','L','XL','XXL'] as $s): ?>
              <a class="size-chip <?= $size==$s?'active':'' ?>"
                 href="catalog.php?size=<?= $s ?>">
                 <?= $s ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-group">
          <p class="filter-group-title">Цвет</p>
          <div class="color-filters">
            <?php
              $colors = [
                'white' => '#f0f0ee',
                'black' => '#1a1a1a',
                'grey'  => '#888888',
                'beige' => '#d4b896'
              ];
            ?>
            <?php foreach ($colors as $c => $hex): ?>
              <a class="color-chip <?= $color==$c?'active':'' ?>"
                 href="catalog.php?color=<?= $c ?>"
                 style="background:<?= $hex ?>"></a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-group">
          <p class="filter-group-title">Цена, ₽</p>

          <form method="GET">
            <div class="price-inputs">
              <input class="price-input" type="number" name="min" value="<?= $minPrice ?>" min="0" max="100000">
              <span class="price-sep">—</span>
              <input class="price-input" type="number" name="max" value="<?= $maxPrice ?>" min="0" max="100000">
            </div>
          </form>

          <a href="catalog.php" class="filters-reset" style="margin-top:10px;">Сбросить</a>

        </div>

      </aside>

      <!-- ТОВАРЫ -->
      <div class="catalog-grid">

        <?php if (count($products) == 0): ?>
          <p class="catalog-empty">Ничего не найдено</p>
        <?php endif; ?>

        <?php foreach ($products as $p): ?>

          <?php
            $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND is_main = 1 LIMIT 1");
            $stmt->execute([$p['id']]);
            $img = $stmt->fetchColumn() ?: '/assets/res/no-image.png';
          ?>

          <div class="product-card" onclick="window.location.href='product.php?id=<?= $p['id'] ?>'">

            <div class="card-image">
              <img src="<?= $img ?>" alt="<?= esc($p['name']) ?>">

              <div class="card-cart-overlay">
                <button class="card-cart-btn"
                        type="button"
                        onclick="event.stopPropagation(); addToCart(this, <?= $p['id'] ?>)">
                В корзину
                </button>
              </div>
            </div>

            <div class="card-info">
              <span class="card-name"><?= esc($p['name']) ?></span>
              <span class="card-price"><?= number_format($p['price'], 0, '', ' ') ?> ₽</span>
            </div>

          </div>

        <?php endforeach; ?>

      </div>

    </div>

  </section>
</main>
<script>
function addToCart(id) {
  fetch('/add_to_cart.php?id=' + id)
    .then(r => r.text())
    .then(() => {
      // Анимация добавления
      const btn = event.target;
      btn.classList.add('added');
      btn.textContent = '✓ Добавлено';
      setTimeout(() => {
        btn.classList.remove('added');
        btn.textContent = 'В корзину';
      }, 1200);
    });
}

function addToCart(btn, id) {
  fetch('/add_to_cart.php?id=' + id)
    .then(r => r.text())
    .then(() => {
      btn.classList.add('added');
      const orig = btn.textContent;
      btn.textContent = '✓ Добавлено';

      setTimeout(() => {
        btn.classList.remove('added');
        btn.textContent = orig;
      }, 1200);
    })
    .catch(() => {
      // на всякий случай — если ошибка
      btn.textContent = 'Ошибка';
      setTimeout(() => { btn.textContent = 'В корзину'; }, 1200);
    });
}
</script>
<?php include_once 'footer.php'; ?>
