<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SubmissionsTest extends TestCase
{
    #[TestDox('a suggestion loses its name, email and IP address after 30 days and keeps its text')]
    public function testEraseAuthors(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec((string) file_get_contents(__DIR__ . '/../db/schema.sqlite.sql'));
        $add = $db->prepare("INSERT INTO codex_submissions (opening_id, author_name, author_email, markdown, created_at, ip_address)
                             VALUES (1, 'Ann', 'ann@example.com', :text, :at, '192.0.2.1')");
        foreach (['old' => 31, 'recent' => 29] as $text => $days) {
            $add->execute(['text' => $text, 'at' => date('Y-m-d H:i:s', time() - $days * 86400)]);
        }
        Submissions::eraseAuthors($db);
        $this->assertSame([
            ['old', null, null, null],
            ['recent', 'Ann', 'ann@example.com', '192.0.2.1'],
        ], $db->query('SELECT markdown, author_name, author_email, ip_address FROM codex_submissions ORDER BY id')->fetchAll(PDO::FETCH_NUM));
    }
}
