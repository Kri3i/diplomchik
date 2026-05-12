<?php
include_once 'core.php';

if (isAuth()) { header("Location: profile.php"); exit; }

$token = trim($_GET['token'] ?? '');
$error = '';
$success = false;

// Проверяем токен
$tokenRow = null;
if ($token !== '') {
    $stmt = $pdo->prepare("
        SELECT pr.*, u.id AS user_id
        FROM password_resets pr
        JOIN users u ON u.email = pr.email
        WHERE pr.token = ?
          AND pr.created_at > NOW() - INTERVAL 1 HOUR
    ");
    $stmt->execute([$token]);
    $tokenRow = $stmt->fetch();
}

if (!$tokenRow && $token !== '') {
    $error = 'Ссылка недействительна или истёк срок действия (1 час). Запросите новую.';
}

// Обработка формы нового пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenRow) {
    $password = $_POST['password'] ?? '';
    $repeat   = $_POST['repeat_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов';
    } elseif ($password !== $repeat) {
        $error = 'Пароли не совпадают';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Обновляем пароль
        $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$hash, $tokenRow['user_id']]);

        // Удаляем использованный токен
        $pdo->prepare("DELETE FROM password_resets WHERE token = ?")
            ->execute([$token]);

        $success = true;
    }
}

$pageStyles = ['style-login.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="auth-section">

    <div class="auth-header">
      <h1 class="auth-title">Новый пароль</h1>
      <p class="auth-subtitle">Придумайте надёжный пароль</p>
    </div>

    <hr class="divider">

    <div class="auth-container">

      <?php if ($success): ?>

        <div class="auth-success-box">
          <p class="auth-success-icon">✓</p>
          <p class="auth-success-title">Пароль изменён</p>
          <p class="auth-success-text">Теперь вы можете войти с новым паролем.</p>
          <a href="login.php" class="auth-submit" style="text-align:center;text-decoration:none;display:block;margin-top:10px">Войти</a>
        </div>

      <?php elseif ($error && !$tokenRow): ?>

        <div class="auth-form">
          <p class="auth-error"><?= esc($error) ?></p>
          <a href="forgot_password.php" class="auth-submit" style="text-align:center;text-decoration:none;display:block">Запросить новую ссылку</a>
        </div>

      <?php else: ?>

        <form class="auth-form" method="POST">

          <?php if ($error): ?>
            <p class="auth-error"><?= esc($error) ?></p>
          <?php endif; ?>

          <div class="auth-field">
            <label>Новый пароль</label>
            <div class="input-wrap" style="position:relative">
              <input type="password" name="password" id="pass1" placeholder="Минимум 6 символов" required>
              <button type="button" class="toggle-pass" onclick="togglePass('pass1',this)" tabindex="-1">👁</button>
            </div>
          </div>

          <div class="auth-field">
            <label>Повторите пароль</label>
            <div class="input-wrap" style="position:relative">
              <input type="password" name="repeat_password" id="pass2" placeholder="••••••••" required>
              <button type="button" class="toggle-pass" onclick="togglePass('pass2',this)" tabindex="-1">👁</button>
            </div>
          </div>

          <button type="submit" class="auth-submit">Сохранить пароль</button>

        </form>

      <?php endif; ?>
    </div>

  </section>
</main>

<?php include_once 'footer.php'; ?>

<script>
function togglePass(id, btn) {
  const input = document.getElementById(id);
  input.type = input.type === 'password' ? 'text' : 'password';
}
</script>