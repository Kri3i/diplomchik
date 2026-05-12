<?php
include_once 'core.php';

if (isAuth()) {
    header("Location: profile.php");
    exit;
}

$error = "";

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    if ($password !== $confirm) {
        $error = "Пароли не совпадают";
    } else {

        // Проверка email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Пользователь с таким email уже существует";
        } else {

            // Хешируем пароль
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // display_name = имя + фамилия
            $display_name = trim($first_name . " " . $last_name);

            // Создаём пользователя
            $stmt = $pdo->prepare("
                INSERT INTO users (first_name, last_name, display_name, email, password_hash, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$first_name, $last_name, $display_name, $email, $hash]);

            // Авторизация
            $_SESSION['user_id'] = $pdo->lastInsertId();

            header("Location: profile.php");
            exit;
        }
    }
}

$pageStyles = ['style-auth.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
    <section class="auth-section">

        <div class="auth-header">
            <h1 class="auth-title">Регистрация</h1>
            <p class="auth-subtitle">Создайте аккаунт, чтобы оформить заказ</p>
        </div>

        <hr class="divider">

        <div class="auth-container">
            <form class="auth-form" method="POST">

                <?php if ($error): ?>
                    <p class="auth-error"><?= $error ?></p>
                <?php endif; ?>

                <div class="auth-field">
                <label>Имя</label>
                <input type="text" name="first_name" required>
                </div>

                <div class="auth-field">
                <label>Фамилия</label>
                <input type="text" name="last_name" required>
                </div>

                <div class="auth-field">
                <label>Email</label>
                <input type="email" name="email" required>
                </div>

                <div class="auth-field">
                <label>Пароль</label>
                <input type="password" name="password" required>
                </div>

                <div class="auth-field">
                <label>Подтвердите пароль</label>
                <input type="password" name="confirm" required>
                </div>

                <button type="submit" class="auth-submit">Создать аккаунт</button>

                <p class="auth-footer-text">
                    Уже есть аккаунт?
                    <a href="login.php">Войти</a>
                </p>

            </form>
        </div>

    </section>
</main>

<?php include_once 'footer.php'; ?>
