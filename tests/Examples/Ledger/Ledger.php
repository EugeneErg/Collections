<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Ledger;

use DomainException;
use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;

enum Currency: string
{
    case Eur = 'EUR';
    case Usd = 'USD';
}

final readonly class Money
{
    public function __construct(public int $cents, public Currency $currency) {}

    public static function zero(Currency $currency): self
    {
        return new self(0, $currency);
    }

    public function add(self $other): self
    {
        if ($other->currency !== $this->currency) {
            throw new DomainException('Currency mismatch.');
        }

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function negate(): self
    {
        return new self(-$this->cents, $this->currency);
    }
}

final readonly class Account implements Hashable
{
    public function __construct(public string $code) {}

    public function identity(): string
    {
        return $this->code;
    }
}

/**
 * Positive amount: debit; negative: credit.
 */
final readonly class Posting
{
    public function __construct(public Account $account, public Money $amount) {}
}

/**
 * Double entry: the postings of one transaction sum to zero in every currency.
 *
 * @extends ImmutableList<Posting>
 */
final readonly class Transaction extends ImmutableList
{
    protected const TYPE = Posting::class;

    /**
     * @return ImmutableSet<Account>
     */
    public function accounts(): ImmutableSet
    {
        return $this->map(static fn(Posting $p): Account => $p->account)->toSet();
    }

    protected function assertInvariants(): void
    {
        if ($this->count() < 2) {
            throw new DomainException('A transaction needs at least two postings.');
        }

        $totals = $this->foldBy(
            static fn(Posting $p): Currency => $p->amount->currency,
            0,
            static fn(int $sum, Posting $p): int => $sum + $p->amount->cents,
        );

        if ($totals->any(static fn(int $total): bool => $total !== 0)) {
            throw new DomainException('Unbalanced transaction.');
        }
    }
}

/**
 * @extends ImmutableList<Transaction>
 */
final readonly class Journal extends ImmutableList
{
    protected const TYPE = Transaction::class;

    /**
     * @return ImmutableMap<Account, Money>
     */
    public function balances(Currency $currency): ImmutableMap
    {
        return $this
            ->flatMap(static fn(Transaction $t): Transaction => $t)
            ->filter(static fn(Posting $p): bool => $p->amount->currency === $currency)
            ->foldBy(
                static fn(Posting $p): Account => $p->account,
                Money::zero($currency),
                static fn(Money $balance, Posting $p): Money => $balance->add($p->amount),
            );
    }

    /**
     * @return ImmutableSet<Account>
     */
    public function accounts(): ImmutableSet
    {
        return $this->flatMap(static fn(Transaction $t): ImmutableSet => $t->accounts())->toSet();
    }
}
