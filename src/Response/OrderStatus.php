<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

/**
 * The OrderStatus codes returned by the gateway that this package maps to a PaymentStatus.
 *
 * Codes the package does not map (1 and 3) have no case, so tryFrom() returns null for them.
 */
enum OrderStatus: string
{
    /** Order registered, but not paid. */
    case Registered = '0';

    /** Amount was deposited successfully. */
    case Deposited = '2';

    /** Transaction has been refunded. */
    case Refunded = '4';

    /** Authorization is declined. */
    case Declined = '6';

    /** Decline status returned when none of the other statuses is suitable. */
    case DeclinedFallback = '-1';
}
