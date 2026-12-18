<?php

namespace Giftwell\StripeFaker;

use PHPUnit\Framework\Assert;

/**
 * Test helpers for asserting against "Stripe's side" of a payment.
 */
final class StripeFaker
{
    /**
     * Successful charges, oldest first.
     *
     * @return list<PaymentIntent>
     */
    public static function charges(): array
    {
        return app(Ledger::class)->charges();
    }

    public static function assertChargedTimes(int $expected, string $message = ''): void
    {
        $actual = count(self::charges());

        Assert::assertSame(
            $expected,
            $actual,
            $message !== '' ? $message : "Expected {$expected} successful charge(s), but StripeFaker processed {$actual}.",
        );
    }
}
