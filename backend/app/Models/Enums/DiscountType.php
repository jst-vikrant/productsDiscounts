<?php

namespace App\Models\Enums;

enum DiscountType: string
{
    case Percentage = 'percentage';
    case Fixed      = 'fixed';
}