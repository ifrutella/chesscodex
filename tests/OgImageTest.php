<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** How a share card's title is broken into lines, with a font 10 px wide for every letter. */
final class OgImageTest extends TestCase
{
    /** @return list<string> */
    private static function lines(string $title, int $maxW, int $maxLines = 9): array
    {
        $measure = static fn (string $s): int => mb_strlen($s) * 10;
        return OgImage::fitLines(OgImage::wrap(OgImage::pieces($title), $maxW, $measure), $maxLines, $maxW, $measure, '…');
    }

    public function testWrapsBetweenWords(): void
    {
        self::assertSame(['Italian Game'], self::lines('Italian Game', 200));
        self::assertSame(['Sicilian', 'Defense:', 'Najdorf', 'Variation'], self::lines('Sicilian Defense: Najdorf Variation', 100));
    }

    public function testBreaksAfterHyphenWithoutAddingSpaces(): void
    {
        self::assertSame(['Bobotsov-', 'Korchnoi-', 'Petrosian'], self::lines('Bobotsov-Korchnoi-Petrosian', 120));
        self::assertSame(['Caro-Kann Defense'], self::lines('Caro-Kann Defense', 200));
    }

    public function testTooManyLinesEndWithEllipsis(): void
    {
        self::assertSame(['Sicilian', 'Defense…'], self::lines('Sicilian Defense: Najdorf Variation', 100, 2));
    }

    public function testOneLongWordLosesLetters(): void
    {
        self::assertSame(['Grünf…'], self::lines('Grünfeldverteidigung', 60));
    }
}
