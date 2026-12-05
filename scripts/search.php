<?php
/**
 * rbc-core / search — поиск материалов РБК по запросу (через headless Chrome).
 *
 * php scripts/search.php --query "Сбербанк дивиденды" [--limit 20]
 * stdout — JSON: title, url, date. Сайт РБК блокирует curl — нужен Chrome.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/shared/RbcClient.php';

$usage = 'php scripts/search.php --query "ТЕКСТ" [--limit N]';
[$pos, $opt] = RbcClient::argv($argv);
if ($pos !== []) {
    RbcClient::fail('search.php не принимает позиционных аргументов', ['usage' => $usage]);
}
$query = RbcClient::requireOpt($opt, 'query', $usage);
$limit = RbcClient::optInt($opt, 'limit', 1, 20, 100);
$url = RbcClient::searchUrl($query);
$r = RbcClient::parseSearch(RbcClient::render($url));
$items = array_slice($r['items'], 0, $limit);
RbcClient::emit(RbcClient::envelope($url, 'search') + ['query' => $query, 'total' => $r['total'], 'count' => count($items), 'items' => $items]);