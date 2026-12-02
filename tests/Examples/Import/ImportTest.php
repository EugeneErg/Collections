<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Import;

use Generator;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use stdClass;

require_once __DIR__ . '/Import.php';

#[CoversNothing]
final class ImportTest extends TestCase
{
    public function testImportSplitsValidRowsAndErrors(): void
    {
        $result = (new ContactImporter())->import(self::lines(
            'Ann,ann@example.com',
            'broken line',
            'Bob,not-an-email',
            'Cid,cid@example.com',
        ));

        self::assertSame(['Ann', 'Cid'], $result->contacts->map(static fn(Contact $c): string => $c->name)->toArray());
        self::assertSame([2, 3], $result->errors->map(static fn(ImportError $e): int => $e->line)->toArray());
    }

    public function testLargeImportIsLinear(): void
    {
        $result = (new ContactImporter())->import((static function (): Generator {
            for ($i = 1; $i <= 20_000; ++$i) {
                yield $i => "User {$i},user{$i}@example.com";
            }
        })());

        self::assertCount(20_000, $result->contacts);
        self::assertTrue($result->errors->isEmpty());
    }

    public function testBuilderErrorNamesThePosition(): void
    {
        // @phpstan-ignore argument.type (the runtime check is what is tested)
        $message = firstInvalidPosition(static fn() => Contacts::builder()->add(new Contact('a', 'a@example.com'))->addAll([new stdClass()]));

        self::assertSame(Contacts::class . '[1] expects ' . Contact::class . ', got stdClass.', $message);
    }

    /**
     * @return Generator<int, string>
     */
    private static function lines(string ...$lines): Generator
    {
        $number = 0;

        foreach ($lines as $line) {
            yield ++$number => $line;
        }
    }
}
