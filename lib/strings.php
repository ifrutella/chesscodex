<?php
declare(strict_types=1);

/**
 * A UI string from lib/lang/en.php by key, with {placeholder} substitution:
 * t('error.500.title'), t('some.key', ['n' => 3]). An unknown key comes back
 * as itself.
 *
 * @param array<string, int|string> $replace
 */
function t(string $key, array $replace = []): string
{
    static $strings = null;
    if ($strings === null) {
        $loaded  = @include __DIR__ . '/lang/en.php';
        $strings = is_array($loaded) ? $loaded : [];
    }
    $s = $strings[$key] ?? $key;
    foreach ($replace as $k => $v) $s = str_replace('{' . $k . '}', (string) $v, $s);
    return $s;
}

/** Text made safe to print in HTML, in an attribute too. */
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * URL of a static file ('/public/site.min.js'), ready to print in an attribute.
 * ?v= is the first 8 hex digits of the file's md5, as tools/build.mjs versions
 * the vendor imports in the modules: unlike the modification time it changes
 * only with the content. The whole file is hashed: with only its first 64 KB an
 * edit near the end of style.min.css left Cloudflare and browsers on the old
 * "immutable" copy.
 */
function asset(string $path): string
{
    global $baseUrl;
    static $cache = [];
    $file = __DIR__ . '/..' . $path;
    return $cache[$path] ??= e($baseUrl . $path) . '?v=' . (is_file($file) ? substr((string) md5_file($file), 0, 8) : '1');
}

/**
 * The request's path exactly as sent, without the query string. Not
 * parse_url(): it reads "//x/admin" as host "x" and path "/admin", while
 * nginx and Cloudflare Access see the path "/x/admin".
 */
function chess_codex_request_path(): string
{
    return explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0] ?: '/';
}
