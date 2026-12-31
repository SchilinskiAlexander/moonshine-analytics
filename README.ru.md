# moonshine-analytics

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Аналитика для магазина на MoonShine (`schilinskialexander/moonshine-shop`) в [MoonShine](https://getmoonshine.app) v5 (Laravel 13). Графики построены на [`moonshine/apexcharts`](https://github.com/moonshine-software/apexcharts).

![moonshine-analytics: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics.png)

![moonshine-analytics: Снимок экрана 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics-sales.png)

## Страницы (меню «Аналитика»)

| Страница | Содержание |
|---|---|
| Обзор | Выручка за сегодня, этот месяц и этот год со сравнением, выручка за последние 12 месяцев в сравнении с прошлым годом, неоплаченные заказы, последние заказы, виджеты других плагинов |
| Выручка и заказы | Суммы с НДС и без НДС, количество, средний чек, динамика в сравнении с прошлым годом, доля отмен, возвраты средств, распределение по статусам |
| Платежи | Сумма и количество по способам оплаты, неоплаченные заказы и просроченные платежи, неудавшиеся платежи |
| Товары и категории | Хиты продаж, выручка по основным категориям и подкатегориям, сезонность, виды товаров, купоны |
| Клиенты | Новые и постоянные клиенты, доля повторных покупок, лучшие клиенты, заказы гостей и из личного кабинета, страны |
| Налоги и экспорт | НДС по ставкам и месяцам на основе счетов, экспорт в CSV |

На всех страницах, кроме обзора, можно выбрать период (готовые варианты или даты «с» и «по») и группировку по дням, неделям, месяцам или годам. Значения сравниваются с предыдущим периодом (для месяца, квартала и года — по календарю, например 1–18 ноября с 1–18 октября) и с прошлым годом.

### Термины

- **Выручка**: оплаченные заказы по дате оплаты за вычетом возвратов средств по дате возврата. Налоговая часть возврата рассчитывается пропорционально заказу.
- **Сумма заказов**: оформленные заказы по дате заказа, без отмененных и неудавшихся.
- **Клиент**: личный кабинет, а для заказов гостей — адрес e-mail. Новый клиент = первый оплаченный заказ в выбранном периоде.
- **НДС**: на основе счетов и сторнирующих счетов по дате счета (требуется `moonshine-invoices`).

### Экспорт в CSV

`/admin/auswertungen/export/{orders|invoices|tax}` с теми же параметрами периода, что и на страницах. UTF-8 с BOM, точка с запятой, десятичная запятая, файлы открываются прямо в Excel. Только для администраторов, выполнивших вход.

## Установка

```bash
composer require schilinskialexander/moonshine-analytics
```

Чтобы использовать обзор как стартовую страницу админ-панели, укажите его в `config/moonshine.php`:

```php
'pages' => [
    'dashboard' => \SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\DashboardPage::class,
],
```

### Настройка

| Ключ | По умолчанию | Значение |
|---|---|---|
| `first_year` (`ANALYTICS_FIRST_YEAR`) | 2021 | Начало периода «Все время» |
| `overdue_after_days` (`ANALYTICS_OVERDUE_AFTER_DAYS`) | 14 | Через сколько дней неоплаченные заказы считаются просроченными |
| `cache_minutes` (`ANALYTICS_CACHE_MINUTES`) | 10 | Кеширование отчетов в минутах, 0 = выключено |

### Расширение обзора

Другие плагины могут выводить виджеты на странице обзора. Для этого создайте класс, реализующий `SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget`, и зарегистрируйте его с тегом `moonshine-analytics.dashboard`:

```php
$this->app->tag([MeinWidget::class], 'moonshine-analytics.dashboard');
```

### Публикация файлов (необязательно)

```bash
php artisan vendor:publish --tag=moonshine-analytics-config
php artisan vendor:publish --tag=moonshine-analytics-lang
php artisan vendor:publish --tag=moonshine-analytics-views
```

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | обязателен |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.ru.md) | Переводимые поля, slug и языковые префиксы | обязателен |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.ru.md) | Счета и сторнирующие счета в PDF | необязателен |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.ru.md) | Участие в выручке с ежемесячными расчетами | использует этот пакет |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.ru.md) | Карточка клиента, заметки, история, сегменты и задачи | необязательная интеграция |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.ru.md) | Склад с партиями, движениями и импортом товаров | необязательная интеграция |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.ru.md) | Касса: создание счета на телефоне и отправка по почте | необязательная интеграция |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
