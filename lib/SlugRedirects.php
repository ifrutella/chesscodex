<?php
declare(strict_types=1);

/**
 * Old opening slugs and the slug each now lives at (db/redirects.tsv, written
 * by tools/update-openings.php when Lichess renames or drops a line). Read
 * only on the way to a 404, so pages that exist never pay for it.
 */
final class SlugRedirects
{
    public static function target(string $slug): ?string
    {
        return self::all()[strtolower($slug)] ?? null;
    }

    /** @return array<string, string> old slug => new slug */
    public static function all(string $file = __DIR__ . '/../db/redirects.tsv'): array
    {
        $map = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $line) {
            if ($i === 0) continue;   // header: old_slug	new_slug
            [$old, $new] = explode("\t", $line) + ['', ''];
            if ($old !== '' && $new !== '') $map[$old] = $new;
        }
        return $map;
    }
}
