<?php

namespace Giftwell\StripeFaker\Exception;

/**
 * An idempotency key was reused incorrectly.
 */
class IdempotencyException extends ApiErrorException
{
    public static function parametersMismatch(string $key): self
    {
        return new self(
            "Keys for idempotent requests can only be used with the same parameters they were first used with. Try using a key other than '{$key}' if you meant to execute a different request.",
            400,
            'idempotency_key_reused',
        );
    }

    public static function inProgress(string $key): self
    {
        return new self(
            "There is currently another in-progress request using this idempotent key ('{$key}'). Please try again later.",
            409,
            'idempotency_key_in_use',
        );
    }
}
