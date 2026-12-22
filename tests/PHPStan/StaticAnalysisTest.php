<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\PHPStan;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Runs PHPStan on the fixtures and compares its errors with the "error: <identifier>" markers in them.
 * Guards the TYPE ↔ @extends check and generic inference against PHPStan upgrades.
 */
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[Group('phpstan')]
final class StaticAnalysisTest extends TestCase
{
    public function testErrorsMatchTheMarkersInFixtures(): void
    {
        self::assertSame(self::expectedErrors(), self::actualErrors());
    }

    /**
     * @return list<string> "file:line identifier", sorted
     */
    private static function expectedErrors(): array
    {
        $expected = [];

        $files = glob(__DIR__ . '/fixtures/*.php');

        foreach ($files === false ? [] : $files as $file) {
            $lines = file($file);

            foreach ($lines === false ? [] : $lines as $index => $line) {
                if (preg_match_all('/error: ([\w.]+)/', $line, $matches) > 0) {
                    foreach ($matches[1] as $identifier) {
                        $expected[] = basename($file) . ':' . ($index + 1) . ' ' . $identifier;
                    }
                }
            }
        }

        sort($expected);

        return $expected;
    }

    /**
     * @return list<string> "file:line identifier", sorted
     */
    private static function actualErrors(): array
    {
        $root = \dirname(__DIR__, 2);
        $command = \sprintf(
            '%s %s analyse --configuration=%s --error-format=json --no-progress --memory-limit=1G 2>/dev/null',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($root . '/vendor/phpstan/phpstan/phpstan'),
            escapeshellarg(__DIR__ . '/phpstan.neon'),
        );
        $output = shell_exec($command);

        if (!\is_string($output)) {
            throw new RuntimeException('PHPStan did not run.');
        }

        /** @var array{files: array<string, array{messages: list<array{line: int, identifier?: string, message: string}>}>} $result */
        $result = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $actual = [];

        foreach ($result['files'] as $file => $data) {
            foreach ($data['messages'] as $message) {
                $actual[] = basename($file) . ':' . $message['line'] . ' ' . ($message['identifier'] ?? $message['message']);
            }
        }

        sort($actual);

        return $actual;
    }
}
