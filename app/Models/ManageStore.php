<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManageStore extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_name',
        'store_logo',
        'store_description',
        'store_address',
        'store_owner',
    ];
}
