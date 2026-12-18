<?php

use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\InvalidRequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

it('retrieves a payment intent by id', function () {
    $created = stripeFaker()->paymentIntents->create(intentParams());

    expect(stripeFaker()->paymentIntents->retrieve($created->id))->toEqual($created);
});

it('reports a missing payment intent', function () {
    try {
        stripeFaker()->paymentIntents->retrieve('pi_missing');
        $this->fail('Expected an InvalidRequestException.');
    } catch (InvalidRequestException $e) {
        expect($e->getHttpStatus())->toBe(404)
            ->and($e->getStripeCode())->toBe('resource_missing');
    }
});

it('finds payment intents by metadata', function () {
    stripeFaker()->paymentIntents->create(intentParams(['metadata' => ['card_id' => 1]]));
    $match = stripeFaker()->paymentIntents->create(intentParams(['metadata' => ['card_id' => 2]]));

    $result = stripeFaker()->paymentIntents->search(['query' => "metadata['card_id']:'2'"]);

    expect($result->data)->toHaveCount(1)
        ->and($result->first()?->id)->toBe($match->id)
        ->and($result->has_more)->toBeFalse();
});

it('combines clauses with AND', function () {
    stripeFaker()->paymentIntents->create(intentParams(['metadata' => ['card_id' => 5]]));

    try {
        stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_chargeDeclined', 'metadata' => ['card_id' => 5]]));
    } catch (CardException) {
        // Expected: the declined intent is still recorded.
    }

    $all = stripeFaker()->paymentIntents->search(['query' => 'metadata["card_id"]:"5"']);
    $succeeded = stripeFaker()->paymentIntents->search(['query' => "metadata['card_id']:'5' AND status:'succeeded'"]);
    $byAmount = stripeFaker()->paymentIntents->search(['query' => "amount:'5500' AND currency:'aud'"]);

    expect($all)->toHaveCount(2)
        ->and($succeeded)->toHaveCount(1)
        ->and($byAmount)->toHaveCount(2);
});

it('returns newest first and paginates with has_more', function () {
    Carbon::setTestNow('2026-10-01 10:00:00');
    $older = stripeFaker()->paymentIntents->create(intentParams());
    Carbon::setTestNow('2026-10-01 10:00:05');
    $newer = stripeFaker()->paymentIntents->create(intentParams());

    $result = stripeFaker()->paymentIntents->search(['query' => "status:'succeeded'", 'limit' => 1]);

    expect($result->first()?->id)->toBe($newer->id)
        ->and($result->first()?->id)->not->toBe($older->id)
        ->and($result->has_more)->toBeTrue();
});

it('rejects unsupported queries', function (mixed $params) {
    stripeFaker()->paymentIntents->search($params);
})->with([
    'missing query' => [[]],
    'empty query' => [['query' => ' ']],
    'OR' => [['query' => "status:'succeeded' OR status:'canceled'"]],
    'unknown field' => [['query' => "customer:'cus_1'"]],
    'unquoted value' => [['query' => 'status:succeeded']],
    'bad limit' => [['query' => "status:'succeeded'", 'limit' => 0]],
])->throws(InvalidRequestException::class);
