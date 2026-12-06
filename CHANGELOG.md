# Изменения

## 0.1.1 — 2026-12-06 01:45 UTC

hash: 0e5a3ddb884c35b303d27843d94d7638ac8945c841900757d27faded82c3fa8f

- Тест свежей сессией по skill-creator 0.1.4 — артефакт `tests/fresh-session.md` (3 вердикта PASS). Публикация на GitHub: поле `package` в SKILL.md. Личные пути в артефактах теста свежей сессией обезличены (`/home/user/`).

## 0.1.0 — 2026-12-05 07:50 UTC

- Первый выпуск. РБК ранее значился «отклонён (блокирует ботов)» — разведка 05.12 показала:
  curl получает 200 с пустым телом, но **headless Chrome читает** сайт. Блок снимается браузером.
- `shared/RbcClient.php`: рендер headless Chrome (профиль во временном каталоге, virtual-time
  12 с), parseSearch (search-item__link, href до class, дата из URL), parseArticle (h1 + p.paragraph), CLI.
- `scripts/search.php`: поиск по запросу (--query/--limit). `scripts/article.php`: статья (--url).
- RSS РБК (rssexport.rbc.ru, полный текст) — в новостном RSS-навыке; этот навык — сайт через Chrome.
- Офлайн-тесты: парсеры на фикстурах + CLI-отказы (без Chrome) + структура SKILL.md.
  Живая проверка: поиск «Сбербанк дивиденды» (20), статья (3 абзаца).