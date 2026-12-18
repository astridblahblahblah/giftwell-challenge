<?php

namespace Giftwell\StripeFaker\Exception;

/**
 * The request had invalid parameters. Nothing was charged.
 */
class InvalidRequestException extends ApiErrorException
{
    public function __construct(
        string $message,
        private readonly ?string $param = null,
        ?string $stripeCode = 'parameter_invalid',
    ) {
        parent::__construct($message, 400, $stripeCode);
    }

    public function getParam(): ?string
    {
        return $this->param;
    }
}
