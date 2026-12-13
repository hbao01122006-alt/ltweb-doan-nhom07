<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DongPhong extends Model
{
    protected $table = 'dong_phong';
    protected $guarded = [];

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'phong_id');
    }
}
