(function () {
    'use strict';

    var ICONS = {
        cup: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M4 5h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V5zm12 2h2a3 3 0 0 1 0 6h-2v-2h2a1 1 0 0 0 0-2h-2V7zM3 19h14v2H3v-2z"/></svg>',
        heart: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',
        flag: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M5 3v18h2v-7h5.6l.4 2h6V5h-5.6L13 3H5z"/></svg>',
        star: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/></svg>',
        home: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6H11v6H6v-9H3l9-8z"/></svg>',
        key: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M7 14a5 5 0 1 1 4.9-6H22v4h-2v3h-3v-3h-5.1A5 5 0 0 1 7 14zm0-7a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>'
    };

    var ICON_TITLES = {
        cup: 'Чашка',
        heart: 'Сердце',
        flag: 'Флаг',
        star: 'Звезда',
        home: 'Дом',
        key: 'Ключ'
    };

    function formatRuPhone(rawValue) {
        var digits = String(rawValue || '').replace(/\D+/g, '');
        if (!digits) return '';
        if (digits[0] === '8' || digits[0] === '7') {
            digits = digits.slice(1);
        }
        digits = digits.slice(0, 10);
        var res = '+7';
        if (digits.length > 0) {
            res += ' (' + digits.slice(0, 3);
        }
        if (digits.length >= 3) {
            res += ')';
        }
        if (digits.length > 3) {
            res += ' ' + digits.slice(3, 6);
        }
        if (digits.length > 6) {
            res += '-' + digits.slice(6, 8);
        }
        if (digits.length > 8) {
            res += '-' + digits.slice(8, 10);
        }
        return res;
    }

    function getPhoneDigits(val) {
        return String(val || '').replace(/\D+/g, '');
    }

    function injectStyles() {
        if (document.getElementById('gd-form-guard-css')) return;
        var style = document.createElement('style');
        style.id = 'gd-form-guard-css';
        style.textContent =
            '.gd-cap-box{border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;background:#f9fafb;margin-top:8px;}' +
            '.gd-cap-box.gd-cap-err{border-color:#dc2626;background:#fef2f2;}' +
            '.gd-cap-head{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:#374151;margin-bottom:8px;}' +
            '.gd-cap-refresh{background:none;border:0;color:#0073ad;cursor:pointer;font-size:12px;padding:2px 4px;text-decoration:underline;}' +
            '.gd-cap-icons{display:flex;align-items:center;gap:10px;}' +
            '.gd-cap-btn{display:inline-flex;align-items:center;justify-content:center;width:46px;height:42px;border:2px solid #d1d5db;border-radius:8px;background:#fff;color:#1f2937;cursor:pointer;transition:border-color .15s,background-color .15s,color .15s;}' +
            '.gd-cap-btn:hover{border-color:#0073ad;color:#0073ad;}' +
            '.gd-cap-btn.is-selected{border-color:#0073ad;background:#e0f2fe;color:#0073ad;}' +
            '.gd-cap-msg{font-size:12px;color:#dc2626;margin-top:6px;display:none;}';
        document.head.appendChild(style);
    }

    function initPhoneInput(phoneInput) {
        if (!phoneInput) return;
        phoneInput.setAttribute('inputmode', 'tel');
        phoneInput.setAttribute('autocomplete', 'tel');
        phoneInput.setAttribute('maxlength', '18');

        phoneInput.addEventListener('focus', function () {
            if (!phoneInput.value.trim()) {
                phoneInput.value = '+7 (';
            }
        });

        phoneInput.addEventListener('blur', function () {
            if (phoneInput.value === '+7 (' || phoneInput.value === '+7') {
                phoneInput.value = '';
            }
        });

        phoneInput.addEventListener('input', function () {
            phoneInput.setCustomValidity('');
            var digits = getPhoneDigits(phoneInput.value);
            if (!digits || (digits === '7' && phoneInput.value.length <= 4)) {
                phoneInput.value = phoneInput.value.length <= 2 ? '' : '+7 (';
                return;
            }
            phoneInput.value = formatRuPhone(phoneInput.value);
        });
    }

    function initForm(form) {
        var phoneInput = form.querySelector('input[name="phone"]');
        initPhoneInput(phoneInput);

        var submitBtn = form.querySelector('button[type="submit"]');
        if (!submitBtn) return;

        var capBox = document.createElement('div');
        capBox.className = 'gd-cap-box';
        capBox.innerHTML =
            '<div class="gd-cap-head">' +
            '<span>Пожалуйста, докажите, что вы человек, выбрав: <strong data-cap-prompt>нажмите для проверки</strong></span>' +
            '<button type="button" class="gd-cap-refresh" title="Обновить задание">Обновить</button>' +
            '</div>' +
            '<div class="gd-cap-icons" data-cap-icons></div>' +
            '<div class="gd-cap-msg" data-cap-msg></div>' +
            '<input type="hidden" name="captcha_token" value="">' +
            '<input type="hidden" name="captcha_choice" value="">';

        submitBtn.parentNode.insertBefore(capBox, submitBtn);

        var promptEl = capBox.querySelector('[data-cap-prompt]');
        var iconsEl = capBox.querySelector('[data-cap-icons]');
        var msgEl = capBox.querySelector('[data-cap-msg]');
        var refreshBtn = capBox.querySelector('.gd-cap-refresh');
        var tokenInput = capBox.querySelector('input[name="captcha_token"]');
        var choiceInput = capBox.querySelector('input[name="captcha_choice"]');

        var loaded = false;
        var loading = false;

        function showCapError(text) {
            capBox.classList.add('gd-cap-err');
            msgEl.textContent = text;
            msgEl.style.display = 'block';
        }

        function clearCapError() {
            capBox.classList.remove('gd-cap-err');
            msgEl.style.display = 'none';
            msgEl.textContent = '';
        }

        function renderOptions(options) {
            iconsEl.innerHTML = '';
            options.forEach(function (key) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'gd-cap-btn';
                btn.setAttribute('aria-label', ICON_TITLES[key] || key);
                btn.setAttribute('title', ICON_TITLES[key] || key);
                btn.innerHTML = ICONS[key] || '';
                btn.addEventListener('click', function () {
                    clearCapError();
                    choiceInput.value = key;
                    var all = iconsEl.querySelectorAll('.gd-cap-btn');
                    for (var i = 0; i < all.length; i++) {
                        all[i].classList.remove('is-selected');
                    }
                    btn.classList.add('is-selected');
                });
                iconsEl.appendChild(btn);
            });
        }

        function loadCaptcha(force) {
            if (loading || (loaded && !force)) return;
            loading = true;
            clearCapError();
            choiceInput.value = '';
            tokenInput.value = '';
            promptEl.textContent = 'загрузка...';

            fetch('captcha.php?t=' + Date.now(), { cache: 'no-store' })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    if (!data || !data.token || !Array.isArray(data.options)) {
                        throw new Error('Bad data');
                    }
                    loaded = true;
                    tokenInput.value = data.token;
                    promptEl.textContent = data.prompt;
                    renderOptions(data.options);
                })
                .catch(function () {
                    loaded = false;
                    promptEl.textContent = 'ошибка загрузки';
                    showCapError('Не удалось загрузить проверку. Нажмите «Обновить».');
                })
                .finally(function () {
                    loading = false;
                });
        }

        form.addEventListener('focusin', function () { loadCaptcha(false); });
        form.addEventListener('pointerdown', function () { loadCaptcha(false); });
        refreshBtn.addEventListener('click', function () { loadCaptcha(true); });

        form.addEventListener('submit', function (e) {
            if (phoneInput) {
                var digits = getPhoneDigits(phoneInput.value);
                if (digits.length !== 11) {
                    e.preventDefault();
                    phoneInput.setCustomValidity('Введите полный номер телефона из 11 цифр, например +7 (812) 924-60-44');
                    phoneInput.reportValidity();
                    phoneInput.focus();
                    return;
                }
                phoneInput.setCustomValidity('');
            }

            if (!loaded || !tokenInput.value) {
                e.preventDefault();
                loadCaptcha(true);
                showCapError('Дождитесь загрузки проверки и выберите нужную иконку.');
                return;
            }

            if (!choiceInput.value) {
                e.preventDefault();
                showCapError('Выберите иконку, указанную в задании.');
            }
        });
    }

    function initAll() {
        injectStyles();
        var forms = document.querySelectorAll('form[action="send.php"]');
        for (var i = 0; i < forms.length; i++) {
            initForm(forms[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
