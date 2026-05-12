<?php
include_once 'core.php';

// Получаем ID товара
$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: catalog.php");
    exit;
}

// Загружаем товар
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: catalog.php");
    exit;
}

// Загружаем изображения
$stmt = $pdo->prepare("
    SELECT * FROM product_images 
    WHERE product_id = ?
    ORDER BY is_main DESC
");
$stmt->execute([$id]);
$images = $stmt->fetchAll();

// Главное изображение
$mainImg = $images[0]['image_path'] ?? '/assets/res/no-image.png';

// Размеры (JSON)
$sizes = json_decode($product['sizes'], true) ?? [];

$pageStyles = ['style-product.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="product-section">

    <div class="product-top">

      
      <div class="product-image">
        <img id="main-photo" src="<?= $mainImg ?>" alt="<?= esc($product['name']) ?>">
      </div>

     
      <div class="product-info">

        <div>
          <h1 class="product-title"><?= esc($product['name']) ?></h1>

          <div class="product-meta">
            <p class="product-reviews">Отзывы: <span>48</span></p>
            <span class="product-chars-link">Характеристики</span>
          </div>
        </div>

        <p class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</p>

        <hr class="divider">

       
        <div>
          <p class="option-label">Цвет: <span id="color-label"><?= esc($product['color']) ?></span></p>

          <div class="color-swatches">
            <div class="swatch active"
                 style="background:<?= esc($product['color']) ?>;"
                 data-color="<?= esc($product['color']) ?>"
                 onclick="selectColor(this)">
            </div>
          </div>
        </div>

        <hr class="divider">

       
        <div>
          <p class="option-label">Выберите размер:</p>

          <div class="size-grid">
            <?php foreach ($sizes as $s): ?>
              <button class="size-btn" onclick="selectSize(this)"><?= $s ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <hr class="divider">

        <button class="btn-cart" onclick="addToCart(this, <?= $product['id'] ?>)">Добавить в корзину</button>

      </div>
    </div>

   
    <div class="product-description">
      <h2>Описание</h2>
      <p><?= nl2br(esc($product['description'])) ?></p>
    </div>

    <!-- Миниатюры -->
    <!-- <div class="product-thumbs">
      <?php foreach ($images as $img): ?>
        <img class="thumb"
             src="<?= $img['image_path'] ?>"
             onclick="document.getElementById('main-photo').src='<?= $img['image_path'] ?>'">
      <?php endforeach; ?>
    </div> -->

  </section>
</main>

<?php include_once 'footer.php'; ?>

<script src="/js/main.js"></script>

<script>
  function selectColor(el) {
    document.querySelectorAll('.swatch').forEach(s => s.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('color-label').textContent = el.dataset.color;
  }

  function selectSize(el) {
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
  }

  function addToCart(btn, id) {
    const original = btn.textContent;
    btn.textContent = '✓ Добавлено';
    btn.style.background = '#2d6a2d';

    fetch('/add_to_cart.php?id=' + id);

    setTimeout(() => {
      btn.textContent = original;
      btn.style.background = '';
    }, 1800);
  }
</script>
