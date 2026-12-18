<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Exception\InvalidRequestException;

/**
 * A small subset of Stripe's search query language for payment intents.
 *
 * Supports exact-match clauses joined with AND, for example:
 *
 *     metadata['card_id']:'123' AND status:'succeeded'
 *
 * Fields: metadata['<key>'], status, currency, amount.
 *
 * @internal
 */
final readonly class SearchQuery
{
    private const CLAUSE_PATTERN = '/^(?:metadata\[(?<q>[\'"])(?<key>[^\'"]+)\k<q>\]|(?<field>status|currency|amount)):(?<vq>[\'"])(?<value>[^\'"]*)\k<vq>$/';

    /**
     * @param  list<array{field: string, key: string|null, value: string}>  $clauses
     */
    private function __construct(
        private array $clauses,
    ) {}

    public static function parse(string $query): self
    {
        $query = trim($query);

        if ($query === '') {
            throw new InvalidRequestException('Search query must not be empty.', 'query');
        }

        if (preg_match('/\sOR\s/', $query) === 1) {
            throw new InvalidRequestException('StripeFaker search does not support OR. Combine clauses with AND.', 'query');
        }

        $clauses = [];

        foreach (preg_split('/\s+AND\s+/', $query) ?: [] as $part) {
            if (preg_match(self::CLAUSE_PATTERN, trim($part), $matches) !== 1) {
                throw new InvalidRequestException("Unsupported search clause: {$part}", 'query');
            }

            $isMetadata = $matches['key'] !== '';

            $clauses[] = [
                'field' => $isMetadata ? 'metadata' : $matches['field'],
                'key' => $isMetadata ? $matches['key'] : null,
                'value' => $matches['value'],
            ];
        }

        return new self($clauses);
    }

    public function matches(PaymentIntent $intent): bool
    {
        foreach ($this->clauses as $clause) {
            $actual = match ($clause['field']) {
                'metadata' => $intent->metadata[(string) $clause['key']] ?? null,
                'status' => $intent->status,
                'currency' => $intent->currency,
                'amount' => (string) $intent->amount,
                default => null,
            };

            if ($actual !== $clause['value']) {
                return false;
            }
        }

        return true;
    }
}
