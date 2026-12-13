<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TienNghi extends Model
{
    protected $table = 'tien_nghi';
    protected $guarded = [];

    public function phongs()
    {
        return $this->belongsToMany(Phong::class, 'phong_tien_nghi');
    }
}
