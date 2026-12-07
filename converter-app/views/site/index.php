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
    transition: transform .12s ease, box-shadow .12s ease;
}
.currency-tile:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
    z-index: 2;
}
.currency-tile .tile-index {
    position: absolute;
    top: 4px; left: 6px;
    font-size: .65rem;
    color: var(--bs-secondary-color);
}
.currency-tile .tile-symbol { font-size: 2rem; font-weight: 800; line-height: 1.1; }
.currency-tile .tile-name   { font-size: .68rem; color: var(--bs-secondary-color); max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.currency-tile .tile-price  { font-size: .95rem; font-weight: 600; margin-top: 2px; }
CSS);
?>
<div class="site-currencies mt-4">
    <h1 class="h3 fw-bold mb-4">Валюты</h1>
    <div id="currency-table" class="currency-table" aria-live="polite">
        <div class="text-body-secondary">Загрузка данных…</div>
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

    const formatter = window.Intl
        ? new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 })
        : null;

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

    function extractNumber(value) {
        const n = Number(value);
        return Number.isFinite(n) ? n : null;
    }

    function extractPrice(item) {
        const candidates = [
            item && item.quotes && item.quotes.USD && item.quotes.USD.price,
            item && item.quotes && item.quotes.USDT && item.quotes.USDT.price,
            item && item.price,
            item && item.priceUsd,
        ];
        for (let i = 0; i < candidates.length; i++) {
            const price = extractNumber(candidates[i]);
            if (price !== null) return price;
        }
        return null;
    }

    function formatPrice(price) {
        if (price === null) return '—';
        return formatter ? formatter.format(price) : price.toFixed(2) + ' $';
    }

    function renderItems(items) {
        container.innerHTML = '';
        items.forEach(function (item, index) {
            if (!item || typeof item !== 'object') return;

            const symbol = item.symbol != null ? String(item.symbol) : '—';
            const name = item.name != null ? String(item.name) : '';

            const tile = make('div', 'currency-tile');
            tile.title = name;
            tile.appendChild(make('span', 'tile-index', index + 1));
            tile.appendChild(make('span', 'tile-symbol', symbol));
            if (name) tile.appendChild(make('span', 'tile-name', name));
            tile.appendChild(make('span', 'tile-price', formatPrice(extractPrice(item))));
            container.appendChild(tile);
        });
    }

    // --- Шаг 1: обмен сессионной куки на Bearer-токен ---
    function fetchToken() {
        return fetch('/api/v1/token', {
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
            return token;
        });
    }

    // --- Шаг 2: запрос к API с Bearer ---
    function fetchTickets(token) {
        return fetch('/api/v1?method=tickets', {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + token,
            },
            credentials: 'same-origin',
        }).then(function (response) {
            if (response.status === 401) {
                throw new Error('Токен не принят сервером (401)');
            }
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        });
    }

    fetchToken()
        .then(fetchTickets)
        .then(function (data) {
            if (data == null) {
                renderError('Пустой ответ сервера');
                return;
            }

            let items;
            if (Array.isArray(data)) {
                items = data;
            } else if (Array.isArray(data.data)) {
                items = data.data;
            } else if (typeof data === 'object') {
                items = Object.values(data);
            } else {
                renderError('Неизвестный формат ответа');
                return;
            }

            if (!items.length) {
                renderError('Нет данных для отображения');
                return;
            }

            renderItems(items);
        })
        .catch(function (error) {
            console.error('[currencies]', error);

            // 401/403 при получении токена — не ошибка загрузки, а «войдите»
            if (/вход|401/.test(error.message)) {
                renderNotice('Вы не авторизованы. Войдите, чтобы увидеть курсы валют.');
                return;
            }

            renderError('Не удалось загрузить курсы: ' + error.message);
        });
})();
JS, \yii\web\View::POS_READY);