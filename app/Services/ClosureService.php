<?php

namespace App\Services;

use App\Models\DongPhong;
use App\Models\Phong;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Đóng phòng để sửa chữa. Dùng CÙNG cơ chế khóa với đặt phòng:
 * khóa dòng phòng (FOR UPDATE) rồi kiểm tra đơn còn hiệu lực + lịch đóng đã có, nên không thể
 * vừa có khách đặt vừa có chủ nhà đóng phòng cùng lúc cho cùng khoảng ngày.
 */
class ClosureService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function dongPhong(int $phongId, string $tu, string $den, string $lyDo, int $nguoiTaoId): DongPhong
    {
        return DB::transaction(function () use ($phongId, $tu, $den, $lyDo, $nguoiTaoId) {
            $phong = Phong::whereKey($phongId)->lockForUpdate()->firstOrFail();

            $donTrung = $this->availability->donTrung($phong->id, $tu, $den);
            if ($donTrung->isNotEmpty()) {
                $ds = $donTrung->map(fn($ct) => "{$ct->datPhong->ma_don} ({$ct->ngay_nhan} → {$ct->ngay_tra})")->implode('; ');
                throw new RuntimeException("Không thể đóng phòng: đã có đơn đặt trong khoảng này – {$ds}. Hãy hủy/chuyển các đơn đó trước.");
            }

            if ($this->availability->dongPhongTrung($phong->id, $tu, $den)->isNotEmpty()) {
                throw new RuntimeException('Khoảng ngày này đã nằm (một phần) trong một lịch đóng phòng khác. Hãy xóa lịch cũ rồi tạo lại.');
            }

            return DongPhong::create([
                'phong_id'     => $phong->id,
                'tu_ngay'      => $tu,
                'den_ngay'     => $den,
                'ly_do'        => $lyDo,
                'nguoi_tao_id' => $nguoiTaoId,
            ]);
        });
    }
}
