<?php

/** @var yii\web\View $this */

$this->title = 'Курсы валют';

$this->registerCss(<<<'CSS'
.currency-table {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
    gap: 6px;
}
.currency-tile {
    position: relative;
    aspect-ratio: 1 / 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--bs-border-color);
    border-radius: 8px;
    text-align: center;
    padding: 4px;
    overflow: hidden;
    cursor: pointer;
    user-select: none;
    transition: transform .12s ease, box-shadow .12s ease, border-color .12s ease;
}
.currency-tile:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
    z-index: 2;
}
.currency-tile.d-none { display: none !important; }
.currency-tile .tile-symbol { font-size: 1.2rem; font-weight: 800; line-height: 1.1; }
.currency-tile .tile-name   { font-size: .68rem; color: var(--bs-secondary-color); max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.currency-tile .tile-price  { font-size: .95rem; font-weight: 600; margin-top: 2px; }

/* Стрелка «из» — вправо, верхний правый угол */
.currency-tile .tile-arrow-from {
    position: absolute;
    top: 2px; right: 4px;
    font-size: 1.1rem;
    font-weight: 700;
    color: #198754;
    line-height: 1;
}
/* Стрелка «в» — влево, верхний левый угол */
.currency-tile .tile-arrow-to {
    position: absolute;
    top: 2px; left: 4px;
    font-size: 1.1rem;
    font-weight: 700;
    color: #0d6efd;
    line-height: 1;
}
.currency-tile.is-from { border-color: #198754; }
.currency-tile.is-to   { border-color: #0d6efd; }

#convert-panel {
    position: fixed;
    top: 50%;
    right: 16px;
    transform: translateY(-50%);
    width: min(340px, calc(100vw - 32px));
    z-index: 1050;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}
CSS);
?>
<div class="site-currencies mt-4">
    <h1 class="h3 fw-bold mb-2">Валюты</h1>
    <p class="text-body-secondary small mb-3">
        Кликните по валюте «из» (стрелка вправо), затем по валюте «в» (синяя стрелка влево) — появится кнопка.
    </p>
    <input id="currency-filter" type="text" class="form-control form-control-sm mb-3"
           placeholder="Фильтр: код или название…" autocomplete="off" spellcheck="false">
    <div id="currency-table" class="currency-table" aria-live="polite">
        <div class="text-body-secondary">Загрузка данных…</div>
    </div>

    <div id="convert-panel" class="mt-4 d-none">
        <div class="card card-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span id="convert-pair" class="fw-bold"></span>
                <label class="small text-body-secondary ms-2" for="convert-value">сумма:</label>
                <input id="convert-value" type="number" step="0.01" min="0" value="1.00"
                       class="form-control form-control-sm" style="max-width: 120px;">
                <button id="convert-button" type="button" class="btn btn-primary btn-sm">Посчитать</button>
            </div>
            <div id="convert-result" class="mt-3 d-none" aria-live="polite"></div>
        </div>
    </div>
</div>

<?php $this->registerJs(<<<'JS'
(function () {
    'use strict';

    const container = document.getElementById('currency-table');
    if (!container) {
        console.warn('[currencies] Контейнер #currency-table не найден на странице');
        return;
    }

    const panel = document.getElementById('convert-panel');
    const pairLabel = document.getElementById('convert-pair');
    const valueInput = document.getElementById('convert-value');
    const convertButton = document.getElementById('convert-button');
    const resultBox = document.getElementById('convert-result');
    const filterInput = document.getElementById('currency-filter');

    const formatter = window.Intl
        ? new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 })
        : null;

    // Числовой форматтер без валюты — для результата конвертации
    const numberFormatter = window.Intl
        ? new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 10 })
        : null;

    let bearerToken = null;
    // Первый клик — валюта «из», второй — «в»; клик по выбранной плитке снимает выбор
    let selection = { from: null, to: null };
    // Отрисованные плитки — фильтр ходит по ним без перезапроса API
    let renderedEntries = [];

    function make(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text != null) el.textContent = String(text);
        return el;
    }

    function renderError(message) {
        container.innerHTML = '';
        container.appendChild(make('div', 'alert alert-danger mb-0', message));
    }

    function renderNotice(message) {
        container.innerHTML = '';
        container.appendChild(make('div', 'alert alert-warning mb-0', message));
    }

    // Конверт {status, code, data} — достаём payload
    function unwrap(body) {
        if (body && typeof body === 'object' && !Array.isArray(body)
            && 'status' in body && 'data' in body
            && body.data && typeof body.data === 'object' && !Array.isArray(body.data)) {
            return body.data;
        }
        return body;
    }

    function extractNumber(value) {
        const n = Number(value);
        return Number.isFinite(n) ? n : null;
    }

    // Курс из элемента ответа: основной вариант — rate, остальное — запасные схемы
    function extractRate(item) {
        const candidates = [
            item && item.rate,
            item && item.quotes && item.quotes.USD && item.quotes.USD.price,
            item && item.quotes && item.quotes.USDT && item.quotes.USDT.price,
            item && item.price,
            item && item.priceUsd,
        ];
        for (let i = 0; i < candidates.length; i++) {
            const rate = extractNumber(candidates[i]);
            if (rate !== null) return rate;
        }
        return null;
    }

    function formatPrice(rate) {
        if (rate === null) return '—';
        return formatter ? formatter.format(rate) : rate.toFixed(2) + ' $';
    }

    // Показываем плитку, если она совпадает с фильтром ИЛИ выбрана как «из»/«в»
    function applyFilter() {
        const query = filterInput.value.trim().toLowerCase();
        container.querySelectorAll('.currency-tile').forEach(function (tile) {
            const symbol = (tile.dataset.currency || '').toLowerCase();
            const name = (tile.title || '').toLowerCase();
            const matches = query === '' || symbol.indexOf(query) !== -1 || name.indexOf(query) !== -1;
            const isSelected = tile.dataset.currency === selection.from || tile.dataset.currency === selection.to;
            tile.classList.toggle('d-none', !matches && !isSelected);
        });
    }

    function clearTileMarks() {
        container.querySelectorAll('.tile-arrow-from, .tile-arrow-to').forEach(function (el) { el.remove(); });
        container.querySelectorAll('.currency-tile.is-from').forEach(function (el) { el.classList.remove('is-from'); });
        container.querySelectorAll('.currency-tile.is-to').forEach(function (el) { el.classList.remove('is-to'); });
    }

    function updatePanel() {
        if (selection.from && selection.to) {
            pairLabel.textContent = selection.from + ' → ' + selection.to;
            panel.classList.remove('d-none');
            resultBox.classList.add('d-none');
        } else {
            panel.classList.add('d-none');
        }
        // Выбор изменился — пересчитываем фильтр: выбранные плитки не должны прятаться
        applyFilter();
    }

    function onTileClick(event) {
        const tile = event.currentTarget;
        const symbol = tile.dataset.currency;

        if (selection.from === symbol) {
            // Повторный клик по «из» — сбрасываем весь выбор
            selection = { from: null, to: null };
            clearTileMarks();
            updatePanel();
            return;
        }

        if (selection.to === symbol) {
            selection.to = null;
            clearTileMarks();
            markFrom();
            updatePanel();
            return;
        }

        if (!selection.from) {
            selection.from = symbol;
        } else if (!selection.to) {
            selection.to = symbol;
        } else {
            // Оба выбраны — начинаем заново с этой плитки
            selection = { from: symbol, to: null };
        }

        clearTileMarks();
        markFrom();
        markTo();
        updatePanel();
    }

    function markFrom() {
        if (!selection.from) return;
        const tile = container.querySelector('[data-currency="' + selection.from + '"]');
        if (!tile) return;
        tile.classList.add('is-from');
        tile.appendChild(make('span', 'tile-arrow-from', '→'));
    }

    function markTo() {
        if (!selection.to) return;
        const tile = container.querySelector('[data-currency="' + selection.to + '"]');
        if (!tile) return;
        tile.classList.add('is-to');
        tile.appendChild(make('span', 'tile-arrow-to', '←'));
    }

    function renderItems(entries) {
        container.innerHTML = '';
        renderedEntries = [];
        entries.forEach(function (entry) {
            const item = entry.item;
            if (!item || typeof item !== 'object') return;

            const symbol = entry.key != null ? String(entry.key) : (item.symbol != null ? String(item.symbol) : '—');
            const name = item.name != null ? String(item.name) : '';

            const tile = make('div', 'currency-tile');
            tile.dataset.currency = symbol;
            tile.title = name;
            tile.appendChild(make('span', 'tile-symbol', symbol));
            if (name) tile.appendChild(make('span', 'tile-name', name));
            tile.appendChild(make('span', 'tile-price', formatPrice(extractRate(item))));
            tile.addEventListener('click', onTileClick);
            container.appendChild(tile);
            renderedEntries.push(entry);
        });
        applyFilter();
    }

    function request(path, options) {
        return fetch(path, options).then(function (response) {
            if (response.status === 401) {
                throw new Error('Сессия истекла, обновите страницу (401)');
            }
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        });
    }

    function showResult(html, kind) {
        resultBox.className = 'mt-3 alert alert-' + kind;
        resultBox.innerHTML = html;
    }

    function runConvert() {
        if (!bearerToken) {
            showResult('Токен не получен — обновите страницу.', 'warning');
            return;
        }

        const value = extractNumber(valueInput.value);
        if (value === null || value <= 0) {
            showResult('Введите положительное значение суммы.', 'warning');
            return;
        }

        const query = new URLSearchParams({
            method: 'convert',
            currency_from: selection.from,
            currency_to: selection.to,
            value: String(value),
        });

        convertButton.disabled = true;
        resultBox.classList.remove('d-none');
        showResult('Считаем…', 'light');

        request('/api/v1?' + query.toString(), {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + bearerToken,
            },
            credentials: 'same-origin',
        }).then(function (body) {
            if (!body || body.status !== 'success') {
                const message = body && body.message ? body.message : 'Неизвестная ошибка';
                throw new Error(message);
            }

            const data = unwrap(body) || {};
            const fmt = function (n) {
                const num = extractNumber(n);
                if (num === null) return String(n);
                return numberFormatter ? numberFormatter.format(num) : String(num);
            };

            showResult(
                '<strong>' + fmt(data.value) + ' ' + data.currency_from + ' = '
                + fmt(data.converted_value) + ' ' + data.currency_to + '</strong>'
                + ' <span class="text-body-secondary">(курс: ' + fmt(data.rate) + ')</span>',
                'success'
            );
        }).catch(function (error) {
            console.error('[convert]', error);
            showResult('Не удалось выполнить конвертацию: ' + error.message, 'danger');
        }).finally(function () {
            convertButton.disabled = false;
        });
    }

    filterInput.addEventListener('input', applyFilter);

    // --- Шаг 1: обмен сессионной куки на Bearer-токен ---
    fetch('/api/v1/token', {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin',
    }).then(function (response) {
        if (response.status === 401) {
            throw new Error('Требуется вход в систему');
        }
        if (!response.ok) {
            throw new Error('Не удалось получить токен (HTTP ' + response.status + ')');
        }
        return response.json();
    }).then(function (body) {
        const token = body && body.token != null ? String(body.token) : '';
        if (!token) {
            throw new Error('Сервер не вернул токен');
        }
        bearerToken = token;
        sessionStorage.setItem('apiBearerToken', token);

        return fetch('/api/v1?method=tickets', {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + token,
            },
            credentials: 'same-origin',
        });
    }).then(function (response) {
        if (response.status === 401) {
            throw new Error('Токен не принят сервером (401)');
        }
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        return response.json();
    }).then(function (body) {
        if (!body || body.status !== 'success') {
            const message = body && body.message ? body.message : 'Сервер вернул ошибку';
            renderError('Не удалось загрузить курсы: ' + message);
            return;
        }

        const payload = unwrap(body);
        if (payload == null) {
            renderError('Пустой ответ сервера');
            return;
        }

        let entries;
        if (Array.isArray(payload)) {
            entries = payload.map(function (item, index) { return { key: item && item.symbol, item: item, index: index }; });
        } else if (typeof payload === 'object') {
            // Ключи объекта data — и есть символы валют
            entries = Object.keys(payload).map(function (key, index) { return { key: key, item: payload[key], index: index }; });
        } else {
            renderError('Неизвестный формат ответа');
            return;
        }

        if (!entries.length) {
            renderError('Нет данных для отображения');
            return;
        }

        // Сортировка по курсу: от меньшего к большему; без курса — в конец, порядок сохраняется
        entries = entries
            .map(function (entry, index) { return { entry: entry, rate: extractRate(entry.item), index: index }; })
            .sort(function (a, b) {
                if (a.rate === null && b.rate === null) return a.index - b.index;
                if (a.rate === null) return 1;
                if (b.rate === null) return -1;
                if (a.rate !== b.rate) return a.rate - b.rate;
                return a.index - b.index;
            })
            .map(function (wrapped) { return wrapped.entry; });

        renderItems(entries);
        convertButton.addEventListener('click', runConvert);
    }).catch(function (error) {
        console.error('[currencies]', error);

        // 401 при получении токена — не ошибка загрузки, а «войдите»
        if (/вход|401/.test(error.message)) {
            renderNotice('Вы не авторизованы. Войдите, чтобы увидеть курсы валют.');
            return;
        }

        renderError('Не удалось загрузить курсы: ' + error.message);
    });
})();
JS, \yii\web\View::POS_READY);