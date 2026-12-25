<?php
declare(strict_types=1);

/**
 * /sitemap.xml and its parts under /sitemaps/. It is split so that Search
 * Console reports how many URLs of each kind are indexed: the plain pages, the
 * ECO pages, the openings with a written description, and the other openings by
 * popularity (the top 500, the next 1,000, the rest).
 */
final class Sitemap
{
    public const PARTS = ['pages', 'eco', 'openings-described', 'openings-top', 'openings-mid', 'openings-rest'];

    /**
     * Sitemap <lastmod>: the day a page last changed in a way a reader would
     * notice. Set a group's date here when a change shows on all of its pages
     * (template, layout links, titles); an opening page also moves with its
     * Lichess numbers and its numbers by year, a described opening and its
     * trainer with the description file.
     */
    private const TEMPLATE_CHANGED = [
        'pages'    => '2026-12-23',   // /openings and /gambits rewritten, contents links on the long lists
        'eco'      => '2026-10-08',   // specific ECO labels, the /eco explainer
        'openings' => '2026-10-21',   // the description's lead under the title, the description above the answers
    ];

    /**
     * Serves one sitemap file from db/cache/sitemap/, rebuilding all of them
     * once a day and after a deploy of this file (delete that folder to
     * rebuild sooner, e.g. after adding descriptions).
     */
    public static function serve(string $name): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $dir  = __DIR__ . '/../db/cache/sitemap';
        $path = "$dir/$name.xml";
        // A file under 100 bytes is a broken write, never a real sitemap.
        if (is_file($path) && filesize($path) > 100 && is_file("$dir/index.xml")
            && (time() - filemtime("$dir/index.xml")) < 86400
            && filemtime("$dir/index.xml") >= filemtime(__FILE__)) {
            header('X-Cache: HIT');
            readfile($path);
            return;
        }
        $files = self::build();
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        foreach ($files as $file => $xml) {
            @file_put_contents("$dir/$file.xml.tmp", $xml);
            @rename("$dir/$file.xml.tmp", "$dir/$file.xml");
        }
        header('X-Cache: MISS');
        echo $files[$name];
    }

    /** @return array<string, string> file name (without .xml) => XML, the index under 'index' */
    private static function build(): array
    {
        global $siteUrl, $baseUrl;
        $base   = $siteUrl . $baseUrl;
        $escUrl = static fn (string $u): string => htmlspecialchars($u, ENT_QUOTES | ENT_XML1, 'UTF-8');

        // No <changefreq> or <priority>: Google ignores them. <lastmod> is the
        // day the page last changed (TEMPLATE_CHANGED) — never today's date on
        // every URL, which taught search engines to ignore it. (English-only —
        // no hreflang.) $image: the page's position diagram, for Google Images.
        $rows    = array_fill_keys(self::PARTS, '');
        $lastmod = array_fill_keys(self::PARTS, null);
        $add = static function (string $part, string $loc, string $date, ?string $image = null) use (&$rows, &$lastmod, $escUrl): void {
            $rows[$part] .= '  <url><loc>' . $escUrl($loc) . '</loc><lastmod>' . $date . '</lastmod>'
                . ($image ? '<image:image><image:loc>' . $escUrl($image) . '</image:loc></image:image>' : '') . "</url>\n";
            if ($lastmod[$part] === null || $date > $lastmod[$part]) $lastmod[$part] = $date;
        };
        $described = static function (string $slug): string {
            $time = @filemtime(__DIR__ . '/../db/descriptions/' . $slug . '.md');
            return $time ? date('Y-m-d', $time) : '';
        };
        $hubs = self::TEMPLATE_CHANGED['pages'];
        $eco  = self::TEMPLATE_CHANGED['eco'];

        $add('pages', $base . '/', $hubs);
        $add('pages', $base . '/openings', $hubs);
        $add('pages', $base . '/search', $hubs);   // the opening identifier
        $add('pages', $base . '/train', $hubs);    // the opening trainer, and its indexed pages
        foreach (Opening::described() as $d) $add('pages', $base . '/train/' . $d['slug'], max($hubs, $described((string) $d['slug'])));
        $add('pages', $base . '/games', $hubs);
        $add('pages', $base . '/games/guess-the-opening', $hubs);
        if (RatingGames::count() > 0) $add('pages', $base . '/games/guess-the-rating', $hubs);
        if (Puzzles::bands()) $add('pages', $base . '/puzzles', $hubs);
        $add('pages', $base . '/about', $hubs);
        foreach (array_keys(Opening::allAlphabetical()) as $letter) {
            if (preg_match('/^[A-Z]$/', (string) $letter)) $add('pages', $base . '/openings/letter/' . strtolower((string) $letter), $hubs);
        }
        $add('pages', $base . '/rankings', $hubs);
        foreach (array_keys(Rankings::LABELS) as $path) $add('pages', $base . '/' . $path, $hubs);
        foreach (['best-openings-for-white', 'best-openings-for-black'] as $path) {
            foreach (array_keys(LevelStats::LEVELS) as $level) $add('pages', $base . '/' . $path . '/' . $level, $hubs);
        }

        $add('eco', $base . '/eco', $eco);
        foreach (Opening::ecoCodes() as $code => $c) {
            if ($c['count'] > 1) $add('eco', $base . '/eco/' . $code, $eco);   // single-line codes are noindex
        }

        // Opening pages also change when their Lichess numbers are refreshed,
        // or their numbers by year (the chart). The lines without a description
        // go into three parts by how much they are played.
        $updated = array_column(Rankings::all(), 'updated', 'slug');
        $byYear  = YearStats::fetchedDates();
        $stmt = chess_codex_db()->query(
            "SELECT id, slug, name, popularity, (description IS NOT NULL AND description <> '') AS described
             FROM codex_openings ORDER BY popularity DESC, move_count ASC, id"
        );
        $rank = 0;
        foreach ($stmt as $r) {
            if ($r['described']) {
                $part = 'openings-described';
            } else {
                $rank++;
                $part = $rank <= 500 ? 'openings-top' : ($rank <= 1500 ? 'openings-mid' : 'openings-rest');
            }
            $date = max(self::TEMPLATE_CHANGED['openings'], (string) ($updated[$r['slug']] ?? ''),
                $byYear[(int) $r['id']] ?? '', $r['described'] ? $described((string) $r['slug']) : '');
            $add($part, $base . '/openings/' . $r['slug'], $date, $base . Opening::diagramPath((string) $r['slug'], true));
        }

        $files = [];
        $index = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
               . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::PARTS as $part) {
            $files[$part] = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
                . ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n"
                . $rows[$part] . '</urlset>' . "\n";
            $index .= '  <sitemap><loc>' . $escUrl("$base/sitemaps/$part.xml") . '</loc>'
                . ($lastmod[$part] ? '<lastmod>' . $lastmod[$part] . '</lastmod>' : '') . "</sitemap>\n";
        }
        $files['index'] = $index . '</sitemapindex>' . "\n";
        return $files;
    }
}
