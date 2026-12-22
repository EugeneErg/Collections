<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DomainException;
use EugeneErg\Collections\Exception\UncheckedInstanceEscaped;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Tests\Fixture\Leak;
use EugeneErg\Collections\Tests\Fixture\LeakThenTemporary;
use EugeneErg\Collections\Tests\Fixture\LeakyScores;
use EugeneErg\Collections\Tests\Fixture\LeakyWords;
use EugeneErg\Collections\Tests\Fixture\NoBanned;
use EugeneErg\Collections\Tests\Fixture\Node;
use EugeneErg\Collections\Tests\Fixture\Nodes;
use EugeneErg\Collections\Tests\Fixture\Scores;
use EugeneErg\Collections\Tests\Fixture\Sentence;
use EugeneErg\Collections\Tests\Fixture\ShortList;
use EugeneErg\Collections\Tests\Fixture\SometimesLeaky;
use EugeneErg\Collections\Tests\Fixture\UniqueWords;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Fixture/Invariants.php';

#[CoversClass(InvariantGuard::class)]
#[CoversClass(UncheckedInstanceEscaped::class)]
#[UsesClass(ImmutableList::class)]
#[UsesClass(ImmutableMap::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(NaturalOrder::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(Checked::class)]
final class InvariantGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        Leak::$kept = null;
    }

    public function testInvariantsMayUseOperationsOfTheirOwnClass(): void
    {
        self::assertSame(['a', 'b'], UniqueWords::of('a', 'b')->toArray());
        self::assertSame(['b', 'a'], UniqueWords::of('a', 'b')->reverse()->toArray());
    }

    public function testInvariantStillFails(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Duplicate word.');

        UniqueWords::of('a', 'a');
    }

    public function testTemporariesMayViolateTheInvariant(): void
    {
        self::assertCount(2, ShortList::of('a', 'b'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Too many long words.');

        ShortList::of('long', 'longer', 'longest');
    }

    public function testKeepingATemporaryIsAnError(): void
    {
        $this->expectException(UncheckedInstanceEscaped::class);
        $this->expectExceptionMessage(LeakyWords::class . '::assertInvariants() kept a ' . LeakyWords::class . ' created during the check.');

        LeakyWords::of('a');
    }

    public function testLeakMessage(): void
    {
        try {
            LeakyWords::of('a');
            self::fail('A leak must be reported.');
        } catch (UncheckedInstanceEscaped $e) {
            self::assertSame(
                LeakyWords::class . '::assertInvariants() kept a ' . LeakyWords::class . ' created during the check. '
                . 'Instances created inside assertInvariants() skip their own invariant check, so they must not outlive it.',
                $e->getMessage(),
            );
        }
    }

    public function testAKeptTemporaryIsFoundAmongFreedOnes(): void
    {
        $this->expectException(UncheckedInstanceEscaped::class);

        LeakThenTemporary::of('a', 'b');
    }

    public function testAReportedLeakDoesNotAffectTheNextCheck(): void
    {
        try {
            SometimesLeaky::of('leak');
        } catch (UncheckedInstanceEscaped) {
        }

        self::assertNotNull(Leak::$kept, 'the leaked temporary is still alive');
        self::assertSame(['ok'], SometimesLeaky::of('ok')->toArray());
    }

    public function testAFailedCheckDoesNotAffectTheNextCheck(): void
    {
        try {
            SometimesLeaky::of('fail');
        } catch (DomainException) {
        }

        self::assertNotNull(Leak::$kept, 'the temporary kept before the failure is still alive');
        self::assertSame(['ok'], SometimesLeaky::of('ok')->toArray());
    }

    public function testNoCycleCollectionWhenNothingWasKept(): void
    {
        $runs = gc_status()['runs'];

        for ($i = 0; $i < 100; ++$i) {
            UniqueWords::of('a', 'b')->reverse();
        }

        self::assertSame($runs, gc_status()['runs'], 'collecting cycles on every check would be a performance bug');
    }

    public function testCheckingWorksAgainAfterALeak(): void
    {
        try {
            LeakyWords::of('a');
        } catch (UncheckedInstanceEscaped) {
        }

        Leak::$kept = null;

        self::assertSame(['a', 'b'], UniqueWords::of('a', 'b')->toArray());
        $this->expectException(UncheckedInstanceEscaped::class);

        LeakyWords::of('b');
    }

    public function testTemporaryInAReferenceCycleIsNotALeak(): void
    {
        self::assertCount(1, Nodes::of(new Node()));
    }

    public function testTrackingIsResetWhenTheInvariantThrows(): void
    {
        try {
            NoBanned::of('banned');
            self::fail('The invariant must throw.');
        } catch (DomainException) {
        }

        self::assertSame(['fine'], NoBanned::of('fine')->toArray());
    }

    public function testOtherClassesCreatedDuringTheCheckAreChecked(): void
    {
        self::assertCount(2, Sentence::of('a', 'b'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Duplicate word.');

        Sentence::of('a', 'a');
    }

    public function testMapInvariants(): void
    {
        self::assertSame(['a' => 1], Scores::fromIterable(['a' => 1])->toArray());

        $this->expectException(DomainException::class);

        Scores::fromIterable(['a' => -1]);
    }

    public function testMapLeak(): void
    {
        $this->expectException(UncheckedInstanceEscaped::class);

        LeakyScores::fromIterable(['a' => 1]);
    }
}
