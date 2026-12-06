<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Enums;

enum MovementReason: string
{
    case Restock = 'restock';
    case Sale = 'sale';
    case Return = 'return';
    case Delivery = 'delivery';
    case DeliveryUndo = 'delivery_undo';
    case Adjustment = 'adjustment';
}
