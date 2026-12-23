<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every kind of page answers with the right status over HTTP — after a deploy:
 *
 *   _composer_vendor/bin/phpunit --testsuite smoke                    the live site
 *   SMOKE_BASE=http://127.0.0.1:8099 _composer_vendor/bin/phpunit --testsuite smoke
 */
final class SmokeTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: int, 2: string}>
     */
    public static function routes(): array
    {
        $base  = self::base();
        $local = (bool) preg_match('#^https?://(127\.0\.0\.1|localhost)[:/]#', $base . '/');
        return [
            // name => [path, status, text the body contains]
            '/'                              => ['/', 200, 'Caissa Codex'],
            '/about'                         => ['/about', 200, 'high school student'],
            '/openings'                      => ['/openings', 200, 'by first move'],
            '/best-openings-for-white'       => ['/best-openings-for-white', 200, 'White score'],
            '/gambits'                       => ['/gambits', 200, 'Gambit'],
            '/openings/sicilian-defense'     => ['/openings/sicilian-defense', 200, 'Sicilian'],
            '/search'                        => ['/search', 200, 'search'],
            '/search?q='                     => ['/search?q=najdorf', 200, 'openings match'],
            '/play/sicilian-defense'         => ['/play/sicilian-defense', 200, 'Stockfish'],
            '/games'                         => ['/games', 200, 'Guess the rating'],
            '/games/guess-the-rating'        => ['/games/guess-the-rating', 200, 'rg-data'],
            '/games/guess-the-rating?day=1'  => ['/games/guess-the-rating?day=1', 200, 'Day 1,'],
            '/games/guess-the-opening'       => ['/games/guess-the-opening', 200, 'og-data'],
            '/puzzles'                       => ['/puzzles', 200, 'pz-data'],
            // The nav marks the section a page is in.
            '/puzzles (nav)'                 => ['/puzzles', 200, 'aria-current="true">Games'],
            '/api/puzzles'                   => ['/api/puzzles?band=1200&page=0', 200, '"puzzles"'],
            '/api/puzzles?band=1201'         => ['/api/puzzles?band=1201&page=0', 404, 'No such page'],
            '/random'                        => ['/random', 302, ''],
            '/robots.txt'                    => ['/robots.txt', 200, 'Sitemap:'],
            '/sitemap.xml'                   => ['/sitemap.xml', 200, '<sitemapindex'],
            '/api/search'                    => ['/api/search?name=naj', 200, 'Najdorf'],
            '/api/stats'                     => ['/api/stats?id=1', 200, '{'],
            '/api/suggest'                   => ['/api/suggest', 405, 'POST only'],
            '/admin'                         => ['/admin', 302, ''],
            // On the live site Cloudflare Access answers first, with a redirect to its login.
            '/admin/login'                   => ['/admin/login', $local ? 200 : 302, ''],
            // A path starting with "//" must not reach a route: parse_url() would read
            // "//x/admin" as host "x" + path "/admin", past Cloudflare Access and limit_req.
            '//x/admin/login'                => ['//x/admin/login', 404, ''],
            '//x/api/search'                 => ['//x/api/search?name=naj', 404, ''],
            '/openings/this-does-not-exist'  => ['/openings/this-does-not-exist', 404, 'Did you mean'],
            '/nonsense-page'                 => ['/nonsense-page', 404, 'Page not found'],
            // A line Lichess renamed (db/redirects.tsv).
            '/openings/<renamed>'            => ['/openings/indian-defense-budapest-defense', 301, ''],
            '/openings/<renamed-target>'     => ['/openings/indian-defense-budapest-gambit', 200, 'Budapest Gambit'],
            '/og.php'                        => ['/og.php?slug=sicilian-defense', 200, ''],
        ];
    }

    /** Pages may be served stale while Cloudflare refetches them; the ones that change daily may not. */
    public function testStaleCopies(): void
    {
        if (!str_contains(self::base(), '127.0.0.1')) self::markTestSkipped('Live copies may be older than the deploy.');
        foreach (['/openings/sicilian-defense' => true, '/' => false, '/games/guess-the-opening' => false, '/nonsense-page' => false] as $path => $stale) {
            $sent = preg_grep('/^CDN-Cache-Control:/i', get_headers(self::base() . $path) ?: []) ?: [];
            self::assertCount(1, $sent, $path);
            self::assertSame($stale, str_contains(implode($sent), 'stale-while-revalidate'), $path);
        }
    }

    #[DataProvider('routes')]
    public function testRoute(string $path, int $status, string $contains): void
    {
        $ch = curl_init(self::base() . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,    // a 302 is what we check
            CURLOPT_PATH_AS_IS     => true,     // send "//x/…" unchanged
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => 'caissa-codex-smoke/1.0',
        ]);
        $body = (string) curl_exec($ch);
        $this->assertSame($status, curl_getinfo($ch, CURLINFO_HTTP_CODE), $path);
        if ($contains !== '') $this->assertStringContainsString($contains, $body, $path);
    }

    /**
     * The layout preloads both web fonts by globbing the build's hashed file
     * names: exactly two, each served and each the file style.min.css uses (a
     * font package update renames them, and deploys never delete old files).
     */
    public function testFontsPreloaded(): void
    {
        $get = static function (string $path): string {
            $ch = curl_init(self::base() . $path);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_USERAGENT => 'caissa-codex-smoke/1.0']);
            $body = (string) curl_exec($ch);
            return curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 ? $body : '';
        };
        $page = $get('/');
        preg_match_all('#<link rel="preload" href="([^"]+\.woff2)" as="font"#', $page, $fonts);
        $this->assertCount(2, $fonts[1]);
        $styles = preg_match('#href="([^"]+/style\.min\.css[^"]*)"#', $page, $css) === 1 ? $get($css[1]) : '';
        $this->assertNotSame('', $styles);
        foreach ($fonts[1] as $href) {
            $this->assertNotSame('', $get($href), $href);
            $this->assertStringContainsString(basename($href), $styles, $href);
        }
    }

    private static function base(): string
    {
        return rtrim((string) (getenv('SMOKE_BASE') ?: 'https://chesscodex.org'), '/');
    }
}
