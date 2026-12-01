<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Tipologia di pagamento per la ripartizione di un reso (ReturnPaymentType della spec).
 * - `cash`: rimborsato in contanti
 * - `electronic`: rimborsato con pagamento elettronico
 * - `vouchers`: rimborsato in buoni (richiede voucher_count)
 * - `discount`: quota di sconto a pagare non rimborsata al cliente
 * - `uncollected_goods`: quota non riscossa su beni
 * - `uncollected_services`: quota non riscossa su servizi
 */
enum ReturnPaymentType: string
{
    case Cash = 'cash';
    case Electronic = 'electronic';
    case Vouchers = 'vouchers';
    case Discount = 'discount';
    case UncollectedGoods = 'uncollected_goods';
    case UncollectedServices = 'uncollected_services';
}
