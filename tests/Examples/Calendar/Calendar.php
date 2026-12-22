<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Calendar;

use DateTimeImmutable;
use DomainException;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;

final readonly class Event
{
    public function __construct(
        public string $title,
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public string $room,
    ) {
        if ($end <= $start) {
            throw new DomainException('An event must end after it starts.');
        }
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function day(): string
    {
        return $this->start->format('Y-m-d');
    }
}

/**
 * A room's schedule: events never overlap.
 *
 * @extends ImmutableList<Event>
 */
final readonly class Schedule extends ImmutableList
{
    protected const TYPE = Event::class;

    public function book(Event $event): self
    {
        return $this->append($event)->sortBy(static fn(Event $e): DateTimeImmutable => $e->start);
    }

    public function between(DateTimeImmutable $from, DateTimeImmutable $to): self
    {
        return $this->filter(static fn(Event $e): bool => $e->start >= $from && $e->start < $to);
    }

    public function next(DateTimeImmutable $now): ?Event
    {
        return $this->findOrNull(static fn(Event $e): bool => $e->start >= $now);
    }

    /**
     * @return ImmutableMap<string, static>
     */
    public function byDay(): ImmutableMap
    {
        return $this->groupBy(static fn(Event $e): string => $e->day());
    }

    public function busyMinutes(): int
    {
        return $this->reduce(
            static fn(int $sum, Event $e): int => $sum + intdiv($e->end->getTimestamp() - $e->start->getTimestamp(), 60),
            0,
        );
    }

    protected function assertInvariants(): void
    {
        // Neighbours: zip() with drop(1) (see the README recipes).
        // Sorted by start, an overlap always shows up between neighbours.
        $sorted = $this->sortBy(static fn(Event $e): DateTimeImmutable => $e->start);
        $clash = $sorted->zip($sorted->drop(1))->findOrNull(static fn(array $pair): bool => $pair[0]->overlaps($pair[1]));

        if ($clash !== null) {
            throw new DomainException(\sprintf('"%s" overlaps "%s".', $clash[1]->title, $clash[0]->title));
        }
    }
}
