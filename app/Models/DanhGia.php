<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhGia extends Model
{
    protected $table = 'danh_gia';
    protected $guarded = [];

    protected $casts = ['dang_hien_thi' => 'boolean', 'kiem_duyet_luc' => 'datetime'];

    public function scopeCongKhai($query) { return $query->where('dang_hien_thi', true); }
    public function kiemDuyetVien() { return $this->belongsTo(User::class, 'kiem_duyet_boi'); }

    public const NHAN_SAO = [1 => 'Rất tệ', 2 => 'Không hài lòng', 3 => 'Bình thường', 4 => 'Tốt', 5 => 'Rất tuyệt'];

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'phong_id');
    }

    public function getNhanSaoAttribute(): string
    {
        return self::NHAN_SAO[(int) $this->so_sao] ?? '';
    }

    public function nguoiDung()
    {
        return $this->belongsTo(User::class, 'nguoi_dung_id');
    }
}
