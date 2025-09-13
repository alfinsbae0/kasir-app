<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_cash_enabled',
        'is_bank_transfer_enabled',
        'bank_accounts',
        'is_ewallet_enabled',
        'ewallets',
    ];

    protected $casts = [
        'bank_accounts' => 'array',
        'ewallets' => 'array',
    ];
}
