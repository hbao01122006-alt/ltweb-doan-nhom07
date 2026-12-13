<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiaoDichThanhToan extends Model
{
    protected $table = 'giao_dich_thanh_toan';
    protected $guarded = [];
    protected $casts = [
        'du_lieu_ipn'      => 'array',
        'can_hoan_tien'    => 'boolean',
        'thanh_toan_luc'   => 'datetime',
        'da_hoan_tien_luc' => 'datetime',
    ];

    public function datPhong(): BelongsTo
    {
        return $this->belongsTo(DatPhong::class, 'dat_phong_id');
    }
}
