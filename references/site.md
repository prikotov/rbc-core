# Сайт РБК — карта и разметка

Проверено живьём 2026-12-05.

## Доступ

- **curl блокируется**: `https://www.rbc.ru/…` → HTTP 200, **0 байт**, `application/octet-stream`
  (мягкая блокировка ботов пустым ответом, не капча). HTTP/2 + browser-headers + Sec-Fetch —
  всё равно 0 байт (TLS-отпечаток/JS). Подмена UA не работает.
- **headless Chrome читает**: `--headless=new --dump-dom --virtual-time-budget=12000` →
  полный DOM (~280 КБ), реальный заголовок и тело. Нужен google-chrome/chromium.
- **RSS работает без браузера**: `https://rssexport.rbc.ru/rbcnews/news/30/full.rss`
  (~237 КБ, ~30 item, полный текст в description) — покрыт новостным RSS-навыком.
  Ссылки item ведут на www.rbc.ru (читать через Chrome).
- `quote.rbc.ru` → 301; `/finance/` → soft-404 с HTML.

## Поиск `/search/?query=…`

Карточки (проверено на «Сбербанк», 20 результатов):
```html
<a href="https://www.rbc.ru/spb_sz/05/12/2026/{id}" class="search-item__link js-search-item-link">
  <span class="search-item__link-in">
    <span class="search-item__title ">Заголовок</span>
  </span>
</a>
```
- **href до class**. Заголовок — `search-item__title`. Дата — из URL `/DD/MM/YYYY/`
  (у карточек без даты в URL — null). Класс `search-item__wrap` — обёртка.

## Статья

```html
<h1>Заголовок</h1>
<p class="paragraph">Абзац тела…</p>
```
- Тело — **`<p class="paragraph">`** (НЕ div!). Абзацы >40 знаков — содержательные.
- Дата — из URL `/DD/MM/YYYY/` или JSON-LD `datePublished`.
- `class="textt"` — пустые служебные, не тело.

## Ловушки

- **0 байт на curl** — не капча, а пустой ответ; обход UA/headers не работает, только Chrome.
- **p.paragraph, не div** — парсер тела матчит `<p class="paragraph">`.
- **href до class** у search-item__link.
- **Chrome медленный** (~10–20 с); для свежего — RSS (быстрее, полный текст).
- Разметка изменилась — новый снимок в фикстуры, правка парсера, тест.