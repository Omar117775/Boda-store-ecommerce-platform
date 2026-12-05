<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InventoryMovementType: string implements HasLabel
{
    case Restock = 'restock';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case Cancellation = 'cancellation';

    public function getLabel(): string
    {
        return __('admin.movement.'.$this->value);
    }
}
