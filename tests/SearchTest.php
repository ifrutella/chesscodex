<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SearchTest extends TestCase
{
    /**
     * The top names rankByName() gives for $q over a fixed list, indexed the way searchByName() does it.
     *
     * @return list<string>
     */
    private static function names(string $q): array
    {
        static $rows = null;
        $rows ??= array_map(static fn (int $i, string $name): array => Opening::indexRow([
            'id' => $i + 1, 'eco' => 'A00', 'name' => $name, 'slug' => 's' . $i,
            'depth' => 0, 'move_count' => 3, 'popularity' => 1000 - $i,   // popularity = order given
        ]), array_keys(self::NAMES), self::NAMES);
        return array_column(Opening::rankByName($rows, $q, 10), 'name');
    }

    private const NAMES = [
        "King's Pawn Game",
        'Sicilian Defense',
        'Sicilian Defense: Hyperaccelerated Dragon',
        'Sicilian Defense: Accelerated Dragon',
        "Queen's Gambit Declined",
        'Sicilian Defense: Dragon Variation',
        "Queen's Gambit Accepted",
        "Queen's Gambit",
        "King's Indian Defense",
        'Benoni Defense: Benoni-Indian Defense, Kingside Move Order',
        "Bishop's Opening",
        'Sicilian Defense: Najdorf Variation',
        'Caro-Kann Defense',
        'Italian Game: Anti-Fried Liver Defense',
        'Italian Game: Two Knights Defense, Fried Liver Attack',
        'Grünfeld Defense',
        'Ruy Lopez',
    ];

    #[TestDox('names in Spanish, French, German, Italian and Portuguese find the English one')]
    public function testForeignNames(): void
    {
        foreach ([
            'partie espagnole'                  => 'Ruy Lopez',
            'Spanische Partie'                  => 'Ruy Lopez',
            'Defensa siciliana, variante Najdorf' => 'Sicilian Defense: Najdorf Variation',
            'Variante du dragon'                => 'Sicilian Defense: Dragon Variation',
            'Gambito de dama'                   => "Queen's Gambit",
            'Abgelehntes Damengambit'           => "Queen's Gambit Declined",
            'Gambit dame accepté'               => "Queen's Gambit Accepted",
            'Defensa india de rey'              => "King's Indian Defense",
            'Königsindische Verteidigung'       => "King's Indian Defense",
        ] as $q => $name) {
            $this->assertSame($name, self::names($q)[0] ?? null, $q);
        }
        $this->assertSame([], self::names('partie'), 'a word for "game" alone finds nothing');
    }

    #[TestDox('nameKey drops apostrophes, accents and hyphens')]
    public function testNameKeyDropsApostrophesAccentsAndHyphens(): void
    {
        $this->assertSame('queens gambit', Opening::nameKey("Queen's Gambit"));
        $this->assertSame('caro kann defense', Opening::nameKey('Caro-Kann Defense'));
        $this->assertSame('grunfeld defense', Opening::nameKey('Grünfeld Defense'));
    }

    #[TestDox('name search works without apostrophes')]
    public function testNameSearchWorksWithoutApostrophes(): void
    {
        $this->assertSame("Queen's Gambit", self::names('queens gambit')[0]);
        $this->assertSame("King's Indian Defense", self::names('kings indian')[0]);
        $this->assertSame("Bishop's Opening", self::names('bishops opening')[0]);
        $this->assertSame('Caro-Kann Defense', self::names('caro kann')[0]);
    }

    #[TestDox('name search puts the named variation before lines that only contain the word')]
    public function testNameSearchPutsTheNamedVariationBefore(): void
    {
        $this->assertSame('Sicilian Defense: Dragon Variation', self::names('sicilian dragon')[0]);
        $this->assertSame('Italian Game: Two Knights Defense, Fried Liver Attack', self::names('fried liver')[0]);
    }

    #[TestDox('name search forgives a typo and knows the usual short names')]
    public function testNameSearchForgivesATypoAndKnows(): void
    {
        $this->assertSame('Sicilian Defense: Najdorf Variation', self::names('naidorf')[0]);
        $this->assertSame("Queen's Gambit Declined", self::names('QGD')[0]);
        $this->assertSame("King's Indian Defense", self::names('kid')[0]);
        $this->assertSame('Ruy Lopez', self::names('spanish')[0]);
        $this->assertSame('Grünfeld Defense', self::names('gruenfeld')[0]);
    }

    #[TestDox('name search finds nothing for unrelated words')]
    public function testNameSearchFindsNothingForUnrelatedWords(): void
    {
        $this->assertSame([], self::names('zzzz qqqq'));
    }

    /** Names with the games played from them (Lichess, December 2026): the order of the answers rests on both. */
    private const PLAYED = [
        'Sicilian Defense' => 385052525, 'Scandinavian Defense' => 139722582, 'Caro-Kann Defense' => 137683749,
        "Queen's Gambit" => 126760222, 'Ruy Lopez' => 62465620, "Petrov's Defense" => 39037634, 'Center Game' => 33238844,
        'Hungarian Opening' => 29591950, "Queen's Pawn Game: London System" => 12656033,
        "Queen's Gambit Declined: Modern Variation" => 9873641, 'Sicilian Defense: Accelerated Dragon' => 9439106,
        "Queen's Pawn Game: Colle System" => 9137842, 'Italian Game: Paris Defense' => 8768096,
        'Italian Game: Two Knights Defense, Knight Attack, Normal Variation' => 8516994, 'Elephant Gambit' => 8234468,
        'Four Knights Game: Spanish Variation' => 5431425, "Petrov's Defense: Stafford Gambit" => 4792736,
        'Benko Gambit' => 4435893, 'London System' => 4146392, "King's Pawn Game: Wayward Queen Attack" => 3776417,
        'Hungarian Opening: Catalan Formation' => 2124788, 'Catalan Opening' => 1555457,
        'Italian Game: Two Knights Defense, Fried Liver Attack' => 1354528,
        'Blackmar-Diemer Gambit Accepted: Ryder Gambit' => 976818,
        'Sicilian Defense: Dragon Variation, Accelerated Dragon' => 938211,
        'English Opening: Mikenas-Carls, Sicilian' => 282408, 'Grünfeld Defense: Russian Variation' => 206548,
        'Fried Fox Defense' => 156717, 'Ruy Lopez: Berlin Defense, Fishing Pole Variation' => 55863,
        'Colle System: Rhamphorhynchus Variation' => 14817,
        "Sicilian Defense: O'Kelly Variation, Venice System, Gambit Line" => 14414,
    ];

    private static function firstPlayed(string $q): string
    {
        static $rows = null;
        $rows ??= array_map(static fn (string $name, int $games): array => Opening::indexRow([
            'id' => 1, 'eco' => 'A00', 'name' => $name, 'slug' => 's', 'depth' => 0, 'move_count' => 3, 'popularity' => $games,
        ]), array_keys(self::PLAYED), self::PLAYED);
        return Opening::rankByName($rows, $q, 1)[0]['name'] ?? 'nothing';
    }

    #[TestDox('name search puts the line people mean before a rare one that merely begins with the word')]
    public function testNameSearchPutsTheLinePeopleMeanFirst(): void
    {
        foreach ([
            'colle'             => "Queen's Pawn Game: Colle System",
            'colle system'      => "Queen's Pawn Game: Colle System",
            'gambit'            => "Queen's Gambit",
            'fried'             => 'Italian Game: Two Knights Defense, Fried Liver Attack',
            'accelerated dragon' => 'Sicilian Defense: Accelerated Dragon',
            'lond'              => "Queen's Pawn Game: London System",
            // The opening itself before a line of another one
            'sicilian'          => 'Sicilian Defense',
            'catalan'           => 'Catalan Opening',
            // The name on the page before another name of a more popular opening
            'benko'             => 'Benko Gambit',
            'center'            => 'Center Game',
            'elephant'          => 'Elephant Gambit',
            // …unless the line that bears it is rare
            'russian'           => "Petrov's Defense",
            'spanis'            => 'Ruy Lopez',
        ] as $q => $name) {
            $this->assertSame($name, self::firstPlayed($q), $q);
        }
    }

    #[TestDox('name search finds a line by its full name, however long, and by another name of its opening')]
    public function testNameSearchFindsFullNames(): void
    {
        foreach (['Four Knights Game: Spanish Variation', 'Italian Game: Two Knights Defense, Knight Attack, Normal Variation'] as $name) {
            $this->assertSame($name, self::firstPlayed($name));
        }
        $this->assertSame("Petrov's Defense: Stafford Gambit", self::firstPlayed('russian game stafford'));
    }

    #[TestDox('name search knows words written together and names told only in the texts')]
    public function testNameSearchKnowsNamesToldInTheTexts(): void
    {
        $this->assertSame('Caro-Kann Defense', self::firstPlayed('carokann'));
        $this->assertSame('Ruy Lopez', self::firstPlayed('ruylopez'));
        $this->assertSame('Ruy Lopez', self::firstPlayed('roy lopez'));
        foreach ([
            'colle zukertort'   => ["Queen's Pawn Game: Colle System", 'queens-pawn-game-colle-system', 'Zukertort'],
            'Legal'             => ['Italian Game: Paris Defense', 'italian-game-paris-defense', 'Légal Trap'],
            "legal's mate"      => ['Italian Game: Paris Defense', 'italian-game-paris-defense', 'Légal Trap'],
            'scholars mate'     => ["King's Pawn Game: Wayward Queen Attack", 'kings-pawn-game-wayward-queen-attack', "Scholar's Mate"],
            'halosar trap'      => ['Blackmar-Diemer Gambit Accepted: Ryder Gambit', 'blackmar-diemer-gambit-accepted-ryder-gambit', 'Halosar Trap'],
            'elephant trap'     => ["Queen's Gambit Declined: Modern Variation", 'queens-gambit-declined-modern-variation', 'Elephant Trap'],
            'fishing pole trap' => ['Ruy Lopez: Berlin Defense, Fishing Pole Variation', 'ruy-lopez-berlin-defense-fishing-pole-variation', 'Fishing Pole Trap'],
        ] as $q => [$name, $slug, $told]) {
            $this->assertSame($name, self::firstPlayed($q), $q);
            $this->assertStringContainsString($told, (string) file_get_contents(__DIR__ . "/../db/descriptions/$slug.md"), "$q: the page tells of it");
        }
    }

    #[TestDox('name search with no limit returns every name that matches, each once')]
    public function testNameSearchWithNoLimitReturnsEveryMatch(): void
    {
        // /search?q= lists them all; the suggestion list takes the first ten.
        $rows = array_map(static fn (int $i): array => Opening::indexRow([
            'id' => $i + 1, 'eco' => 'B20', 'name' => 'Sicilian Defense: Line ' . intdiv($i, 2), 'slug' => 's' . $i,
            'depth' => 1, 'move_count' => 4, 'popularity' => 500 - $i,
        ]), range(0, 119));
        $this->assertCount(60, Opening::rankByName($rows, 'sicilian', PHP_INT_MAX));
        $this->assertCount(10, Opening::rankByName($rows, 'sicilian', 10));
    }
}
