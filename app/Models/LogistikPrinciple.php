<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogistikPrinciple extends Model
{
    protected $table = 'logistik_principle';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal_kirim' => 'date',
        'biaya_sewa'    => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}