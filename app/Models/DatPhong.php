<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatPhong extends Model
{
    protected $table = 'dat_phong';
    protected $guarded = [];

    /** Trạng thái đơn còn giữ phòng (chặn các đơn khác trùng ngày). */
    public const TRANG_THAI_HIEU_LUC = ['cho_coc', 'da_xac_nhan', 'da_nhan_phong'];

    /** Trạng thái đơn tính vào doanh thu / công suất. */
    public const TRANG_THAI_TINH_DOANH_THU = ['da_xac_nhan', 'da_nhan_phong', 'da_tra_phong'];

    public const NHAN_TRANG_THAI = [
        'cho_coc'       => 'Chờ cọc',
        'da_xac_nhan'   => 'Đã xác nhận',
        'da_nhan_phong' => 'Đã nhận phòng',
        'da_tra_phong'  => 'Đã trả phòng',
        'da_huy'        => 'Đã hủy',
    ];

    public const MAU_TRANG_THAI = [
        'cho_coc'       => 'warning',
        'da_xac_nhan'   => 'primary',
        'da_nhan_phong' => 'info',
        'da_tra_phong'  => 'success',
        'da_huy'        => 'secondary',
    ];

    public function getNhanTrangThaiAttribute(): string
    {
        return self::NHAN_TRANG_THAI[$this->trang_thai] ?? $this->trang_thai;
    }

    public function getMauTrangThaiAttribute(): string
    {
        return self::MAU_TRANG_THAI[$this->trang_thai] ?? 'secondary';
    }

    public function chiTiet()
    {
        return $this->hasMany(ChiTietDatPhong::class, 'dat_phong_id');
    }

    public function nguoiHuy() { return $this->belongsTo(User::class, 'nguoi_huy_id'); }

    public function nguoiDung()
    {
        return $this->belongsTo(User::class, 'nguoi_dung_id');
    }

    public function getNhanPhuongThucCocAttribute(): string
    {
        return ['tai_quay' => app()->environment('production') ? 'Tiền mặt tại quầy' : 'Tại quầy / VietQR', 'momo_qr' => 'MoMo QR (đối soát thủ công)', 'vnpay_qr' => 'VNPay Sandbox'][$this->phuong_thuc_coc] ?? $this->phuong_thuc_coc;
    }

    public function tienConLai(): int
    {
        return max(0, (int) $this->tong_tien - (int) $this->tien_coc);
    }

    public function thanhToanConLai()
    {
        return $this->hasOne(GiaoDichThanhToan::class, 'dat_phong_id')
            ->whereIn('cong_thanh_toan', ['vietqr_con_lai', 'tien_mat_con_lai', 'momo_con_lai'])
            ->where('trang_thai', 'thanh_cong');
    }

    public function giaoDichs()
    {
        return $this->hasMany(GiaoDichThanhToan::class, 'dat_phong_id');
    }
}
