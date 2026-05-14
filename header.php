<?php 
include_once __DIR__ . '/core.php'; 
if (!isset($pageStyles)) $pageStyles = [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MADE IN OMSK</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/style-login.css">
  <link rel="stylesheet" href="/assets/css/style-reg.css">
    <script src="https://unpkg.com/imask"></script>
  <?php foreach ($pageStyles as $css): ?>
      <link rel="stylesheet" href="/assets/css/<?= $css ?>">
  <?php endforeach; ?>
</head>

<body>
    <div class="custom-scrollbar">
        <div class="custom-scrollbar-thumb" id="thumb"></div>
    </div>

    <header class="header">
        <div class="header-blocks">
            <div class="header-logo-block">
                <a href="/index.php">
                    <img src="/assets/res/Logo-Made-In-Omsk-Photoroom.svg" alt="">
                </a>
            </div>
        </div>

        <div class="header-blocks" id="unique-block">
            <div class="header-nav">
                <a href="/catalog.php">Каталог</a>
                <a href="/faq.php">FAQ</a>
                
                <!-- <a href="#">Значки</a>
                <a href="#">Кружки</a>
                <a href="#">Кепки</a>
                <a href="#">Детям</a>
                <a href="#">Всё</a> -->
            </div>
        </div>

        <div class="header-blocks">
            <div class="header-profile-nav">
                <!-- <a href="#"><img src="/assets/res/icons8-поиск.svg" alt=""></a> -->
                <a href="/cart.php">
                    <img src="/assets/res/image 2.svg" alt="">
                </a>

                <?php if (isAuth()): ?>
                    <a href="/profile.php">
                        <img src="/assets/res/image 1.svg" alt="">
                    </a>
                <?php else: ?>
                    <a href="/login.php">Войти</a>
                <?php endif; ?>
            </div>
        </div>

        <button class="burger-btn" id="burger-btn" onclick="toggleMenu()" aria-label="Меню">
            <span></span><span></span><span></span>
        </button>
    </header>

    <nav class="mobile-nav" id="mobile-nav">
        <a href="/catalog.php">Каталог</a>
        <a href="/cart.php">Корзина</a>
        <a href="/profile.php">Профиль</a>
        <a href="/faq.php">FAQ</a>
        <!-- <a href="#">Значки</a>
        <a href="#">Кружки</a>
        <a href="#">Кепки</a>
        <a href="#">Детям</a>
        <a href="#">Всё</a> -->
    </nav>
