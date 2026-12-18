<?php

namespace Giftwell\StripeFaker\Exception;

/**
 * The connection to the API failed. The outcome of the request is unknown:
 * it may or may not have been processed.
 */
class ApiConnectionException extends ApiErrorException
{
    public function __construct(string $message)
    {
        parent::__construct($message, null);
    }
}
