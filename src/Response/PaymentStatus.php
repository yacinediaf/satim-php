<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

/**
 * The resolved state of an order.
 */
enum PaymentStatus: string
{
    case Successful = 'successful';
    case Pending = 'pending';
    case Refunded = 'refunded';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Failed = 'failed';
}
