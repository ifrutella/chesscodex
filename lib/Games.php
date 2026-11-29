<?php
declare(strict_types=1);

/**
 * The daily games under /games: one day number for everyone (UTC days from
 * FIRST_DAY), the points tables, and the day's "Guess the opening" questions,
 * built from the openings table. The answers ship with the page; scores are
 * kept in the visitor's browser.
 */
final class Games
{
    /** Day 1 of the daily games (UTC). */
    public const FIRST_DAY = '2026-11-29';

    /** Questions a day in each daily game. */
    public const PER_DAY = 5;

    /**
     * Guess the rating: [off by at most, points], closest first. The last row
     * takes every bigger miss.
     */
    public const RATING_POINTS = [[50, 100], [100, 75], [150, 50], [250, 25], [400, 0], [600, -25], [PHP_INT_MAX, -50]];

    /** Guess the opening: the line's name, another line of the same opening, or a different opening. */
    public const OPENING_POINTS = ['name' => 100, 'family' => 25, 'wrong' => -25];

    /** Day number of the moment $now (UTC): 1 on FIRST_DAY, never less. */
    public static function dayNumber(?int $now = null): int
    {
        $first = (new DateTimeImmutable(self::FIRST_DAY, new DateTimeZone('UTC')))->getTimestamp();
        return max(1, intdiv(($now ?? time()) - $first, 86400) + 1);
    }

    /** The day asked for with ?day=N when it has come, else today. */
    public static function requestedDay(mixed $param, int $today): int
    {
        $day = is_string($param) && ctype_digit($param) ? (int) $param : 0;
        return $day >= 1 && $day <= $today ? $day : $today;
    }

    /** "November 30, 2026" for day 1. */
    public static function dateLabel(int $day): string
    {
        return (new DateTimeImmutable(self::FIRST_DAY, new DateTimeZone('UTC')))
            ->modify('+' . ($day - 1) . ' days')->format('F j, Y');
    }

    /** The opening a line belongs to: its name up to the colon. */
    public static function family(string $name): string
    {
        return trim(explode(':', $name, 2)[0]);
    }

    /**
     * Day $day's "Guess the opening" questions. Cached per day, so a later
     * popularity update can't change the questions while the day is played.
     *
     * @return list<array{slug: string, eco: string, uci: string, options: list<string>, answer: int}>
     */
    public static function openingQuiz(int $day): array
    {
        /** @var list<array{slug: string, eco: string, uci: string, options: list<string>, answer: int}> */
        return Cache::remember('opening-quiz-v1-' . $day, 3 * 86400, static fn (): array => self::buildOpeningQuiz(self::quizLines(), $day));
    }

    /**
     * Each name's most played line of 4 to 14 plies, the 1,500 most played
     * names, most played first.
     *
     * @return list<array{id: int, name: string, slug: string, eco: string, uci: string}>
     */
    public static function quizLines(): array
    {
        $rows = chess_codex_db()->query(
            "SELECT id, name, slug, eco, uci FROM codex_openings
              WHERE move_count BETWEEN 4 AND 14 AND uci <> ''
              ORDER BY popularity DESC, id"
        )->fetchAll();
        $out  = [];
        $seen = [];
        foreach ($rows as $r) {
            $key = mb_strtolower((string) $r['name']);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $out[] = ['id' => (int) $r['id'], 'name' => (string) $r['name'], 'slug' => (string) $r['slug'],
                      'eco' => (string) $r['eco'], 'uci' => (string) $r['uci']];
            if (count($out) === 1500) break;
        }
        return $out;
    }

    /**
     * The questions of day $day from $lines (most played first): two among
     * the 150 most played names, two among the next 450, one among the next
     * 900, so the day goes from easy to hard. Each question offers four
     * names: the line's own, one more line of the same opening when there is
     * one, and openings that start with the same move. Same day, same lines:
     * the same questions.
     *
     * @param list<array{id: int, name: string, slug: string, eco: string, uci: string}> $lines
     * @return list<array{slug: string, eco: string, uci: string, options: list<string>, answer: int}>
     */
    public static function buildOpeningQuiz(array $lines, int $day): array
    {
        $tiers = [[0, 150], [0, 150], [150, 600], [150, 600], [600, 1500]];
        $out   = [];
        $used  = [];
        foreach ($tiers as $q => [$from, $to]) {
            $rank = static fn (string $s): int => crc32("$day:$q:$s");
            $pool = array_slice($lines, $from, $to - $from) ?: $lines;
            usort($pool, static fn (array $a, array $b): int => $rank((string) $a['id']) <=> $rank((string) $b['id']));
            $line = null;
            foreach ($pool as $p) {
                if (!isset($used[$p['name']])) { $line = $p; break; }
            }
            if ($line === null) continue;
            $used[$line['name']] = true;

            $family = self::family($line['name']);
            $first  = explode(' ', $line['uci'], 2)[0];
            $same = $start = $other = [];
            foreach ($lines as $l) {
                if ($l['name'] === $line['name']) continue;
                if (self::family($l['name']) === $family) $same[] = $l['name'];
                elseif (explode(' ', $l['uci'], 2)[0] === $first) $start[] = $l['name'];
                else $other[] = $l['name'];
            }
            $byRank = static function (array $names) use ($rank): array {
                usort($names, static fn (string $a, string $b): int => $rank("o:$a") <=> $rank("o:$b"));
                return $names;
            };
            $wrong = array_slice($byRank($same), 0, 1);
            foreach ([...$byRank($start), ...$byRank($other)] as $name) {
                if (count($wrong) === 3) break;
                if (!in_array($name, $wrong, true)) $wrong[] = $name;
            }
            $options = $byRank([$line['name'], ...$wrong]);
            $out[] = [
                'slug'    => $line['slug'],
                'eco'     => $line['eco'],
                'uci'     => $line['uci'],
                'options' => $options,
                'answer'  => (int) array_search($line['name'], $options, true),
            ];
        }
        return $out;
    }
}
