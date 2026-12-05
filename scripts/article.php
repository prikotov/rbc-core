<?php
/**
 * rbc-core / article — статья РБК по URL (через headless Chrome): заголовок, дата, абзацы.
 *
 * php scripts/article.php --url https://www.rbc.ru/business/04/12/2026/...
 * stdout — JSON. Сайт РБК блокирует curl — нужен Chrome.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/shared/RbcClient.php';

$usage = 'php scripts/article.php --url https://www.rbc.ru/...';
[$pos, $opt] = RbcClient::argv($argv);
if ($pos !== []) {
    RbcClient::fail('article.php не принимает позиционных аргументов', ['usage' => $usage]);
}
$url = RbcClient::requireOpt($opt, 'url', $usage);
if (!str_starts_with($url, RbcClient::baseUrl() . '/')) {
    RbcClient::fail('--url: ожидался URL на ' . RbcClient::baseUrl(), ['usage' => $usage]);
}
$a = RbcClient::parseArticle(RbcClient::render($url), $url);
if (($a['title'] ?? null) === null) {
    RbcClient::fail('статья не разобрана: нет заголовка', ['url' => $url]);
}
RbcClient::emit(RbcClient::envelope($url, 'article') + $a);