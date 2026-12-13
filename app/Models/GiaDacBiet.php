<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiaDacBiet extends Model
{
    protected $table = 'gia_dac_biet';
    protected $guarded = [];

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'phong_id');
    }
}
