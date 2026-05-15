<footer class="footer">
        <div class="footer-blocks">
            <div class="footer-links-block">
                <h1>
                    Контакты
                </h1>
            </div>
            <div class="footer-links-block">
                <p>+7 (962) 048 08 33</p>
                <a href=""><img src="assets/res/tg.svg" alt=""></a>
                <a href="https://t.me/madeinomsk_of" target="_blank"><img src="assets/res/vk.svg" alt=""></a>
            </div>

        </div>
        <div class="footer-blocks">
            <div class="footer-links2">
                <h2>Компания</h2>
                <ul>
                    <li><a href="">О нас</a></li>
                    <li><a href="">Контакты</a></li>
                    <li><a href="">Производство</a></li>
                    <li><a href="">Опт и мерч</a></li>
                </ul>
            </div>
            <div class="footer-links2">
                <h2>Информация</h2>
                <ul>
                    <li><a href="">Оплата</a></li>
                    <li><a href="">Доставка</a></li>
                    <li><a href="">Вопросы и ответы</a></li>
                    <li><a href="">Персональные данные</a></li>
                </ul>
            </div>
        </div>
    </footer>
    <script src="assets/js/main.js"></script>
<script>
function toggleMenu() {
    var nav = document.getElementById("mobile-nav");
    var btn = document.getElementById("burger-btn");
    nav.classList.toggle("open");
    btn.classList.toggle("open");
}
document.addEventListener("click", function(e) {
    var nav = document.getElementById("mobile-nav");
    var btn = document.getElementById("burger-btn");
    if (nav && btn && !nav.contains(e.target) && !btn.contains(e.target)) {
        nav.classList.remove("open");
        btn.classList.remove("open");
    }
});
</script>
</body>
</html>