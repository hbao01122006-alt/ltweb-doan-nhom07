<?php

namespace App\Services;

use App\Models\ChiTietDatPhong;
use App\Models\DatPhong;
use App\Models\DongPhong;
use App\Models\Phong;
use App\Support\DateRange;
use App\Support\OccupancyMath;

/**
 * Thống kê theo THÁNG Ở (không phải tháng đặt):
 *  - đêm bán  : mỗi đêm trong gia_tung_dem của đơn hiệu lực được tính vào tháng của đêm đó;
 *  - doanh thu: giá từng đêm, nhân tỷ lệ tong_tien/tam_tinh để phản ánh mã giảm giá;
 *  - công suất = đêm bán / (số phòng đang mở bán × số ngày của tháng − hợp các đêm đóng phòng đang mở bán) × 100.
 * Doanh thu và tổng đêm bán vẫn gồm lịch sử phòng ngừng bán; công suất chỉ tính
 * đêm bán của nhóm phòng đang mở bán ở thời điểm lập báo cáo.
 * Đơn "chờ cọc", "đã hủy" không tính.
 */
class StatisticsService
{
    /**
     * @return array{thang: array<int, array<string, mixed>>, tong: array<string, mixed>}
     */
    public function theoNam(int $nam): array
    {
        return $this->theoKhoangNgay(sprintf('%04d-01-01', $nam), sprintf('%04d-01-01', $nam + 1));
    }

    /** Thống kê đêm lưu trú trong khoảng nửa mở [$tuNgay, $denNgay). */
    public function theoKhoangNgay(string $tuNgay, string $denNgay): array
    {
        $thang = [];
        for ($dauKy = $tuNgay; $dauKy < $denNgay; $dauKy = $cuoiKy) {
            $cuoiKy = min(DateRange::firstOfNextMonth($dauKy), $denNgay);
            $nhan = substr($dauKy, 0, 7);
            $thang[$nhan] = [
                'thang' => $nhan, 'tu' => $dauKy, 'den' => $cuoiKy,
                'dem_ban' => 0, 'dem_ban_cong_suat' => 0, 'dem_kha_dung' => 0, 'cong_suat' => 0.0,
                'doanh_thu' => 0.0, 'don' => [],
            ];
        }

        // Danh sách phòng đang mở bán tại thời điểm báo cáo.
        $activeIds = Phong::where('dang_mo_ban', true)->pluck('id')->all();
        $activeSet = array_fill_keys($activeIds, true);
        $soPhong = count($activeIds);

        // --- Đêm bán + doanh thu ---
        $chiTiets = ChiTietDatPhong::query()
            ->with('datPhong:id,tam_tinh,tong_tien,trang_thai')
            ->where('ngay_nhan', '<', $denNgay)
            ->where('ngay_tra', '>', $tuNgay)
            ->whereHas('datPhong', fn($q) => $q->whereIn('trang_thai', DatPhong::TRANG_THAI_TINH_DOANH_THU))
            ->get();

        foreach ($chiTiets as $ct) {
            $tyLe = $ct->datPhong->tam_tinh > 0 ? $ct->datPhong->tong_tien / $ct->datPhong->tam_tinh : 1.0;
            foreach ((array) $ct->gia_tung_dem as $dem) {
                $ngay = $dem['ngay'];
                if ($ngay < $tuNgay || $ngay >= $denNgay) {
                    continue;
                }
                $m = substr($ngay, 0, 7);
                $thang[$m]['dem_ban']++;
                if (isset($activeSet[$ct->phong_id])) $thang[$m]['dem_ban_cong_suat']++;
                $thang[$m]['doanh_thu'] += $dem['don_gia'] * $tyLe;
                $thang[$m]['don'][$ct->dat_phong_id] = true;
            }
        }

        // Chỉ trừ các đêm đóng thuộc phòng mở bán; gộp lịch chồng nhau của từng phòng.
        $closuresByRoom = [];
        foreach (DongPhong::whereIn('phong_id', $activeIds)
            ->where('tu_ngay', '<', $denNgay)->where('den_ngay', '>', $tuNgay)->get() as $d) {
            $closuresByRoom[$d->phong_id][] = [$d->tu_ngay, $d->den_ngay];
        }
        foreach ($thang as $m => $ky) {
            $khaDung = OccupancyMath::availableNights($activeIds, $closuresByRoom, $ky['tu'], $ky['den']);
            $thang[$m]['dem_kha_dung'] = $khaDung;
            $thang[$m]['cong_suat'] = OccupancyMath::percent($thang[$m]['dem_ban_cong_suat'], $khaDung);
            $thang[$m]['doanh_thu'] = (int) round($thang[$m]['doanh_thu']);
            $thang[$m]['so_don'] = count($thang[$m]['don']);
            unset($thang[$m]['don'], $thang[$m]['tu'], $thang[$m]['den']);
        }

        $tongBan = array_sum(array_column($thang, 'dem_ban'));
        $tongKhaDung = array_sum(array_column($thang, 'dem_kha_dung'));
        $tongBanCongSuat = array_sum(array_column($thang, 'dem_ban_cong_suat'));

        return [
            'thang' => array_values($thang),
            'tong'  => [
                'doanh_thu' => (int) array_sum(array_column($thang, 'doanh_thu')),
                'dem_ban'   => $tongBan,
                'dem_ban_cong_suat' => $tongBanCongSuat,
                'dem_kha_dung' => $tongKhaDung,
                'cong_suat' => OccupancyMath::percent($tongBanCongSuat, $tongKhaDung),
                'so_phong'  => $soPhong,
            ],
        ];
    }
}
