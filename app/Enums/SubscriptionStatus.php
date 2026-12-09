<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Active = 'active';
    case Expired = 'expired';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
