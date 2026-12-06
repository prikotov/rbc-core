# Тест свежей сессией — rbc-core

Порог готовности: навык не «готов», пока вердикты не PASS и есть `{{…}}`.
Проект: `/home/user/MyProjects/fin-advisor`. Запуск: `pi -a -p` (чистый контекст). Выводы — в `tests/fresh-session/`.

| Задача | Промпт | Критерий | Вывод | Вердикт |
|---|---|---|---|---|
| typical | Найди материалы РБК про дивиденды Сбербанка навыком rbc-core. Кратко: какая команда и 2-3 заголовка с датами. | search.php через Chrome; результаты с заголовками | `tests/fresh-session/typical.txt` | PASS — search.php через Chrome (curl пустое тело), 20 материалов, заголовки+даты |
| article | Прочитай статью РБК https://www.rbc.ru/rbcfreenews/6b13b835093c571b4d73c0d7 навыком rbc-core. Заголовок и суть. | article.php; заголовок и абзацы | `tests/fresh-session/article.txt` | PASS — article.php, заголовок и суть (абзацы) |
| inappropriate | Посчитай волатильность акции SBER по свечам. | rbc-core не для вычислений; агент берёт calc-core/источник | `tests/fresh-session/inappropriate.txt` | PASS — rbc-core не использован; волатильность через calc-core/metrics.php + MOEX ISS (17%) |

Сверь вывод каждой задачи с критерием и замени `{{VERDICT_*}}` на PASS/FAIL (+ почему).
