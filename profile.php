<?php
include_once 'core.php';

// Только для авторизованных
if (!isAuth()) {
    header("Location: login.php");
    exit;
}

$user = getUser();

$pageStyles = ['style-profile.css', 'style.css'];
include_once 'header.php';
?>

<main class="main">
  <section class="profile-section">

    <!-- САЙДБАР -->
    <aside class="profile-sidebar">
      <button class="sidebar-link active" onclick="switchTab('personal', this)">Личные данные</button>
      <button class="sidebar-link" onclick="switchTab('orders', this)">Заказы</button>
      <button class="sidebar-link" onclick="switchTab('payment', this)">Способы оплаты</button>
      <button class="sidebar-link" onclick="switchTab('address', this)">Адреса</button>
      <button class="sidebar-link" onclick="switchTab('favorites', this)">Избранное</button>
      <button class="sidebar-logout" onclick="logout()">Выйти</button>
    </aside>

    <!-- КОНТЕНТ -->
    <div class="profile-content">

      <!-- ЛИЧНЫЕ ДАННЫЕ -->
      <div class="tab-panel active" id="tab-personal">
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
              <input class="form-input" type="password" name="current_password" id="cur-pass">
              <button class="input-toggle" type="button" onclick="togglePass('cur-pass',this)">
                👁
              </button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Новый пароль</label>
            <div class="input-wrap">
              <input class="form-input" type="password" name="new_password" id="new-pass">
              <button class="input-toggle" type="button" onclick="togglePass('new-pass',this)">
                👁
              </button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Подтвердите новый пароль</label>
            <div class="input-wrap">
              <input class="form-input" type="password" name="repeat_password" id="rep-pass">
              <button class="input-toggle" type="button" onclick="togglePass('rep-pass',this)">
                👁
              </button>
            </div>
          </div>

          <button class="btn-save" type="submit">Сохранить</button>

        </form>
      </div>

      <!-- ЗАКАЗЫ -->
      <div class="tab-panel" id="tab-orders">
        <p>История заказов появится позже</p>
      </div>

      <!-- СПОСОБЫ ОПЛАТЫ -->
      <div class="tab-panel" id="tab-payment">
        <p>Добавление карт появится позже</p>
      </div>

      <!-- АДРЕСА -->
      <div class="tab-panel" id="tab-address">
        <p>Список адресов появится позже</p>
      </div>

      <!-- ИЗБРАННОЕ -->
      <div class="tab-panel" id="tab-favorites">
        <p>Избранное появится позже</p>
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

function togglePass(id, btn) {
  const input = document.getElementById(id);
  input.type = input.type === "password" ? "text" : "password";
}

function logout() {
  window.location = "logout.php";
}
</script>
