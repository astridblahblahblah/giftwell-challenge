<?php

namespace Giftwell\StripeFaker\Exception;

use RuntimeException;
use Throwable;

/**
 * Base class for errors returned by the (simulated) API, mirroring
 * \Stripe\Exception\ApiErrorException.
 */
class ApiErrorException extends RuntimeException
{
    public function __construct(
        string $message,
        protected ?int $httpStatus = 500,
        protected ?string $stripeCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getHttpStatus(): ?int
    {
        return $this->httpStatus;
    }

    public function getStripeCode(): ?string
    {
        return $this->stripeCode;
    }
}
