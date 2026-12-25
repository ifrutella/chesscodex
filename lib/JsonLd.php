<?php
declare(strict_types=1);

/**
 * The structured data (schema.org JSON-LD) in a page's <head>: a template puts
 * the nodes that describe it into $jsonLd, layout.php prints them.
 * $base is the site's absolute root, without the slash at the end.
 */
final class JsonLd
{
    /**
     * @param array<string, mixed> ...$nodes
     * @return array<string, mixed>
     */
    public static function graph(array ...$nodes): array
    {
        return ['@context' => 'https://schema.org', '@graph' => $nodes];
    }

    /**
     * The site itself, then the given [name, absolute URL] steps down to the page.
     *
     * @param array{string, string} ...$steps
     * @return array<string, mixed>
     */
    public static function breadcrumbs(string $base, array ...$steps): array
    {
        $items = [];
        foreach ([[t('site.name'), $base . '/'], ...$steps] as [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $name, 'item' => $url];
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /**
     * A page about something: $type is CollectionPage for a list, AboutPage, …
     *
     * @return array<string, mixed>
     */
    public static function page(string $type, string $name, string $url, string $description): array
    {
        return ['@type' => $type, 'name' => $name, 'url' => $url, 'description' => $description, 'inLanguage' => 'en'];
    }

    /**
     * A page that lists openings in order.
     *
     * @param array<array<string, mixed>> $openings rows with 'name' and 'slug'
     * @return array<string, mixed>
     */
    public static function openingList(string $base, string $name, string $url, string $description, array $openings): array
    {
        $items = [];
        foreach ($openings as $o) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $o['name'], 'url' => $base . '/openings/' . $o['slug']];
        }
        return self::page('CollectionPage', $name, $url, $description)
            + ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]];
    }

    /**
     * A tool or game that runs in the page.
     *
     * @return array<string, mixed>
     */
    public static function webApp(string $name, string $url, string $description): array
    {
        return [
            '@type'               => 'WebApplication',
            'name'                => $name,
            'url'                 => $url,
            'description'         => $description,
            'applicationCategory' => 'GameApplication',
            'operatingSystem'     => 'Any',
            'isAccessibleForFree' => true,
            'inLanguage'          => 'en',
        ];
    }
}
