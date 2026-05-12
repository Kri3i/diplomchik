<?php
include_once 'core.php';

// Если пользователь уже авторизован — отправляем в профиль
if (isAuth()) {
    header("Location: profile.php");
    exit;
}

$error = "";

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Ищем пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        $error = "Неверный email или пароль";
    } else {
        // Проверяем пароль
        if (password_verify($password, $user['password_hash'])) {

            // Авторизация
            $_SESSION['user_id'] = $user['id'];

            header("Location: profile.php");
            exit;

        } else {
            $error = "Неверный email или пароль";
        }
    }
}

$pageStyles = ['style-auth.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="auth-section">

    <div class="auth-header">
      <h1 class="auth-title">Вход</h1>
      <p class="auth-subtitle">Авторизуйтесь, чтобы продолжить</p>
    </div>

    <hr class="divider">

    <div class="auth-container">
      <form class="auth-form" method="POST">

        <?php if ($error): ?>
          <p class="auth-error"><?= $error ?></p>
        <?php endif; ?>

        <div class="auth-field">
          <label>Email</label>
          <input type="email" name="email" placeholder="example@mail.ru" required>
        </div>

        <div class="auth-field">
          <label>Пароль</label>
          <input type="password" name="password" placeholder="••••••••" required>
        </div>

        <div class="auth-row">
          <label class="auth-remember">
            <input type="checkbox" name="remember">
            <span>Запомнить меня</span>
          </label>

          <a href="forgot_password.php" class="auth-forgot">Забыли пароль?</a>
        </div>

        <button type="submit" class="auth-submit">Войти</button>

        <p class="auth-footer-text">
          Нет аккаунта?
          <a href="register.php">Зарегистрироваться</a>
        </p>

      </form>
    </div>

  </section>
</main>

<?php include_once 'footer.php'; ?>