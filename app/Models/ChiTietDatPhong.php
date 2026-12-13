<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietDatPhong extends Model
{
    protected $table = 'chi_tiet_dat_phong';
    protected $guarded = [];
    protected $casts = ['gia_tung_dem' => 'array'];

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'phong_id');
    }

    public function datPhong()
    {
        return $this->belongsTo(DatPhong::class, 'dat_phong_id');
    }
}
