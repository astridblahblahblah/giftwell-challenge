<?php

namespace Giftwell\StripeFaker;

/**
 * Test payment method tokens and how the simulator responds to each.
 */
enum TestPaymentMethod: string
{
    /** Succeeds immediately. */
    case Visa = 'tok_visa';

    /** Succeeds after a 2.5 second delay. */
    case Slow = 'tok_slow';

    /** Declined. Nothing is charged. */
    case ChargeDeclined = 'tok_chargeDeclined';

    /** The charge succeeds, then the connection drops before the response arrives. */
    case TimeoutAfterCharge = 'tok_timeout_after_charge';

    /** The API fails before anything is charged. */
    case ServerError = 'tok_server_error';
}
