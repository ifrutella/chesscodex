<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
$baseEsc = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8');
ob_start();
?>
<article class="about-page">
    <header class="about-header">
        <h1>About Caissa Codex</h1>
        <p class="lede">A free, open encyclopedia of every named chess opening, built as a side project. It has no ads and needs no sign-up.</p>
    </header>

    <section class="about-section">
        <h2>Who made this</h2>
        <p>
            I'm a high school student in Norway. I built Caissa Codex in my spare time because
            I wanted a single reference that combined what I liked from Lichess's opening explorer
            (live statistics) and an encyclopedia-style site (one page per named opening with
            interactive board, theory, and analysis), without ads, paywalls or accounts in
            the way.
        </p>
        <p>
            The name comes from Caissa, the goddess of chess, and a codex, a handwritten
            book. The site lives at chesscodex.org.
        </p>
        <p>
            It's a hobby project. I'm still learning. If something feels rough, it probably
            is. Feedback is welcome via the form at the bottom of any opening page.
        </p>
    </section>

    <section class="about-section">
        <h2>Where the data comes from</h2>
        <ul>
            <li>
                <strong>Opening list (<?= number_format(array_sum(Opening::countsByGroup())) ?> lines)</strong>: from the
                <a href="https://github.com/lichess-org/chess-openings" rel="noopener">Lichess
                chess-openings</a> dataset, public domain. ECO codes, PGN move sequences,
                canonical names.
            </li>
            <li>
                <strong>Game statistics</strong>: from the
                <a href="https://lichess.org/api#tag/Opening-Explorer" rel="noopener">Lichess
                Opening Explorer API</a>, fetched and stored by the server: the win rates, popular replies
                and everything else in the "Statistics from Lichess" panel.
            </li>
            <li>
                <strong>Play vs the engine</strong>: uses
                <a href="https://github.com/nmrugg/stockfish.js/tree/v16.0.0" rel="noopener">Stockfish.js 16</a>
                running entirely in your browser, including the evaluation shown while you
                play. Nothing is sent to a server for this; the engine is loaded once and runs
                locally.
            </li>
            <li>
                <strong>Editorial descriptions</strong>: the opening descriptions were written
                with the help of an AI assistant, from published sources on each opening and
                the Lichess numbers shown on its page, and checked against those sources. If you
                spot a mistake, the "Suggest an improvement or report a mistake" form under
                the description reaches me. Descriptions sent through that form are read
                before anything is published. Pages without a description fall back to a
                generated "Overview" built from the underlying data.
            </li>
        </ul>
    </section>

    <section class="about-section">
        <h2>How it's built</h2>
        <p>
            PHP 8.4 and SQLite with no framework, and plain JavaScript (ES modules) minified
            with esbuild. Self-hosted on a
            Raspberry Pi 5 at home, served through Cloudflare. The source code is on
            <a href="https://github.com/ifrutella/chesscodex" rel="noopener">GitHub</a>
            under the AGPL-3.0.
        </p>
        <p>
            Open-source libraries the site uses:
            <a href="https://github.com/jhlywa/chess.js" rel="noopener">chess.js</a> (move validation),
            <a href="https://github.com/lichess-org/chessground" rel="noopener">chessground</a>
            (the board UI),
            <a href="https://github.com/nmrugg/stockfish.js/tree/v16.0.0" rel="noopener">Stockfish.js 16</a>
            (the engine for /play; the link opens its source code),
            <a href="https://github.com/erusev/parsedown" rel="noopener">Parsedown</a> (Markdown rendering),
            <a href="https://github.com/p-chess/chess" rel="noopener">p-chess/chess</a> (moves on the server).
        </p>
    </section>

    <section class="about-section" id="privacy">
        <h2>Privacy</h2>
        <p>
            No ad trackers and no cookies for analytics. Every page loads one third-party
            script, Cloudflare Web Analytics, which counts page views without cookies or
            fingerprinting. The suggestion form adds a second, Cloudflare Turnstile, when
            you open it. Turnstile checks that a person is sending the form, so it passes
            some details about your browser to Cloudflare; at most it asks you to tick a box. The site stores
            a single cookie only if you log in as admin (that's not you).
        </p>
        <p>
            If you send a suggestion or report a mistake, the site stores the text with your IP
            address and, if you fill them in, your name and email address. I use the name and
            email only to answer you, and the IP address only to fight spam. None of them is
            published, and the site erases them after <?= Submissions::AUTHOR_KEEP_DAYS ?> days. The text stays.
        </p>
        <p>
            Like any web server, this one keeps access logs (IP address, page, time and browser)
            for about two weeks. The database is backed up every night to private cloud storage
            (Cloudflare R2), where each copy is deleted after 30 days. That backup leaves out
            names, email and IP addresses. Copies of the server's disk can keep them, and the
            logs, for about two weeks more.
        </p>
        <p>
            Your repertoire, practice progress, game scores, puzzle rating, recently viewed openings, engine level and
            theme are kept in your browser's local storage and never leave your device.
        </p>
        <p>
            Apart from the nightly backup and the Turnstile check on each sent suggestion, the only outbound requests the site makes are to <code>lichess.org</code> for
            opening statistics, and only from the server: your browser never talks to Lichess
            directly, unless you open a line in Lichess yourself.
        </p>
        <p>
            I'm Ivan Petrov, the person responsible for this data. The legal basis for keeping it
            is legitimate interest (GDPR article 6(1)(f)): the site has to stay up and free of
            spam, and I want to answer people who write. All traffic to the site goes through
            Cloudflare, a US company that takes part in the EU-U.S. Data Privacy Framework.
        </p>
        <p>
            You can ask me what the site holds about you, get a copy, have it corrected or deleted,
            limit how it is used or object to it. Write to
            <!--email_off--><a href="mailto:info@chesscodex.org">info@chesscodex.org</a><!--/email_off-->.
            You can also complain to
            <a href="https://www.datatilsynet.no/en/about-us/contact-us/how-to-complain-to-the-norwegian-dpa/" rel="noopener">Datatilsynet</a>,
            the Norwegian data protection authority, or to the one in your country.
        </p>
    </section>

    <section class="about-section">
        <h2>Contact</h2>
        <p>
            The fastest way to flag something is the form at the bottom of any opening page: pick “A mistake on this page” for wrong
            moves, names or numbers. Reports are read, never published.
        </p>
        <p>
            For anything else, write to
            <!--email_off--><a href="mailto:info@chesscodex.org">info@chesscodex.org</a><!--/email_off-->.
        </p>
        <?php
        // The build identifier from the VERSION file, for bug reports.
        $codexVersion = is_file(__DIR__ . '/../VERSION') ? trim((string) @file_get_contents(__DIR__ . '/../VERSION')) : '';
        if ($codexVersion !== ''): ?>
            <p class="about-version">Site version <?= htmlspecialchars($codexVersion, ENT_QUOTES, 'UTF-8') ?>.</p>
        <?php endif; ?>
    </section>
</article>
<?php
$body = ob_get_clean();
$title = 'About Caissa Codex — a Free Chess Openings Encyclopedia';
$description = 'About Caissa Codex: a free, ad-free encyclopedia of ' . number_format(array_sum(Opening::countsByGroup())) . ' named chess opening lines, built as a hobby project by a high school student in Norway.';
$canonical = $siteUrl . $baseUrl . '/about';
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type' => 'AboutPage',
            'name'  => 'About Caissa Codex',
            'url'   => $canonical,
            'description' => $description,
            'inLanguage'  => 'en',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => t('site.name'), 'item' => $siteUrl . $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'About',         'item' => $canonical],
            ],
        ],
    ],
];
require __DIR__ . '/layout.php';
