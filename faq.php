<?php
include_once 'core.php';
$pageStyles = ['style-faq.css', 'style.css'];
include_once 'header.php';

// Открыть нужную тему по якорю из GET
$openSection = $_GET['s'] ?? '';
?>

<main class="main">
<section class="faq-section">

  <!-- БОКОВОЕ МЕНЮ -->
  <aside class="faq-sidebar">
    <input class="faq-search" type="text" placeholder="Поиск..." oninput="searchFaq(this.value)">
    <nav class="faq-nav" id="faq-nav">
      <a class="faq-nav-item active" href="#about"       onclick="switchSection('about',this)">О нас</a>
      <a class="faq-nav-item"        href="#contacts"    onclick="switchSection('contacts',this)">Контакты</a>
      <a class="faq-nav-item"        href="#production"  onclick="switchSection('production',this)">Производство</a>
      <a class="faq-nav-item"        href="#wholesale"   onclick="switchSection('wholesale',this)">Опт и мерч</a>
      <hr class="faq-nav-divider">
      <a class="faq-nav-item"        href="#payment"     onclick="switchSection('payment',this)">Оплата</a>
      <a class="faq-nav-item"        href="#delivery"    onclick="switchSection('delivery',this)">Доставка</a>
      <a class="faq-nav-item"        href="#faq-page"    onclick="switchSection('faq-page',this)">Вопросы и ответы</a>
      <a class="faq-nav-item"        href="#privacy"     onclick="switchSection('privacy',this)">Персональные данные</a>
    </nav>
  </aside>

  <!-- КОНТЕНТ -->
  <div class="faq-content">

    <!-- О НАС -->
    <div class="faq-panel active" id="panel-about">
      <h1 class="faq-title">О нас</h1>
      <p class="faq-lead">MADE IN OMSK — бренд авторской одежды из Омска. Мы создаём вещи с характером: каждый принт рождается здесь, в нашем городе.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Кто стоит за брендом?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Небольшая команда из Омска, влюблённая в свой город. Мы сами придумываем дизайны, сами их печатаем и сами отвечаем за качество каждого изделия.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Где вы находитесь?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>г. Омск, ул. Ленина 10. Приходите на самовывоз или просто чтобы познакомиться вживую.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Вы делаете только одежду?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Основной ассортимент — это футболки, худи и кепки. Также делаем значки, наклейки и сувениры с омской символикой. Периодически выпускаем лимитированные коллаборации.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- КОНТАКТЫ -->
    <div class="faq-panel" id="panel-contacts">
      <h1 class="faq-title">Контакты</h1>
      <p class="faq-lead">Мы всегда на связи — пишите, звоните или приходите.</p>
      <div class="faq-contacts-grid">
        <div class="faq-contact-card">
          <p class="faq-contact-label">Телефон</p>
          <a class="faq-contact-val" href="tel:+79620480833">+7 (962) 048-08-33</a>
        </div>
        <div class="faq-contact-card">
          <p class="faq-contact-label">Telegram</p>
          <a class="faq-contact-val" href="https://t.me/madeinomsk_of" target="_blank">@madeinomsk</a>
        </div>
        <div class="faq-contact-card">
          <p class="faq-contact-label">ВКонтакте</p>
          <a class="faq-contact-val" href="https://vk.com/" target="_blank">vk.com/madeinomsk</a>
        </div>
        <div class="faq-contact-card">
          <p class="faq-contact-label">Адрес</p>
          <p class="faq-contact-val">г. Омск, ул. Ленина 10</p>
        </div>
        <div class="faq-contact-card">
          <p class="faq-contact-label">Режим работы</p>
          <p class="faq-contact-val">Пн–Пт: 10:00–19:00<br>Сб: 11:00–17:00</p>
        </div>
        <div class="faq-contact-card">
          <p class="faq-contact-label">Email</p>
          <a class="faq-contact-val" href="mailto:hello@madeinomsk.ru">hello@madeinomsk.ru</a>
        </div>
      </div>
    </div>

    <!-- ПРОИЗВОДСТВО -->
    <div class="faq-panel" id="panel-production">
      <h1 class="faq-title">Производство</h1>
      <p class="faq-lead">Всё делается руками — от эскиза до упаковки. Никаких посредников и безликих фабрик.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Из чего сделана одежда?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Используем плотный хлопок от 180 г/м² и хлопково-полиэстерные смеси. Каждый материал проходит проверку на усадку и цветостойкость до запуска в производство.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Как наносится принт?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Применяем шелкографию для тиражных моделей и DTF-печать для мелких партий и спецзаказов. Оба метода дают яркий, стойкий результат — принт выдерживает десятки стирок без потери цвета.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Сколько времени занимает изготовление?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Стандартный заказ из наличия отправляется в течение 1–2 рабочих дней. Индивидуальные заказы и мерч — от 7 до 14 рабочих дней в зависимости от тиража.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Делаете ли вы кастомные вещи?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да. Напишите нам в Telegram или на почту с описанием идеи — обсудим тираж, материал, нанесение и стоимость.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ОПТ И МЕРЧ -->
    <div class="faq-panel" id="panel-wholesale">
      <h1 class="faq-title">Опт и мерч</h1>
      <p class="faq-lead">Работаем с организациями, командами и мероприятиями — делаем мерч под ключ.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Какой минимальный тираж?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>От 10 единиц одного артикула. При тираже от 50 штук действуют оптовые скидки — уточняйте условия при заказе.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Предоставляете ли вы макеты?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да, после согласования заказа высылаем цифровой макет для утверждения. Печать начинается только после вашего подтверждения.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Можно ли разместить свой логотип?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Конечно. Предоставьте файл в векторном формате (AI, SVG, EPS) или качественный растр от 300 dpi — сделаем всё аккуратно.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ОПЛАТА -->
    <div class="faq-panel" id="panel-payment">
      <h1 class="faq-title">Оплата</h1>
      <p class="faq-lead">Несколько удобных способов — выбирайте любой.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Какие способы оплаты доступны?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Банковская карта (Visa, Mastercard, МИР), оплата через СБП, а также наличными при самовывозе или получении курьеру.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Оплата производится сразу или после получения?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>При онлайн-заказе оплата производится при оформлении. При самовывозе и курьерской доставке возможна оплата при получении наличными.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Безопасно ли вводить данные карты?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да. Платёжные данные передаются напрямую в банк через защищённый протокол — мы не храним и не видим реквизиты вашей карты.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Выдаёте ли вы чек?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да, электронный чек отправляется на email, указанный при заказе, в течение нескольких минут после оплаты.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ДОСТАВКА -->
    <div class="faq-panel" id="panel-delivery">
      <h1 class="faq-title">Доставка</h1>
      <p class="faq-lead">Отправляем по всей России. Самовывоз — бесплатно.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Какие варианты доставки есть?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Три варианта: <strong>самовывоз</strong> из Омска (бесплатно), <strong>курьер</strong> по городу (300 ₽), <strong>Почта России</strong> по всей стране (250 ₽, срок 5–14 дней).</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Как отследить посылку?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>После отправки вам придёт трек-номер на email. Отслеживание доступно на сайте pochta.ru.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Сколько ждать доставку по городу?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Курьерская доставка по Омску — 1–2 рабочих дня после подтверждения заказа. Время доставки согласовывается отдельно.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Что делать если товар пришёл повреждённым?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Сфотографируйте упаковку и товар и напишите нам в течение 48 часов с момента получения — разберёмся и заменим или вернём деньги.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ВОПРОСЫ И ОТВЕТЫ -->
    <div class="faq-panel" id="panel-faq-page">
      <h1 class="faq-title">Вопросы и ответы</h1>
      <p class="faq-lead">Самые частые вопросы от покупателей.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Как выбрать размер?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>На каждой карточке товара есть таблица размеров. Наша одежда — оверсайз-крой, поэтому если вы между размерами, берите меньший.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Можно ли вернуть или обменять товар?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да, в течение 14 дней с момента получения, если товар не был в использовании и сохранены бирки. Обратитесь к нам — оформим обмен или возврат.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Как ухаживать за изделиями?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Стирка при температуре до 30°С в щадящем режиме, без отбеливателей. Сушить без прямых солнечных лучей, гладить с изнанки при температуре не выше 110°С.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Есть ли программа лояльности?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да, постоянные покупатели получают скидки и ранний доступ к новым коллекциям. Подробности — в личном кабинете после первой покупки.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Не нашёл ответа на свой вопрос — что делать?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Напишите нам в Telegram или на почту hello@madeinomsk.ru — ответим в течение нескольких часов в рабочее время.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ПЕРСОНАЛЬНЫЕ ДАННЫЕ -->
    <div class="faq-panel" id="panel-privacy">
      <h1 class="faq-title">Персональные данные</h1>
      <p class="faq-lead">Мы бережно относимся к вашим данным и не передаём их третьим лицам.</p>
      <div class="faq-items">
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Какие данные вы собираете?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Имя, фамилию, email, телефон и адрес доставки — только то, что необходимо для оформления и отправки заказа.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Передаёте ли вы данные третьим лицам?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Нет. Данные используются исключительно для выполнения вашего заказа и улучшения сервиса. Мы не продаём и не передаём личную информацию рекламным партнёрам.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Как удалить свои данные?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Напишите запрос на hello@madeinomsk.ru с темой «Удаление аккаунта» — удалим все ваши данные в течение 3 рабочих дней.</p>
          </div>
        </div>
        <div class="faq-item">
          <button class="faq-q" onclick="toggleFaq(this)">
            <span>Используете ли вы cookies?</span><span class="faq-arrow">▶</span>
          </button>
          <div class="faq-a">
            <p>Да, для работы корзины и авторизации. Аналитические куки используются только в анонимизированном виде.</p>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>
</main>

<?php include_once 'footer.php'; ?>

<script>
// Открыть нужную секцию по GET-параметру
const initSection = '<?= htmlspecialchars($openSection) ?>';
if (initSection) {
  const btn = document.querySelector(`.faq-nav-item[href="#${initSection}"]`);
  if (btn) switchSection(initSection, btn);
}

function switchSection(id, link) {
  document.querySelectorAll('.faq-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.faq-nav-item').forEach(a => a.classList.remove('active'));
  const panel = document.getElementById('panel-' + id);
  if (panel) panel.classList.add('active');
  if (link)  link.classList.add('active');
  history.replaceState(null, '', '?s=' + id);
}

function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  const isOpen = item.classList.contains('open');
  // Закрыть все в этой группе
  btn.closest('.faq-items').querySelectorAll('.faq-item.open').forEach(i => i.classList.remove('open'));
  if (!isOpen) item.classList.add('open');
}

function searchFaq(q) {
  const query = q.toLowerCase().trim();
  document.querySelectorAll('.faq-nav-item').forEach(a => {
    const matches = a.textContent.toLowerCase().includes(query);
    a.style.display = (!query || matches) ? '' : 'none';
  });
  if (!query) return;
  // Найти первый подходящий пункт в вопросах
  document.querySelectorAll('.faq-item').forEach(item => {
    const text = item.querySelector('.faq-q span').textContent.toLowerCase();
    const answer = item.querySelector('.faq-a').textContent.toLowerCase();
    if (text.includes(query) || answer.includes(query)) {
      item.closest('.faq-panel').classList.add('active');
      item.classList.add('open');
    }
  });
}
</script>