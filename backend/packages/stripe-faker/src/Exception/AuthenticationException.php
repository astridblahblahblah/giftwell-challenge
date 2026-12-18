<?php

namespace Giftwell\StripeFaker\Exception;

class AuthenticationException extends ApiErrorException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 401);
    }
}
