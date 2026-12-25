<?php
declare(strict_types=1);

/**
 * Dynamic Open Graph / Twitter Card image generator. Produces a PNG:
 *   /og.php                          → 1200×630 site-wide card (homepage, search)
 *   /og.php?slug=<slug>              → 1200×630 card: ECO, name and the position
 *   /og.php?slug=<slug>&kind=diagram → 720×720 diagram of the position, shown on
 *                                      the opening page (and to Google Images)
 *
 * Cached on disk (db/og_cache/) for 30 days per slug so repeated crawler
 * hits don't burn GD time. A card drawn before lib/OgImage.php (the drawing)
 * was last deployed is redrawn — by ctime, since the upload keeps the laptop's
 * mtime, which can be older than cards the previous code drew. The og:image
 * URL carries ?v=<Opening::OG_VERSION>: raised after a change of the drawing,
 * it makes Cloudflare and social sites fetch the new card instead of the one
 * they keep for 30 days.
 */

require __DIR__ . '/_composer_vendor/autoload.php';

header('Content-Type: image/png');
header('Cache-Control: public, max-age=2592000, immutable');

if (!function_exists('imagecreatetruecolor')) {
    // GD missing — fall back to the static branded card.
    http_response_code(500);
    header('Cache-Control: no-store');   // errors are not cached for 30 days
    exit;
}

$slug = (string) ($_GET['slug'] ?? '');
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower($slug)) ?: '';

// Only a real opening's slug is drawn and cached under its name. Otherwise an
// attacker can write 1000s of og_cache/<random>.png files by spraying random
// slugs. Unknown slugs get the site-wide card, cached as "__site__".
$row = null;
if ($slug !== '') {
    $stmt = chess_codex_db()->prepare("SELECT eco, name, fen, uci FROM codex_openings WHERE slug = :s LIMIT 1");
    $stmt->execute(['s' => $slug]);
    $row = $stmt->fetch() ?: null;
}

$diagram = ($_GET['kind'] ?? '') === 'diagram';
// The diagram shown on the site's own pages comes as WebP (a third of the
// PNG's size); the PNG stays for share cards, image search and old browsers.
$webp = $diagram && ($_GET['format'] ?? '') === 'webp' && function_exists('imagewebp');
if ($webp) header('Content-Type: image/webp');
if ($diagram && $row === null) {   // nothing to draw
    http_response_code(404);
    header('Cache-Control: no-store');   // the line may exist later
    exit;
}

$cacheDir = __DIR__ . '/db/og_cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheKey  = ($diagram ? 'diagram-' : '') . ($row !== null ? $slug : '__site__');
$cachePath = $cacheDir . '/' . $cacheKey . ($webp ? '.webp' : '.png');
// Defensive: only treat the cached file as a hit if it's non-trivially sized.
// A 0-byte file means a previous write was interrupted — better regenerate.
if (is_file($cachePath) && filesize($cachePath) > 1024 && (time() - filemtime($cachePath)) < 2592000
    && filemtime($cachePath) >= filectime(__DIR__ . '/lib/OgImage.php')) {
    header('X-Cache: HIT');
    readfile($cachePath);
    exit;
}

$im = $diagram ? OgImage::diagram($row) : OgImage::card($row);
header('X-Cache: MISS');
if ($webp) {
    @imagewebp($im, $cachePath, 80);
    imagewebp($im, null, 80);
} else {
    @imagepng($im, $cachePath, 6);
    imagepng($im, null, 6);
}
