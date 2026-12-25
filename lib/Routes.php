<?php
declare(strict_types=1);

/**
 * All HTTP route handlers as static methods. Each method either echoes its
 * own response (API/text endpoints) or sets up template + data and includes
 * the appropriate template at the bottom.
 *
 * Handlers expect global $baseUrl, $siteUrl, $render404 (closure) to be in
 * scope from index.php.
 *
 * The pages are here; the JSON/POST endpoints are in RoutesApi.php and the
 * admin area in RoutesAdmin.php (traits, so index.php still routes to
 * Routes::method for all of them).
 */
final class Routes
{
    use RoutesApi;
    use RoutesAdmin;
    public static function robots(): void
    {
        global $siteUrl, $baseUrl;
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        // Explicit Allow for the indexable namespaces, then Disallow the
        // dynamic / private ones. Putting Allow first makes Google's parser
        // unambiguously treat /openings as crawlable.
        // /play/ is NOT disallowed: its pages carry <meta robots noindex>,
        // which crawlers can only obey if they may fetch them — blocked, the
        // linked /play/ URLs (one per opening) could be indexed without content. /search
        // (the opening identifier) is an ordinary indexable page.
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Allow: /openings\n";
        echo "Allow: /about\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /api/\n";
        echo "Disallow: /random\n";
        echo "Disallow: /*.pgn$\n\n";   // PGN downloads of opening trees

        // Common abusive crawlers — block to save bandwidth + reduce noise
        // in stats. These ignore robots.txt half the time but it documents
        // intent for those that respect it.
        echo "User-agent: AhrefsBot\nDisallow: /\n\n";
        echo "User-agent: SemrushBot\nDisallow: /\n\n";
        echo "User-agent: MJ12bot\nDisallow: /\n\n";
        echo "User-agent: DotBot\nDisallow: /\n\n";
        echo "User-agent: PetalBot\nDisallow: /\n\n";

        echo "Sitemap: {$siteUrl}{$baseUrl}/sitemap.xml\n";
    }

    /** /sitemap.xml — the index of the parts. */
    public static function sitemap(): void
    {
        Sitemap::serve('index');
    }

    /** /sitemaps/<part>.xml */
    public static function sitemapPart(string $part): void
    {
        global $render404;
        if (!in_array($part, Sitemap::PARTS, true)) $render404();
        Sitemap::serve($part);
    }

    public static function home(): void
    {
        global $baseUrl, $siteUrl;
        $counts = Opening::countsByGroup();
        $groups = [
            ['letter' => 'A', 'label_key' => 'group.A'],
            ['letter' => 'B', 'label_key' => 'group.B'],
            ['letter' => 'C', 'label_key' => 'group.C'],
            ['letter' => 'D', 'label_key' => 'group.D'],
            ['letter' => 'E', 'label_key' => 'group.E'],
        ];
        foreach ($groups as &$g) {
            $g['count'] = $counts[$g['letter']] ?? 0;
            $g['root_slug'] = Opening::rootSlugForGroup($g['letter']);
            $g['label'] = t($g['label_key']);
        }
        unset($g);
        $popular = Opening::topPopular(12);
        $gambits = Opening::topGambits(12);
        $firstMoves = Opening::firstMoveTree();
        $featured = Opening::ofTheDay();
        require __DIR__ . '/../templates/home.php';
    }

    public static function about(): void
    {
        global $baseUrl, $siteUrl;
        // The page makes the promise and is opened every day, so it also keeps it.
        Submissions::eraseAuthors(chess_codex_db());
        require __DIR__ . '/../templates/about.php';
    }

    /**
     * Random-opening redirector — picks a random slug and 302s to it.
     * Used by the "Random" link in the header for casual discovery.
     */
    public static function random(): void
    {
        global $baseUrl, $render404;
        $slug = Opening::randomSlug();
        if ($slug === null) $render404('No openings indexed yet.');
        header('Location: ' . $baseUrl . '/openings/' . $slug);
        exit;
    }

    /**
     * Alphabetical browse index — flat list of every opening grouped by first
     * letter. The big page that lets users discover openings they don't know
     * the moves of.
     */
    public static function openingsIndex(): void
    {
        global $baseUrl, $siteUrl;
        $counts   = array_map('count', Opening::allAlphabetical());
        $total    = array_sum($counts);
        $families = Opening::familiesByLetter();
        $firstMoves = Opening::firstMoves();
        require __DIR__ . '/../templates/openings_index.php';
    }

    /** /openings/letter/a — every named line starting with that letter. */
    public static function openingsLetter(string $letter): void
    {
        global $baseUrl, $siteUrl, $render404;
        $grouped = Opening::allAlphabetical();
        $letter  = strtoupper($letter);
        if (!isset($grouped[$letter])) $render404('No openings start with that letter.');
        $rows   = $grouped[$letter];
        $counts = array_map('count', $grouped);
        require __DIR__ . '/../templates/openings_letter.php';
    }

    /** /openings/<slug>.pgn — the line and its named continuations as one PGN tree. */
    public static function openingPgn(string $slug): void
    {
        global $siteUrl, $baseUrl, $render404;
        $o = Opening::findBySlug($slug);
        if ($o === null) { $render404('No opening by that name.'); return; }
        $pgn = PgnTree::build(
            Opening::withContinuations($o),
            $o['name'] . ' — named lines',
            $siteUrl . $baseUrl . '/openings/' . $o['slug'],
            ['ECO' => $o['eco'], 'Opening' => $o['name'], 'Annotator' => 'Caissa Codex (chesscodex.org)']
        );
        header('Content-Type: application/x-chess-pgn; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $o['slug'] . '.pgn"');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: public, max-age=0, s-maxage=86400');
        echo $pgn;
    }

    /** /train — the opening trainer: the described openings to practise, by side. */
    public static function trainIndex(): void
    {
        global $baseUrl, $siteUrl;
        $openings = Opening::described();
        require __DIR__ . '/../templates/train_index.php';
    }

    /** /train/<slug> — practise the line (or its named continuations) move by move. */
    public static function train(string $slug): void
    {
        global $baseUrl, $siteUrl, $render404;
        $opening = Opening::findBySlug($slug);
        if ($opening === null) { $render404('No opening matches that URL.'); return; }
        // The line itself, then the most played of those that continue it: the order they are drilled in.
        $lines = Opening::withContinuations($opening);
        usort($lines, static fn (array $a, array $b): int => [$b['slug'] === $slug, (int) $b['popularity']]
            <=> [$a['slug'] === $slug, (int) $a['popularity']]);
        $lines = array_slice($lines, 0, 300);
        require __DIR__ . '/../templates/train.php';
    }

    /** /games — the daily games and the puzzles. */
    public static function games(): void
    {
        global $baseUrl, $siteUrl;
        $day        = Games::dayNumber();
        $hasRating  = RatingGames::count() > 0;
        $hasPuzzles = Puzzles::bands() !== [];
        require __DIR__ . '/../templates/games.php';
    }

    /** /games/guess-the-rating[?day=N] — guess the players' rating in five Lichess games. */
    public static function guessRating(): void
    {
        global $baseUrl, $siteUrl, $render404;
        $today = Games::dayNumber();
        $day   = Games::requestedDay($_GET['day'] ?? null, $today);
        $games = RatingGames::forDay($day);
        if (!$games) { $render404('This game has no games to show yet.'); return; }
        require __DIR__ . '/../templates/guess_rating.php';
    }

    /** /games/guess-the-opening[?day=N] — name five lines from their moves. */
    public static function guessOpening(): void
    {
        global $baseUrl, $siteUrl;
        $today     = Games::dayNumber();
        $day       = Games::requestedDay($_GET['day'] ?? null, $today);
        $questions = Games::openingQuiz($day);
        require __DIR__ . '/../templates/guess_opening.php';
    }

    /** /puzzles — puzzles from the Lichess database, without a daily limit. */
    public static function puzzles(): void
    {
        global $baseUrl, $siteUrl, $render404;
        $bands = Puzzles::bands();
        if (!$bands) { $render404('The puzzles are not loaded yet.'); return; }
        require __DIR__ . '/../templates/puzzles.php';
    }

    /** /repertoire — the lines saved with "+ Repertoire" (kept in the browser). */
    public static function repertoire(): void
    {
        global $baseUrl, $siteUrl;
        require __DIR__ . '/../templates/repertoire.php';
    }

    /** /rankings — the hub the header links to. */
    public static function rankingsIndex(): void
    {
        global $baseUrl, $siteUrl;
        require __DIR__ . '/../templates/rankings_index.php';
    }

    /** Rankings from the cached Lichess numbers: best for White / Black, most popular, gambits. */
    public static function ranking(string $page, ?string $level = null): void
    {
        global $baseUrl, $siteUrl;
        if ($page === 'best-gambits-for-beginners') {
            $gambits = Rankings::bestGambitsForBeginners();
            require __DIR__ . '/../templates/best_gambits.php';
            return;
        }
        if ($page === 'how-to-play-against') {
            $answers = Rankings::answers();
            require __DIR__ . '/../templates/answers.php';
            return;
        }
        if ($page === 'opening-trends') {
            $trends = Rankings::trends();
            require __DIR__ . '/../templates/trends.php';
            return;
        }
        $rows = Rankings::rows($page, $level);
        $allGambits = $page === 'gambits' ? Rankings::allGambits() : [];
        $insights   = $page === 'gambits' ? Rankings::gambitInsights() : ['dubious' => [], 'fading' => []];
        require __DIR__ . '/../templates/ranking.php';
    }

    /** All ECO codes, A00–E99, grouped by volume. */
    public static function ecoIndex(): void
    {
        global $baseUrl, $siteUrl;
        $codes = Opening::ecoCodes();
        require __DIR__ . '/../templates/eco_index.php';
    }

    /** One ECO code: the named lines filed under it. */
    public static function eco(string $code): void
    {
        global $baseUrl, $siteUrl, $render404;
        if ($code !== strtoupper($code)) {           // /eco/b20 → /eco/B20
            header('Location: ' . $baseUrl . '/eco/' . strtoupper($code), true, 301);
            exit;
        }
        $codes = Opening::ecoCodes();
        if (!isset($codes[$code])) $render404('No named lines under that ECO code.');
        $info  = $codes[$code];
        $lines = Opening::byEco($code);
        $keys  = array_keys($codes);
        $pos   = (int) array_search($code, $keys, true);
        $prevCode = $keys[$pos - 1] ?? null;
        $nextCode = $keys[$pos + 1] ?? null;
        require __DIR__ . '/../templates/eco.php';
    }

    public static function search(): void
    {
        global $baseUrl, $siteUrl;
        // /search?q=…: every name that matches (the suggestion list under the field shows ten).
        $q = $_GET['q'] ?? '';
        $nameQuery   = is_string($q) && mb_strlen($q) <= 100 ? trim($q) : '';
        $nameMatches = $nameQuery === '' ? [] : Opening::searchByName($nameQuery, PHP_INT_MAX);
        require __DIR__ . '/../templates/search.php';
    }

    public static function opening(string $slug): void
    {
        global $baseUrl, $siteUrl, $render404;
        $opening = Opening::findBySlug($slug);
        if ($opening === null) { $render404('No opening matches that URL.'); return; }
        $parent      = $opening['parent_id'] ? Opening::findById((int) $opening['parent_id']) : null;
        $children    = Opening::children((int) $opening['id']);
        $ancestors   = Opening::ancestors((int) $opening['id']);
        $siblings    = Opening::siblings((int) $opening['id'], (int) ($opening['parent_id'] ?? 0));
        // Hybrid: render the subtree inline when small (cheap, full SEO),
        // lazy-load via /api/subtree/<id> when big (avoids 50+ KB of unused
        // HTML on every page load for root openings like Sicilian Defense).
        $descendantCount = Opening::descendantCount((int) $opening['id']);
        $descendants     = ($descendantCount > 0 && $descendantCount <= 50)
            ? Opening::descendants((int) $opening['id'])
            : [];
        $page = OpeningPage::build($opening, $parent, $children, $ancestors, $descendantCount, $baseUrl, $siteUrl);
        require __DIR__ . '/../templates/opening.php';
    }

    public static function play(string $slug): void
    {
        global $baseUrl, $siteUrl, $render404;
        $opening = Opening::findBySlug($slug);
        if ($opening === null) $render404('No opening matches that URL.');
        require __DIR__ . '/../templates/play.php';
    }
}
