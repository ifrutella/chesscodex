<?php
declare(strict_types=1);

/**
 * Draws the images og.php serves: the 1200×630 share card (site-wide, or one
 * opening's ECO code, name and position) and the 720×720 diagram of a position.
 * Requires GD with PNG and TTF support. After a change that shows in the
 * drawing raise Opening::OG_VERSION.
 */
final class OgImage
{
    private const WIDTH  = 1200;
    private const HEIGHT = 630;
    private const SQUARE = 60;                                                 // the card's board
    private const BOARD_LEFT = self::WIDTH - self::SQUARE * 8 - 80;
    private const LEFT       = 80;                                             // the card's text
    private const TEXT_WIDTH = self::BOARD_LEFT - 40 - self::LEFT;             // 40 px clear of the board

    /**
     * 84 px squares, rank numbers on the left and files below.
     *
     * @param array<string, mixed> $row eco, name, fen, uci of the opening
     */
    public static function diagram(array $row): GdImage
    {
        $font = self::pieceFont();
        $im = imagecreatetruecolor(720, 720);
        imagefilledrectangle($im, 0, 0, 720, 720, imagecolorallocate($im, 0xfa, 0xf7, 0xf0));
        self::drawBoard($im, (string) $row['fen'], 32, 16, 84, self::lastMove($row), $font);
        $label = imagecolorallocate($im, 0x6b, 0x6b, 0x6b);
        for ($i = 0; $i < 8; $i++) {
            if ($font !== null) {
                imagettftext($im, 13, 0, 10, 16 + $i * 84 + 48, $label, $font, (string) (8 - $i));
                imagettftext($im, 13, 0, 32 + $i * 84 + 36, 712, $label, $font, chr(97 + $i));
            } else {
                imagestring($im, 4, 12, 16 + $i * 84 + 34, (string) (8 - $i), $label);
                imagestring($im, 4, 32 + $i * 84 + 38, 696, chr(97 + $i), $label);
            }
        }
        return $im;
    }

    /**
     * The share card: the opening's, or without one the site's, with the starting position.
     *
     * @param array<string, mixed>|null $row eco, name, fen, uci of the opening
     */
    public static function card(?array $row): GdImage
    {
        $im = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($im, true);
        $colors = [
            'bg'     => imagecolorallocate($im, 0x16, 0x1f, 0x2e),  // deep navy
            'accent' => imagecolorallocate($im, 0x6e, 0xa3, 0xd4),  // codex accent
            'fg'     => imagecolorallocate($im, 0xfa, 0xf7, 0xf0),  // warm white
            'muted'  => imagecolorallocate($im, 0x9a, 0xbb, 0xd9),
        ];
        imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, $colors['bg']);

        $fen = $row ? (string) $row['fen'] : 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
        self::drawBoard($im, $fen, self::BOARD_LEFT, intdiv(self::HEIGHT - self::SQUARE * 8, 2), self::SQUARE,
            $row ? self::lastMove($row) : null, self::pieceFont());

        $ttf = self::textFont();
        if ($row && (string) $row['eco'] !== '') self::drawEco($im, (string) $row['eco'], $ttf, $colors);
        self::drawTitle($im, $row ? (string) $row['name'] : 'Caissa Codex', $ttf, $colors);
        self::drawSubtitle($im, ($row ? 'Caissa Codex' : 'Chess openings') . ' · chesscodex.org', $ttf, $colors);
        return $im;
    }

    /** @param array<string, mixed> $row */
    private static function lastMove(array $row): ?string
    {
        $moves = Opening::uci($row);
        return $moves ? (string) end($moves) : null;
    }

    /**
     * The ECO code centred in an accent box.
     *
     * @param array<string, int> $colors
     */
    private static function drawEco(GdImage $im, string $eco, ?string $ttf, array $colors): void
    {
        $tagTop = 80; $tagH = 56;
        if ($ttf !== null) {
            $b     = imagettfbbox(26, 0, $ttf, $eco) ?: array_fill(0, 8, 0);
            $codeW = $b[2] - $b[0];
            $tagW  = max(120, $codeW + 44);
            imagefilledrectangle($im, self::LEFT, $tagTop, (int) (self::LEFT + $tagW), $tagTop + $tagH, $colors['accent']);
            imagettftext($im, 26, 0,
                (int) (self::LEFT + ($tagW - $codeW) / 2 - $b[0]),
                (int) ($tagTop + ($tagH - ($b[1] - $b[5])) / 2 - $b[5]),
                $colors['bg'], $ttf, $eco);
        } else {
            $codeW = imagefontwidth(5) * strlen($eco) * 2;
            $tagW  = max(120, $codeW + 44);
            imagefilledrectangle($im, self::LEFT, $tagTop, self::LEFT + $tagW, $tagTop + $tagH, $colors['accent']);
            self::pixelText($im, $eco, 5, 2, (int) (self::LEFT + ($tagW - $codeW) / 2),
                (int) ($tagTop + ($tagH - imagefontheight(5) * 2) / 2), $colors['bg'], $colors['accent']);
        }
    }

    /**
     * Title: wrapped by measured width at the largest size whose lines fit
     * between the tag and the subtitle. Lines may also break after a hyphen
     * ("Bobotsov-Korchnoi-Petrosian" is too wide for one line); if nothing fits,
     * the last line ends with an ellipsis.
     *
     * @param array<string, int> $colors
     */
    private static function drawTitle(GdImage $im, string $title, ?string $ttf, array $colors): void
    {
        $titleTop = 176; $titleH = 320;
        $pieces   = self::pieces($title);
        if ($ttf !== null) {
            foreach ([54, 50, 46, 42, 38, 34, 30] as $size) {
                $measure  = static fn (string $s): int => self::ttfWidth($ttf, $size, $s);
                $lines    = self::wrap($pieces, self::TEXT_WIDTH, $measure);
                $b        = imagettfbbox($size, 0, $ttf, 'Hgjy') ?: array_fill(0, 8, 0);
                $ascent   = -$b[5];
                $step     = (int) round($size * 4 / 3 * 1.15);   // GD draws at 96 dpi: 1 pt = 4/3 px
                $maxLines = intdiv($titleH - $ascent - $b[1], $step) + 1;
                if (count($lines) <= $maxLines && max([0, ...array_map($measure, $lines)]) <= self::TEXT_WIDTH) break;
            }
            foreach (self::fitLines($lines, $maxLines, self::TEXT_WIDTH, $measure, '…') as $i => $line) {
                imagettftext($im, $size, 0, self::LEFT, (int) ($titleTop + $ascent + $i * $step), $colors['fg'], $ttf, $line);
            }
        } else {
            // Built-in font 5 (9×15 px) at 3×, or 2× for long titles.
            foreach ([3, 2] as $scale) {
                $measure  = static fn (string $s): int => imagefontwidth(5) * strlen($s) * $scale;
                $lines    = self::wrap($pieces, self::TEXT_WIDTH, $measure);
                $step     = 20 * $scale;
                $maxLines = intdiv($titleH - 15 * $scale, $step) + 1;
                if (count($lines) <= $maxLines && max([0, ...array_map($measure, $lines)]) <= self::TEXT_WIDTH) break;
            }
            foreach (self::fitLines($lines, $maxLines, self::TEXT_WIDTH, $measure, '...') as $i => $line) {
                self::pixelText($im, $line, 5, $scale, self::LEFT, $titleTop + $i * $step, $colors['fg'], $colors['bg']);
            }
        }
    }

    /**
     * Subtitle, shrunk (22 → 16 pt) until it fits left of the board.
     *
     * @param array<string, int> $colors
     */
    private static function drawSubtitle(GdImage $im, string $sub, ?string $ttf, array $colors): void
    {
        if ($ttf !== null) {
            foreach ([22, 20, 18, 16] as $subSize) {
                if (self::ttfWidth($ttf, $subSize, $sub) <= self::TEXT_WIDTH) break;
            }
            [$subLine] = self::fitLines([$sub], 1, self::TEXT_WIDTH,
                static fn (string $s): int => self::ttfWidth($ttf, $subSize, $s), '…');
            imagettftext($im, $subSize, 0, self::LEFT, self::HEIGHT - 80, $colors['muted'], $ttf, $subLine);
        } else {
            $subScale = imagefontwidth(4) * strlen($sub) * 2 <= self::TEXT_WIDTH ? 2 : 1;
            self::pixelText($im, $sub, 4, $subScale, self::LEFT, self::HEIGHT - 80 - imagefontheight(4) * $subScale, $colors['muted'], $colors['bg']);
        }
    }

    /**
     * The first TrueType font the host has; null if none (the text is then drawn
     * with GD's built-in bitmap fonts).
     */
    private static function textFont(): ?string
    {
        foreach ([
            // Common Linux paths
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
            // Windows local-dev paths
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
        ] as $f) {
            if (@is_file($f)) return $f;
        }
        return null;
    }

    /**
     * A font with DejaVu's chess glyphs (U+2654–265F), as on the server. Not Segoe
     * UI Symbol: its solid pawn has a hollow body and reads as a white one.
     */
    private static function pieceFont(): ?string
    {
        // DejaVu on the server; Segoe UI Symbol for the local copy on Windows.
        foreach (['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                  '/usr/share/fonts/dejavu/DejaVuSans.ttf', 'C:/Windows/Fonts/seguisym.ttf'] as $f) {
            if (@is_file($f)) return $f;
        }
        return null;
    }

    /**
     * The position of $fen as a diagram: $sq-pixel squares from ($x, $y), the
     * last move's squares tinted as on the site's board. A white piece is the
     * solid glyph in white under the outline glyph in black; without a font the
     * board is drawn empty.
     */
    private static function drawBoard(GdImage $im, string $fen, int $x, int $y, int $sq, ?string $lastMove, ?string $font): void
    {
        $colors = [
            'light' => imagecolorallocate($im, 0xf0, 0xd9, 0xb5), 'dark'   => imagecolorallocate($im, 0xb5, 0x88, 0x63),
            'hiL'   => imagecolorallocate($im, 0xcd, 0xd2, 0x6a), 'hiD'    => imagecolorallocate($im, 0xaa, 0xa2, 0x3a),
            'white' => imagecolorallocate($im, 0xff, 0xff, 0xff), 'black'  => imagecolorallocate($im, 0x00, 0x00, 0x00),
        ];
        $hi = $lastMove !== null ? [substr($lastMove, 0, 2), substr($lastMove, 2, 2)] : [];
        for ($r = 0; $r < 8; $r++) {
            for ($f = 0; $f < 8; $f++) {
                $lightSq = ($r + $f) % 2 === 0;
                $name    = chr(97 + $f) . (8 - $r);
                $color   = in_array($name, $hi, true) ? ($lightSq ? $colors['hiL'] : $colors['hiD']) : ($lightSq ? $colors['light'] : $colors['dark']);
                imagefilledrectangle($im, $x + $f * $sq, $y + $r * $sq, $x + ($f + 1) * $sq - 1, $y + ($r + 1) * $sq - 1, $color);
            }
        }
        if ($font === null) return;

        $solid   = ['k' => '♚', 'q' => '♛', 'r' => '♜', 'b' => '♝', 'n' => '♞', 'p' => '♟'];
        $outline = ['k' => '♔', 'q' => '♕', 'r' => '♖', 'b' => '♗', 'n' => '♘', 'p' => '♙'];
        $size    = $sq * 0.6;    // points; GD renders at 96 dpi, so ~0.8 of the square
        // One baseline for every piece, from the king's box, as in printed diagrams.
        $kb      = imagettfbbox($size, 0, $font, $solid['k']) ?: array_fill(0, 8, 0);
        $baseOff = intdiv($sq - ($kb[1] - $kb[5]), 2) - $kb[5];
        foreach (explode('/', explode(' ', $fen)[0]) as $r => $rank) {
            $f = 0;
            foreach (str_split($rank) as $ch) {
                if (ctype_digit($ch)) { $f += (int) $ch; continue; }
                $p  = strtolower($ch);
                $b  = imagettfbbox($size, 0, $font, $solid[$p]) ?: array_fill(0, 8, 0);
                $gx = $x + $f * $sq + intdiv($sq - ($b[2] - $b[0]), 2) - $b[0];
                $gy = $y + $r * $sq + $baseOff;
                if (ctype_upper($ch)) {
                    imagettftext($im, $size, 0, $gx, $gy, $colors['white'], $font, $solid[$p]);
                    imagettftext($im, $size, 0, $gx, $gy, $colors['black'], $font, $outline[$p]);
                } else {
                    imagettftext($im, $size, 0, $gx, $gy, $colors['black'], $font, $solid[$p]);
                }
                $f++;
            }
        }
    }

    /** Width in px of $s drawn with imagettftext() from x = 0 (bearing included). */
    private static function ttfWidth(string $ttf, float $size, string $s): int
    {
        $b = imagettfbbox($size, 0, $ttf, $s);
        return $b ? max($b[2], $b[4]) : 0;
    }

    /**
     * Splits a title into the pieces a line may break between: words, and the
     * parts of hyphenated words (after each "-"). Returns [[text, spaceBefore], …].
     *
     * @return list<array{0: string, 1: bool}>
     */
    public static function pieces(string $text): array
    {
        $pieces = [];
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $w => $word) {
            foreach (preg_split('/(?<=-)(?=.)/u', $word) ?: [$word] as $p => $part) {
                $pieces[] = [$part, $w > 0 && $p === 0];
            }
        }
        return $pieces;
    }

    /**
     * Greedy wrap of self::pieces() into lines no wider than $maxW where possible.
     *
     * @param list<array{0: string, 1: bool}> $pieces
     * @return list<string>
     */
    public static function wrap(array $pieces, int $maxW, callable $measure): array
    {
        $lines = [];
        $cur   = '';
        foreach ($pieces as [$text, $space]) {
            $candidate = $cur === '' ? $text : $cur . ($space ? ' ' : '') . $text;
            if ($cur !== '' && $measure($candidate) > $maxW) {
                $lines[] = $cur;
                $cur     = $text;
            } else {
                $cur = $candidate;
            }
        }
        if ($cur !== '') $lines[] = $cur;
        return $lines;
    }

    /**
     * Keeps at most $maxLines lines. The last kept line of a longer title, and
     * any line still wider than $maxW, lose words (or letters, for one long
     * word) until they fit with $ellipsis appended.
     *
     * @param list<string> $lines
     * @return list<string>
     */
    public static function fitLines(array $lines, int $maxLines, int $maxW, callable $measure, string $ellipsis): array
    {
        $cut   = count($lines) > $maxLines;
        $lines = array_slice($lines, 0, max(1, $maxLines));
        $last  = count($lines) - 1;
        foreach ($lines as $i => $line) {
            if ($measure($line) <= $maxW && !($cut && $i === $last)) continue;
            $s = $line;
            while ($s !== '' && $measure(rtrim($s, ' ,:;-') . $ellipsis) > $maxW) {
                $space = mb_strrpos($s, ' ');
                $s = $space !== false ? mb_substr($s, 0, $space) : mb_substr($s, 0, -1);
            }
            $lines[$i] = rtrim($s, ' ,:;-') . $ellipsis;
        }
        return $lines;
    }

    /** Draws $s in built-in font $font, scaled $scale× pixel by pixel, top-left at ($x, $y). */
    private static function pixelText(GdImage $im, string $s, int $font, int $scale, int $x, int $y, int $fg, int $bg): void
    {
        $w   = max(1, imagefontwidth($font) * strlen($s));
        $h   = max(1, imagefontheight($font));
        $tmp = imagecreatetruecolor($w, $h);
        imagefilledrectangle($tmp, 0, 0, $w, $h, $bg);
        imagestring($tmp, $font, 0, 0, $s, $fg);
        imagecopyresized($im, $tmp, $x, $y, 0, 0, $w * $scale, $h * $scale, $w, $h);
    }
}
