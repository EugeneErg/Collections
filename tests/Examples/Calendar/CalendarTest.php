<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Calendar;

use DateInterval;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Calendar.php';

#[CoversNothing]
final class CalendarTest extends TestCase
{
    public function testBookingKeepsEventsInOrder(): void
    {
        $schedule = Schedule::empty()
            ->book(self::event('Retro', '2026-12-03 15:00', 60))
            ->book(self::event('Standup', '2026-12-03 10:00', 15))
            ->book(self::event('Planning', '2026-12-04 11:00', 90));

        self::assertSame(['Standup', 'Retro', 'Planning'], self::titles($schedule));
        self::assertSame(165, $schedule->busyMinutes());
    }

    public function testOverlapsAreRejected(): void
    {
        $schedule = Schedule::of(self::event('Standup', '2026-12-03 10:00', 30));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('"Sync" overlaps "Standup".');

        $schedule->book(self::event('Sync', '2026-12-03 10:15', 30));
    }

    public function testQueries(): void
    {
        $schedule = Schedule::of(
            self::event('Standup', '2026-12-03 10:00', 15),
            self::event('Retro', '2026-12-03 15:00', 60),
            self::event('Planning', '2026-12-04 11:00', 90),
        );

        self::assertSame(['Retro'], self::titles($schedule->between(new DateTimeImmutable('2026-12-03 12:00'), new DateTimeImmutable('2026-12-04 00:00'))));
        self::assertSame('Planning', $schedule->next(new DateTimeImmutable('2026-12-03 16:00'))?->title);
        self::assertNull($schedule->next(new DateTimeImmutable('2026-12-05')));

        $byDay = $schedule->byDay();

        self::assertSame(['2026-12-03', '2026-12-04'], $byDay->keys()->toArray());
        self::assertSame(['Standup', 'Retro'], self::titles($byDay->get('2026-12-03')));
    }

    public function testDatesSortNaturally(): void
    {
        $dates = Schedule::of(self::event('B', '2026-12-04 10:00', 10), self::event('A', '2026-12-03 10:00', 10))
            ->map(static fn(Event $e): DateTimeImmutable => $e->start)
            ->sort();

        self::assertSame('2026-12-03', $dates->first()->format('Y-m-d'));
    }

    private static function event(string $title, string $start, int $minutes): Event
    {
        $from = new DateTimeImmutable($start);

        return new Event($title, $from, $from->add(new DateInterval("PT{$minutes}M")), 'A');
    }

    /**
     * @return list<string>
     */
    private static function titles(Schedule $schedule): array
    {
        return $schedule->map(static fn(Event $e): string => $e->title)->toArray();
    }
}
