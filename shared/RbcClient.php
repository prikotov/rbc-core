<?php
/**
 * Общий клиент rbc-core: рендер страниц РБК в headless Chrome (сайт отдаёт curl
 * пустой 200 — блокировка ботов), разбор поиска и статьи, CLI.
 * PHP 8.4+, ext-mbstring; нужен google-chrome или chromium. Без composer.
 * RSS РБК — в news-rss-core; этот навык — сайт (поиск/статьи) через Chrome.
 */
declare(strict_types=1);

final class RbcClient
{
    public const HOST = 'https://www.rbc.ru';
    public const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36';
    public const VIRTUAL_TIME_MS = 12000;

    public static function baseUrl(): string
    {
        $v = getenv('RBC_CORE_BASE_URL');
        return rtrim(is_string($v) && $v !== '' ? $v : self::HOST, '/');
    }

    public static function chrome(): ?string
    {
        $v = getenv('RBC_CORE_CHROME');
        if (is_string($v) && $v !== '') {
            return $v;
        }
        foreach (['google-chrome', 'google-chrome-stable', 'chromium', 'chromium-browser'] as $bin) {
            $path = trim((string)shell_exec('command -v ' . escapeshellarg($bin) . ' 2>/dev/null'));
            if ($path !== '' && is_executable($path)) {
                return $path;
            }
        }
        return null;
    }

    public static function nowUtc(): string
    {
        return gmdate('Y-m-d H:i:s') . ' UTC';
    }

    /** DOM страницы через headless Chrome. */
    public static function render(string $url): string
    {
        $chrome = self::chrome();
        if ($chrome === null) {
            self::fail('не найден google-chrome/chromium — задай RBC_CORE_CHROME или установи браузер', ['hint' => 'РБК отдаёт curl пустой 200; данные только через браузер']);
        }
        $profile = sys_get_temp_dir() . '/chrome-rbc-' . getmypid() . '-' . substr(md5($url), 0, 8);
        $cmd = implode(' ', [
            escapeshellarg($chrome),
            '--headless=new', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
            '--disable-blink-features=AutomationControlled',
            '--user-data-dir=' . escapeshellarg($profile),
            '--window-size=1920,1080',
            '--user-agent=' . escapeshellarg(self::UA),
            '--dump-dom', '--timeout=30000', '--virtual-time-budget=' . self::VIRTUAL_TIME_MS,
            escapeshellarg($url),
        ]);
        $out = [];
        $rc = 0;
        exec($cmd . ' 2>/dev/null', $out, $rc);
        $html = implode("\n", $out);
        if (is_dir($profile)) {
            self::rrmdir($profile);
        }
        if ($html === '' || strlen($html) < 5000) {
            self::fail("Chrome не вернул DOM для {$url}", ['url' => $url, 'rc' => $rc, 'hint' => 'РБК блокирует ботов пустым ответом']);
        }
        return $html;
    }

    private static function rrmdir(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $p = $dir . '/' . $f;
            if (is_dir($p)) {
                self::rrmdir($p);
            } else {
                @unlink($p);
            }
        }
        @rmdir($dir);
    }

    // ------------------------------------------------------------------
    // Разбор (чистые функции)
    // ------------------------------------------------------------------

    public static function text(string $s): string
    {
        $s = html_entity_decode(preg_replace('~<[^>]+>~u', '', $s) ?? $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('~\s+~u', ' ', $s) ?? $s);
    }

    /** Дата из URL РБК /DD/MM/YYYY/ → YYYY-MM-DD. */
    public static function urlDate(string $url): ?string
    {
        if (preg_match('~/(\d{2})/(\d{2})/(\d{4})/~', $url, $m) === 1) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        return null;
    }

    /** Поиск: a.search-item__link (href до class), заголовок в search-item__title. */
    public static function parseSearch(string $html): array
    {
        $items = [];
        $seen = [];
        if (preg_match_all('~<a\s+href="([^"]+)"\s+class="[^"]*search-item__link[^"]*"[^>]*>(.*?)</a>~su', $html, $mm, PREG_SET_ORDER) !== false) {
            foreach ($mm as $m) {
                $url = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                $url = str_starts_with($url, 'http') ? $url : self::baseUrl() . '/' . ltrim($url, '/');
                if (isset($seen[$url])) {
                    continue;
                }
                $seen[$url] = true;
                $title = preg_match('~search-item__title[^>]*>(.*?)</span>~su', $m[2], $t) === 1 ? self::text($t[1]) : self::text($m[2]);
                if ($title === '') {
                    continue;
                }
                $items[] = ['title' => $title, 'url' => $url, 'date' => self::urlDate($url)];
            }
        }
        return ['total' => count($items), 'items' => $items];
    }

    /** Статья: h1, дата, абзацы div.paragraph (тело). */
    public static function parseArticle(string $html, string $url): array
    {
        $title = preg_match('~<h1[^>]*>(.*?)</h1>~su', $html, $m) === 1 ? self::text($m[1]) : null;
        $date = self::urlDate($url);
        if ($date === null && preg_match('~"datePublished"\s*:\s*"([^"]+)"~', $html, $m) === 1) {
            $date = substr($m[1], 0, 10);
        }
        $paras = [];
        if (preg_match_all('~<p class="paragraph"[^>]*>(.*?)</p>~su', $html, $mm) !== false) {
            foreach ($mm[1] as $p) {
                $t = self::text($p);
                if (mb_strlen($t, 'UTF-8') > 40) {
                    $paras[] = $t;
                }
            }
        }
        return ['title' => $title, 'date' => $date, 'url' => $url, 'paragraphs' => $paras, 'text' => implode("\n\n", $paras)];
    }

    public static function searchUrl(string $query): string
    {
        return self::baseUrl() . '/search/?query=' . rawurlencode($query);
    }

    // ------------------------------------------------------------------
    // CLI
    // ------------------------------------------------------------------

    public static function argv(array $argv, array $flags = []): array
    {
        $opt = [];
        $pos = [];
        $n = count($argv);
        for ($i = 1; $i < $n; $i++) {
            $a = $argv[$i];
            if (str_starts_with($a, '--')) {
                $k = substr($a, 2);
                if (in_array($k, $flags, true)) {
                    $opt[$k] = true;
                    continue;
                }
                if (str_contains($k, '=')) {
                    [$k, $v] = explode('=', $k, 2);
                    $opt[$k] = $v;
                    continue;
                }
                $next = $argv[$i + 1] ?? '';
                $opt[$k] = str_starts_with((string)$next, '--') ? '' : $next;
                if ($opt[$k] !== '') {
                    $i++;
                }
            } else {
                $pos[] = $a;
            }
        }
        return [$pos, $opt];
    }

    public static function optString(array $opt, string $key): ?string
    {
        $v = $opt[$key] ?? null;
        return is_string($v) && $v !== '' ? $v : null;
    }

    public static function optInt(array $opt, string $key, int $min, ?int $default = null, ?int $max = null): ?int
    {
        $v = self::optString($opt, $key);
        if ($v === null) {
            return $default;
        }
        $range = $max === null ? "целое ≥ {$min}" : "целое {$min}…{$max}";
        if (preg_match('~^-?\d+$~', $v) !== 1 || (int)$v < $min || ($max !== null && (int)$v > $max)) {
            self::fail("--{$key}: ожидалось {$range}, получено «{$v}»");
        }
        return (int)$v;
    }

    public static function requireOpt(array $opt, string $key, string $usage): string
    {
        $v = self::optString($opt, $key);
        if ($v === null) {
            self::fail("нужна опция --{$key}", ['usage' => $usage]);
        }
        return $v;
    }

    public static function emit(array $json, int $exit = 0): never
    {
        echo json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
        exit($exit);
    }

    public static function fail(string $error, array $extra = [], int $exit = 1): never
    {
        fwrite(STDERR, 'error: ' . $error . "\n");
        self::emit(['ok' => false, 'error' => $error] + $extra, $exit);
    }

    public static function envelope(string $url, string $operation): array
    {
        return ['ok' => true, 'source' => 'rbc-core', 'operation' => $operation, 'url' => $url, 'fetched_at' => self::nowUtc()];
    }
}