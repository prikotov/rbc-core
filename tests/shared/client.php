<?php
/**
 * Офлайн-тесты rbc-core: разбор поиска и статьи на фикстурах + CLI-отказы (без Chrome).
 * Запуск: php tests/shared/client.php. Код выхода 0/1.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';
require dirname(__DIR__, 2) . '/shared/RbcClient.php';

$skill = dirname(__DIR__, 2);

$s = RbcClient::parseSearch((string)file_get_contents($skill . '/tests/fixtures/search.html'));
check(($s['total'] ?? 0) === 2, 'parseSearch: 2 (' . ($s['total'] ?? 0) . ')');
check(($s['items'][0]['title'] ?? '') === 'Сбербанк объявил дивиденды за 9 месяцев', 'parseSearch: title');
check(str_contains((string)($s['items'][0]['url'] ?? ''), '/business/04/12/2026/'), 'parseSearch: url');
check(($s['items'][0]['date'] ?? '') === '2026-12-04', 'parseSearch: date из URL');

$a = RbcClient::parseArticle((string)file_get_contents($skill . '/tests/fixtures/article.html'), 'https://www.rbc.ru/business/04/12/2026/x');
check(($a['title'] ?? '') === 'Сбербанк объявил дивиденды', 'parseArticle: title');
check(($a['date'] ?? '') === '2026-12-04', 'parseArticle: date из URL');
check(count($a['paragraphs']) === 2, 'parseArticle: абзацы >40 (' . count($a['paragraphs']) . ')');
check(!str_contains($a['text'], '<'), 'parseArticle: без тегов');

check(RbcClient::urlDate('https://www.rbc.ru/finance/03/12/2026/x') === '2026-12-03', 'urlDate');
check(RbcClient::urlDate('https://www.rbc.ru/finance/x') === null, 'urlDate: нет даты');
check(RbcClient::searchUrl('Сбербанк') === 'https://www.rbc.ru/search/?query=' . rawurlencode('Сбербанк'), 'searchUrl');

// CLI-отказы (до рендера, Chrome не нужен)
$run = static function (string $script, string $args) use ($skill): array {
    exec('php ' . escapeshellarg($skill . '/scripts/' . $script) . ' ' . $args . ' 2>/dev/null', $o, $rc);
    return [$rc, implode("\n", $o)];
};
foreach ([
    ['search.php', '', '--query', 'search без query'],
    ['search.php', 'positional --query x', 'позиционных', 'search позиционный'],
    ['search.php', '--query x --limit 0', '--limit', 'search limit 0'],
    ['article.php', '', '--url', 'article без url'],
    ['article.php', '--url https://example.com/x', 'rbc.ru', 'article чужой URL'],
] as [$script, $args, $needle, $label]) {
    [$rc, $out] = $run($script, $args);
    $d = json_decode($out, true);
    check($rc === 1 && ($d['ok'] ?? true) === false && str_contains($out, $needle), $label);
}

check(preg_match('~^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} UTC$~', RbcClient::nowUtc()) === 1, 'nowUtc');

testFinish('shared/client');