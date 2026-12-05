# AGENTS.md — для ИИ-агентов, разрабатывающих этот репозиторий

## Что это за проект

**rbc-core** — навык для ИИ-агентов: поиск материалов и статьи РБК (rbc.ru) через headless
Chrome (сайт блокирует curl пустым ответом).

Файлы: `SKILL.md` (пользователю), `README.md` (человеку), `AGENTS.md` (разработчику),
`CHANGELOG.md` (проблема → решение), `references/site.md` (разметка/ловушки),
`shared/RbcClient.php` (Chrome-рендер + парсеры + CLI).

Навык локальный: симлинк в `.agents/skills/`. Публикация — по запросу.

## Архитектура

```
scripts/                 — search.php, article.php
shared/RbcClient.php     — render (headless Chrome), parseSearch, parseArticle, CLI
references/site.md       — карта и разметка
tests/                   — docs/, shared/client.php (парсеры на фикстурах, CLI-отказы); run.php
tests/fixtures/          — search.html, article.html
tests/fresh-session.md   — порог готовности: тест свежей сессией
```

Контракт вывода: JSON stdout (`ok`, `source`, `operation`, `url`, `fetched_at`); ошибки — stderr + JSON; код 0/1.
Парсеры — чистые функции на HTML, тестируются на фикстурах без Chrome.

## Правила разработки

- Изменение SKILL.md → hash, version/updated, CHANGELOG.
- Разметка изменилась → новый снимок в фикстуры, правка парсера, тест, живая проверка.
- **Порог готовности: тест свежей сессией** (`skill-creator/scripts/test-session.php`),
  `tests/fresh-session.md` без `{{…}}` и с PASS.
- `description` — routing этого навыка (≤1024), без имён других навыков.
- Блокировку curl не обходить подменой UA — только Chrome. Нет Chrome — отказ с подсказкой.
- Коммит после осмысленного изменения.