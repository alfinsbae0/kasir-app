<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = ['transaction_code', 'items', 'total_price', 'payment'];


    public static function generateTransactionCode(): string
    {
        do {
            $randomNumber = str_pad(random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            $transactionCode = '#' . $randomNumber;
        } while (self::where('transaction_code', $transactionCode)->exists());

        return $transactionCode;
    }
}
