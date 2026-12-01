<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PintuKandangLog extends Model
{
    protected $fillable = [
        'status_pintu',
        'pintu_sudut',
        'jarak_sensor',
        'kondisi_hewan',
        'pemicu'
    ];
}
