<?php

namespace App\Services;

use App\Models\ChiTietDatPhong;
use App\Models\DatPhong;
use App\Models\DongPhong;
use Illuminate\Support\Collection;

/**
 * Kiểm tra phòng có bị chiếm trong khoảng [nhan, tra) hay không.
 * Dùng chung cho đặt phòng (BookingService) và đóng phòng (chủ nhà) – cả hai đều gọi
 * SAU KHI đã khóa dòng phòng bằng SELECT ... FOR UPDATE, nên kết quả không bị "đọc lệch" bởi giao dịch khác.
 */
class AvailabilityService
{
    public function conTrong(int $phongId, string $nhan, string $tra): bool
    {
        return $this->donTrung($phongId, $nhan, $tra)->isEmpty()
            && $this->dongPhongTrung($phongId, $nhan, $tra)->isEmpty();
    }

    /** @return Collection<int, ChiTietDatPhong> các chi tiết đơn còn hiệu lực chồng lấn với khoảng ngày. */
    public function donTrung(int $phongId, string $nhan, string $tra, ?int $boQuaDonId = null): Collection
    {
        return ChiTietDatPhong::query()
            ->with('datPhong:id,ma_don,ten_khach,trang_thai')
            ->where('phong_id', $phongId)
            ->where('ngay_nhan', '<', $tra)
            ->where('ngay_tra', '>', $nhan)
            ->whereHas('datPhong', function ($q) use ($boQuaDonId) {
                $q->whereIn('trang_thai', DatPhong::TRANG_THAI_HIEU_LUC);
                if ($boQuaDonId) {
                    $q->where('id', '!=', $boQuaDonId);
                }
            })
            ->get();
    }

    /** @return Collection<int, DongPhong> các lịch đóng phòng chồng lấn với khoảng ngày. */
    public function dongPhongTrung(int $phongId, string $tu, string $den): Collection
    {
        return DongPhong::query()
            ->where('phong_id', $phongId)
            ->where('tu_ngay', '<', $den)
            ->where('den_ngay', '>', $tu)
            ->get();
    }
}
