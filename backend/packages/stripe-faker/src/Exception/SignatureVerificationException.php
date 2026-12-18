<?php

namespace Giftwell\StripeFaker\Exception;

use UnexpectedValueException;

class SignatureVerificationException extends UnexpectedValueException
{
    public function __construct(
        string $message,
        private readonly ?string $sigHeader = null,
    ) {
        parent::__construct($message);
    }

    public function getSigHeader(): ?string
    {
        return $this->sigHeader;
    }
}
