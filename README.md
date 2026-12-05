# rbc-core

Навык для ИИ-агентов: поиск материалов и статьи РБК (rbc.ru) через headless Chrome.
Сайт блокирует curl пустым ответом (200, 0 байт) — данные только через браузер.
Свежие заголовки ленты РБК (полный текст) — через RSS rssexport.rbc.ru.

## Установка

```bash
ln -s /path/to/rbc-core /path/to/project/.agents/skills/rbc-core
```

PHP 8.4+, ext-mbstring, google-chrome/chromium (или env `RBC_CORE_CHROME`).

## Использование

```bash
php scripts/search.php --query "Сбербанк дивиденды" --limit 20
php scripts/article.php --url https://www.rbc.ru/business/04/12/2026/...
```

## Тесты

```bash
php tests/run.php
```

## Лицензия

MIT