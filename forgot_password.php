<?php
include_once 'core.php';

if (isAuth()) { header("Location: profile.php"); exit; }

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } else {
        // Проверяем существует ли пользователь
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Удаляем старые токены для этого email
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

            // Генерируем токен
            $token = bin2hex(random_bytes(32));

            // Сохраняем токен
            $pdo->prepare("INSERT INTO password_resets (email, token, created_at) VALUES (?, ?, NOW())")
                ->execute([$email, $token]);

            // Отправляем письмо
            $resetLink = 'http://' . $_SERVER['HTTP_HOST'] . '/reset_password.php?token=' . $token;
            $subject   = 'Восстановление пароля — MADE IN OMSK';
            $message   = "Здравствуйте!\n\n"
                       . "Для сброса пароля перейдите по ссылке:\n"
                       . $resetLink . "\n\n"
                       . "Ссылка действительна 1 час.\n\n"
                       . "Если вы не запрашивали сброс пароля — просто проигнорируйте это письмо.\n\n"
                       . "С уважением,\nMADE IN OMSK";

            $headers = "From: noreply@madeinomsk.ru\r\n"
                     . "Reply-To: noreply@madeinomsk.ru\r\n"
                     . "Content-Type: text/plain; charset=UTF-8\r\n"
                     . "X-Mailer: PHP/" . phpversion();

            mail($email, $subject, $message, $headers);
        }

        // Всегда показываем успех (чтобы не раскрывать существование email)
        $success = true;
    }
}

$pageStyles = ['style-login.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="auth-section">

    <div class="auth-header">
      <h1 class="auth-title">Забыли пароль?</h1>
      <p class="auth-subtitle">Введите email — пришлём ссылку для сброса</p>
    </div>

    <hr class="divider">

    <div class="auth-container">
      <?php if ($success): ?>

        <div class="auth-success-box">
          <p class="auth-success-icon">✓</p>
          <p class="auth-success-title">Письмо отправлено</p>
          <p class="auth-success-text">
            Если этот email зарегистрирован — письмо со ссылкой для сброса придёт в течение нескольких минут.<br>
            Проверьте папку «Спам», если письма нет во входящих.
          </p>
          <a href="login.php" class="auth-submit" style="text-align:center;text-decoration:none;display:block;margin-top:10px">Вернуться ко входу</a>
        </div>

      <?php else: ?>

        <form class="auth-form" method="POST">

          <?php if ($error): ?>
            <p class="auth-error"><?= esc($error) ?></p>
          <?php endif; ?>

          <div class="auth-field">
            <label>Email</label>
            <input type="email" name="email" placeholder="example@mail.ru" required
                   value="<?= esc($_POST['email'] ?? '') ?>">
          </div>

          <button type="submit" class="auth-submit">Отправить ссылку</button>

          <p class="auth-footer-text">
            Вспомнили пароль? <a href="login.php">Войти</a>
          </p>

        </form>

      <?php endif; ?>
    </div>

  </section>
</main>

<?php include_once 'footer.php'; ?>