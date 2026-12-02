(function () {
    var STORAGE_KEY = 'gidrodel_cookie_ok';
    var COUNTER_ID = 87441278;

    function isAccepted() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function setAccepted() {
        try {
            window.localStorage.setItem(STORAGE_KEY, '1');
        } catch (e) {}
    }

    function showCookieBanner() {
        if (isAccepted() || document.getElementById('cookie-banner')) return;

        var banner = document.createElement('div');
        banner.id = 'cookie-banner';
        banner.className = 'cookie-banner';
        banner.setAttribute('role', 'region');
        banner.setAttribute('aria-label', 'Уведомление о файлах cookie');
        banner.innerHTML =
            '<p class="cookie-banner__text">Мы используем файлы cookie и Яндекс.Метрику для работы и улучшения сайта. ' +
            'Продолжая пользоваться сайтом, вы соглашаетесь с ' +
            '<a href="privacy.html" class="cookie-banner__link">Политикой конфиденциальности</a>.</p>' +
            '<button type="button" class="cookie-banner__btn">Хорошо</button>';

        var btn = banner.querySelector('.cookie-banner__btn');
        btn.addEventListener('click', function () {
            setAccepted();
            banner.remove();
        });

        document.body.appendChild(banner);
    }

    function sendGoal(name) {
        if (typeof window.ym === 'function') {
            try {
                window.ym(COUNTER_ID, 'reachGoal', name);
            } catch (e) {}
        }
    }

    function bindGoals() {
        document.addEventListener('click', function (e) {
            var link = e.target && e.target.closest ? e.target.closest('a') : null;
            if (!link) return;
            var href = link.getAttribute('href') || '';
            if (href.indexOf('tel:') === 0) {
                sendGoal('click_phone');
            } else if (href.indexOf('t.me/') !== -1) {
                sendGoal('click_telegram');
            }
        });

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (form && form.tagName === 'FORM' && (form.getAttribute('action') || '').indexOf('send.php') !== -1) {
                sendGoal('form_submit');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            showCookieBanner();
            bindGoals();
        });
    } else {
        showCookieBanner();
        bindGoals();
    }
})();
