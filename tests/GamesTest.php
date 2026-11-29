<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class GamesTest extends TestCase
{
    #[TestDox('dayNumber: day 1 from FIRST_DAY 00:00 UTC, the next at midnight, never below 1')]
    public function testDayNumber(): void
    {
        $first = (new DateTimeImmutable(Games::FIRST_DAY, new DateTimeZone('UTC')))->getTimestamp();
        $this->assertSame(1, Games::dayNumber($first));
        $this->assertSame(1, Games::dayNumber($first + 86399));
        $this->assertSame(2, Games::dayNumber($first + 86400));
        $this->assertSame(1, Games::dayNumber($first - 5 * 86400));
        $this->assertSame('November 30, 2026', Games::dateLabel(2));
    }

    #[TestDox('requestedDay: a past day from ?day=N, today for a future or malformed one')]
    public function testRequestedDay(): void
    {
        $this->assertSame(3, Games::requestedDay('3', 5));
        $this->assertSame(5, Games::requestedDay('6', 5));
        $this->assertSame(5, Games::requestedDay('0', 5));
        $this->assertSame(5, Games::requestedDay('2x', 5));
        $this->assertSame(5, Games::requestedDay(null, 5));
        $this->assertSame(5, Games::requestedDay(['3'], 5));
    }

    #[TestDox('openingQuiz: five questions, four different names each, the line\'s own among them')]
    public function testOpeningQuizShape(): void
    {
        $lines = self::lines();
        $quiz  = Games::buildOpeningQuiz($lines, 7);
        $this->assertCount(Games::PER_DAY, $quiz);
        $nameOf = array_column($lines, 'name', 'slug');
        $slugs  = [];
        foreach ($quiz as $q) {
            $this->assertCount(4, $q['options']);
            $this->assertCount(4, array_unique($q['options']));
            $this->assertSame($nameOf[$q['slug']], $q['options'][$q['answer']]);
            $slugs[] = $q['slug'];
        }
        $this->assertCount(Games::PER_DAY, array_unique($slugs), 'no line twice in a day');
        $this->assertSame($quiz, Games::buildOpeningQuiz($lines, 7), 'same day, same questions');
        $this->assertNotSame($quiz, Games::buildOpeningQuiz($lines, 8));
    }

    #[TestDox('openingQuiz: one wrong name from the same opening when there is one, the rest start with the same move')]
    public function testOpeningQuizDistractors(): void
    {
        $lines = self::lines();
        $first = array_column($lines, 'uci', 'name');
        foreach (Games::buildOpeningQuiz($lines, 3) as $q) {
            $answer = $q['options'][$q['answer']];
            $wrong  = array_values(array_diff($q['options'], [$answer]));
            $same   = array_filter($wrong, static fn (string $n): bool => Games::family($n) === Games::family($answer));
            $this->assertCount(1, $same, "one more $answer-family name");
            foreach (array_diff($wrong, $same) as $n) {
                $this->assertSame(explode(' ', $first[$answer])[0], explode(' ', $first[$n])[0], "$n starts like $answer");
            }
        }
    }

    #[TestDox('RatingGames::fromPgn keeps rated blitz and rapid games of close ratings')]
    public function testFromPgnKeeps(): void
    {
        $games = self::fixtureGames();
        $blitz = RatingGames::fromPgn(...$games['Q8ku5wgM']);
        $this->assertNotNull($blitz);
        $this->assertSame(['Q8ku5wgM', 1825, 1790, 'blitz', '300+0', '1/2-1/2', 'Normal', '2026-10-01'],
            [$blitz['game_id'], $blitz['white_elo'], $blitz['black_elo'], $blitz['speed'], $blitz['time_control'],
             $blitz['result'], $blitz['termination'], $blitz['played']]);
        $this->assertStringStartsWith('d4 Nf6 Nf3 d6 e3 g6 c4 Bg7', $blitz['moves']);
        $this->assertSame('rapid', RatingGames::fromPgn(...$games['BsMJhgle'])['speed'] ?? null);

        // Clock and eval comments and ?! marks are dropped; a time forfeit counts.
        $evals = RatingGames::fromPgn(...$games['XUH2KfbG']);
        $this->assertNotNull($evals);
        $this->assertSame(0, preg_match('/[{}?!%]/', $evals['moves']));
        $this->assertSame(1810, RatingGames::average(1825, 1794));
    }

    #[TestDox('RatingGames::fromPgn leaves out bullet, BOT, titled, far-apart, abandoned and cut-off games')]
    public function testFromPgnLeavesOut(): void
    {
        $games = self::fixtureGames();
        $this->assertNull(RatingGames::fromPgn(...$games['TzWqUfof']), 'bullet');
        $this->assertNull(RatingGames::fromPgn(...$games['Hxhrw2e3']), 'BOT');
        $this->assertNull(RatingGames::fromPgn(...$games['AWu2fyIE']), '1500 against 1933');
        $this->assertNull(RatingGames::fromPgn(...$games['jafW8Ac2']), 'abandoned');
        [$tags, $moves] = $games['Q8ku5wgM'];
        $this->assertNull(RatingGames::fromPgn(['WhiteTitle' => 'FM'] + $tags, $moves), 'titled');
        $this->assertNull(RatingGames::fromPgn($tags, substr($moves, 0, intdiv(strlen($moves), 2))), 'cut off');
    }

    #[TestDox('sanMoves drops comments, variations, move numbers, marks and the result')]
    public function testSanMoves(): void
    {
        $this->assertSame(['e4', 'e5', 'Nf3', 'Nc6', 'Bb5'],
            RatingGames::sanMoves('1. e4 { [%clk 0:05:00] } 1... e5?! 2. Nf3 (2. f4 exf4 (2... d5)) 2... Nc6 $1 3.Bb5 1-0'));
    }

    #[TestDox('Puzzles::fromCsv keeps settled, popular, often played puzzles')]
    public function testPuzzlesFromCsv(): void
    {
        $f = fopen(__DIR__ . '/fixtures/lichess-puzzles.csv', 'r');
        $this->assertNotFalse($f);
        $col  = array_flip(array_map('strval', (array) fgetcsv($f, escape: '')));
        $kept = [];
        while (($row = fgetcsv($f, escape: '')) !== false) {
            $p = Puzzles::fromCsv($row, $col);
            if ($p !== null) $kept[] = $p[0];
        }
        fclose($f);
        // Left out: 0000H (92 plays), 000VW (deviation 109), 000Vc and 000aY (popularity 75), 000c8 (235 plays).
        $this->assertSame(['00008', '0000D', '0008Q', '0009B', '000Pw', '000Sa', '000Zo'], $kept);
        $this->assertSame(1800, Puzzles::bandOf(1819));
    }

    /**
     * Fixture games (cut from the Lichess database of October 2026) by id: [tags, movetext].
     *
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    private static function fixtureGames(): array
    {
        $out = [];
        foreach (preg_split('/\n\n(?=\[Event )/', trim((string) file_get_contents(__DIR__ . '/fixtures/lichess-games.pgn'))) ?: [] as $game) {
            $tags = [];
            $moves = '';
            foreach (explode("\n", $game) as $line) {
                if (preg_match('/^\[(\w+) "(.*)"\]$/', $line, $m)) $tags[$m[1]] = $m[2];
                elseif (trim($line) !== '') $moves .= ' ' . $line;
            }
            $out[substr($tags['Site'], -8)] = [$tags, $moves];
        }
        return $out;
    }

    /**
     * Lines shaped like Games::quizLines(): eight openings × five lines each, so
     * every question can have a same-family name and same-first-move names.
     *
     * @return list<array{id: int, name: string, slug: string, eco: string, uci: string}>
     */
    private static function lines(): array
    {
        $openings = [
            'Sicilian Defense' => 'e2e4 c7c5', 'French Defense' => 'e2e4 e7e6', 'Caro-Kann Defense' => 'e2e4 c7c6',
            'Pirc Defense' => 'e2e4 d7d6', "Queen's Gambit Declined" => 'd2d4 d7d5 c2c4 e7e6',
            'Slav Defense' => 'd2d4 d7d5 c2c4 c7c6', 'Dutch Defense' => 'd2d4 f7f5', 'Benoni Defense' => 'd2d4 g8f6 c2c4 c7c5',
        ];
        $out = [];
        $id = 0;
        for ($v = 0; $v < 5; $v++) {
            foreach ($openings as $name => $uci) {
                $id++;
                $full = $v === 0 ? $name : "$name: Variation $v";
                $out[] = ['id' => $id, 'name' => $full, 'slug' => 'line-' . $id, 'eco' => 'A00', 'uci' => $uci . ' a2a3 a7a6'];
            }
        }
        return $out;
    }
}
