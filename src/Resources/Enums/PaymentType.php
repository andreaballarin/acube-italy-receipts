<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Payment type for a receipt payment detail.
 * - `cash`: cash payment (cash, check)
 * - `electronic`: electronic payment (bancomat, credit card)
 * - `ticket`: ticket restaurant and celiac voucher
 * - `discount`: discount applied at payment time and multi-use voucher
 * - `credit`: goods delivered but not fully paid
 * - `uncollected_services`: services delivered but not fully paid
 * - `rounding_up`: mandatory rounding up (DL 50/2017)
 * - `rounding_down`: mandatory rounding down (DL 50/2017)
 */
enum PaymentType: string
{
    case Cash = 'cash';
    case Electronic = 'electronic';
    case Ticket = 'ticket';
    case Discount = 'discount';
    case Credit = 'credit';
    case UncollectedServices = 'uncollected_services';
    case RoundingUp = 'rounding_up';
    case RoundingDown = 'rounding_down';
}
