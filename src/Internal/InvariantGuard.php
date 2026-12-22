<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use Closure;
use EugeneErg\Collections\Exception\UncheckedInstanceEscaped;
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
    /** @var array<class-string, WeakMap<object, class-string>|null> by class under check: its temporaries, once there are any */
    private static array $checking = [];

    private function __construct() {}

    /**
     * @param Closure(): void $assert
     *
     * @throws UncheckedInstanceEscaped
     */
    public static function check(object $subject, Closure $assert): void
    {
        $class = $subject::class;

        if (\array_key_exists($class, self::$checking)) {
            self::$checking[$class] ??= self::noTemporaries();
            self::$checking[$class][$subject] = $class;

            return;
        }

        self::$checking[$class] = null;

        try {
            $assert();
            $temporaries = self::$checking[$class] ?? null;
        } finally {
            unset(self::$checking[$class]);
        }

        if ($temporaries === null || self::isEmpty($temporaries)) {
            return;
        }

        // A temporary in a reference cycle is freed only by the cycle collector.
        gc_collect_cycles();

        if (!self::isEmpty($temporaries)) {
            throw UncheckedInstanceEscaped::from($class);
        }
    }

    /**
     * @return WeakMap<object, class-string>
     */
    private static function noTemporaries(): WeakMap
    {
        return new WeakMap();
    }

    /**
     * @param WeakMap<object, class-string> $temporaries
     */
    private static function isEmpty(WeakMap $temporaries): bool
    {
        return \count($temporaries) === 0;
    }
}
