<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Phong extends Model
{
    protected $table = 'phong';
    protected $guarded = [];

    protected $casts = ['dang_mo_ban' => 'boolean'];

    public function gallery() { return $this->hasMany(AnhPhong::class, 'phong_id'); }
    public function loaiPhong() { return $this->belongsTo(LoaiPhong::class, 'loai_phong_id'); }
    public function tienNghis() { return $this->belongsToMany(TienNghi::class, 'phong_tien_nghi'); }
    public function danhGias() { return $this->hasMany(DanhGia::class, 'phong_id'); }
    public function danhGiasCongKhai() { return $this->danhGias()->congKhai(); }
    public function chiTietDatPhongs() { return $this->hasMany(ChiTietDatPhong::class, 'phong_id'); }

    /** URL ảnh đại diện (đĩa public), null nếu phòng chưa có ảnh. */
    public function getAnhUrlAttribute(): ?string
    {
        return $this->anh_dai_dien ? Storage::disk('public')->url($this->anh_dai_dien) : null;
    }

    /** AI concept panorama for the sample catalog. An owner-uploaded image always takes priority. */
    public function getPanoramaAiAttribute(): ?string
    {
        if (!preg_match('/^HS(0[1-9]|[12][0-9]|3[0-2])$/D', $this->ma_phong, $matches) || $this->anh_dai_dien) {
            return null;
        }
        $type=config('room_panoramas.'.($this->loaiPhong?->ten ?? ''));
        if(!is_string($type))return null;
        // Alternate by four-room seed blocks, not by parity (room types repeat every four codes).
        $variant=intdiv((int)$matches[1]-1,4)%2===0?'a':'b';
        return $type.'-'.$variant;
    }

    /** Legacy demo attribute kept for compatibility; no low-poly panorama is shown by default. */
    public function getTourMinhHoaAttribute(): array
    {
        return [];
    }

    /** Hình thiết kế AI cho phòng mẫu; không dùng cho phòng tạo mới ngoài danh mục. */
    public function getAnhMinhHoaUrlAttribute(): ?string
    {
        $photo = config('room_photos.' . $this->ma_phong);
        return is_string($photo) ? asset('assets/stay/rooms/' . $photo) : null;
    }
}
