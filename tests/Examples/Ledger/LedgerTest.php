<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Ledger;

use DomainException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Ledger.php';

#[CoversNothing]
final class LedgerTest extends TestCase
{
    public function testBalancedTransactions(): void
    {
        $cash = new Account('cash');
        $sales = new Account('sales');
        $bank = new Account('bank');

        $journal = Journal::of(
            Transaction::of(new Posting($cash, self::eur(100)), new Posting($sales, self::eur(-100))),
            Transaction::of(new Posting($bank, self::eur(70)), new Posting($cash, self::eur(-70))),
            Transaction::of(new Posting($cash, self::usd(5)), new Posting($sales, self::usd(-5))),
        );

        $balances = $journal->balances(Currency::Eur);

        self::assertSame(30, $balances->get(new Account('cash'))->cents);
        self::assertSame(-100, $balances->get($sales)->cents);
        self::assertSame(70, $balances->get($bank)->cents);
        self::assertSame(['cash', 'sales', 'bank'], $journal->accounts()->map(static fn(Account $a): string => $a->code)->toArray());
    }

    public function testUnbalancedTransactionIsRejected(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Unbalanced transaction.');

        Transaction::of(new Posting(new Account('cash'), self::eur(100)), new Posting(new Account('sales'), self::eur(-90)));
    }

    public function testMixedCurrenciesMustBalanceSeparately(): void
    {
        $this->expectException(DomainException::class);

        Transaction::of(new Posting(new Account('cash'), self::eur(100)), new Posting(new Account('sales'), self::usd(-100)));
    }

    public function testImportWithBuilder(): void
    {
        $builder = Journal::builder();

        for ($i = 1; $i <= 1000; ++$i) {
            $builder->add(Transaction::of(new Posting(new Account('cash'), self::eur($i)), new Posting(new Account('sales'), self::eur(-$i))));
        }

        $journal = $builder->build();

        self::assertCount(1000, $journal);
        self::assertSame(500500, $journal->balances(Currency::Eur)->get(new Account('cash'))->cents);
    }

    private static function eur(int $cents): Money
    {
        return new Money($cents, Currency::Eur);
    }

    private static function usd(int $cents): Money
    {
        return new Money($cents, Currency::Usd);
    }
}
