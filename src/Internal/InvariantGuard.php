<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use Closure;
use EugeneErg\Collections\Exception\UncheckedInstanceEscaped;
use ReflectionMethod;
use Throwable;
use WeakMap;

/**
 * Runs a collection's assertInvariants() without endless recursion and without unchecked leftovers.
 *
 * Inside assertInvariants() of a class, natural code such as $this->unique() or $this->filter(...)
 * creates new instances of the same class. Checking their invariants would call assertInvariants()
 * again, forever. So instances of the class being checked that are created during its check skip
 * their own check; they are temporaries derived from the instance under check. To make sure none of
 * them outlives the check unverified, they are tracked weakly: when the check ends, PHP has already
 * freed every temporary, and any that is still alive was kept somewhere, which is an error.
 *
 * @internal
 */
final class InvariantGuard
{
    /** @var array<class-string, bool> */
    private static array $hasInvariants = [];

    /** @var array<class-string, class-string> */
    private static array $checking = [];

    /** @var WeakMap<object, class-string>|null */
    private static ?WeakMap $unchecked = null;

    private function __construct() {}

    /**
     * @param class-string $base the class whose assertInvariants() is the empty default
     * @param Closure(): void $assert
     *
     * @throws UncheckedInstanceEscaped
     */
    public static function check(object $subject, string $base, Closure $assert): void
    {
        $class = $subject::class;

        if (!(self::$hasInvariants[$class] ??= (new ReflectionMethod($class, 'assertInvariants'))->getDeclaringClass()->getName() !== $base)) {
            return;
        }

        if (isset(self::$checking[$class])) {
            self::unchecked()[$subject] = $class;

            return;
        }

        self::$checking[$class] = $class;

        try {
            $assert();
        } catch (Throwable $exception) {
            self::forget($class);

            throw $exception;
        } finally {
            unset(self::$checking[$class]);
        }

        if (self::uncheckedCount($class) === 0) {
            return;
        }

        // A temporary in a reference cycle is freed only by the cycle collector.
        gc_collect_cycles();

        if (self::uncheckedCount($class) === 0) {
            return;
        }

        self::forget($class);

        throw UncheckedInstanceEscaped::from($class);
    }

    /**
     * @return WeakMap<object, class-string>
     */
    private static function unchecked(): WeakMap
    {
        return self::$unchecked ??= new WeakMap();
    }

    /**
     * @param class-string $class
     */
    private static function uncheckedCount(string $class): int
    {
        $count = 0;

        foreach (self::unchecked() as $uncheckedClass) {
            if ($uncheckedClass === $class) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * @param class-string $class
     */
    private static function forget(string $class): void
    {
        $map = self::unchecked();
        $escaped = [];

        foreach ($map as $object => $uncheckedClass) {
            if ($uncheckedClass === $class) {
                $escaped[] = $object;
            }
        }

        foreach ($escaped as $object) {
            unset($map[$object]);
        }
    }
}
