<?php

namespace Giftwell\StripeFaker;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Mirrors \Stripe\SearchResult.
 *
 * @implements IteratorAggregate<int, PaymentIntent>
 */
final readonly class SearchResult implements Countable, IteratorAggregate
{
    /**
     * @param  list<PaymentIntent>  $data
     */
    public function __construct(
        public array $data,
        public bool $has_more = false,
    ) {}

    public function first(): ?PaymentIntent
    {
        return $this->data[0] ?? null;
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }
}
