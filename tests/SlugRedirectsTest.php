<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SlugRedirectsTest extends TestCase
{
    public function testRenamedLineRedirectsToItsNewSlug(): void
    {
        $this->assertSame('indian-defense-budapest-gambit', SlugRedirects::target('indian-defense-budapest-defense'));
        $this->assertNull(SlugRedirects::target('sicilian-defense'));
    }

    public function testEveryRedirectLandsOnAPageInOneHop(): void
    {
        $map = SlugRedirects::all();
        $this->assertNotEmpty($map);
        foreach ($map as $from => $to) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $to, $from);
            $this->assertNotSame($from, $to);
            $this->assertArrayNotHasKey($to, $map, "$from -> $to redirects again");
        }
    }

    public function testNoDescriptionSitsAtAnOldSlug(): void
    {
        foreach (array_keys(SlugRedirects::all()) as $from) {
            $this->assertFileDoesNotExist(__DIR__ . "/../db/descriptions/$from.md");
        }
    }
}
