<?php

namespace App\Services;

use App\Models\GiaDacBiet;
use App\Models\Phong;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

class PricingService
{
    /**
     * Tính giá từng đêm bằng DatePeriod từ ngày nhận đến trước ngày trả.
     * Ngày trả không tính đêm (khách cũ trả sáng 12:00, khách mới nhận chiều 14:00).
     */
    public function tinhGiaTungDem(Phong $phong, string $ngayNhan, string $ngayTra): array
    {
        $start = new DateTimeImmutable($ngayNhan);
        $end   = new DateTimeImmutable($ngayTra);
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);

        $specials = GiaDacBiet::query()
            ->whereBetween('ngay', [$ngayNhan, $end->modify('-1 day')->format('Y-m-d')])
            ->where(function ($q) use ($phong) {
                $q->where('phong_id', $phong->id)->orWhereNull('phong_id');
            })
            ->get()
            ->sortBy(fn (GiaDacBiet $gia) => $gia->phong_id !== null) // keyBy giữ giá riêng sau cùng
            ->keyBy('ngay');

        $chiTiet = [];
        $tamTinh = 0;

        foreach ($period as $date) {
            $dStr = $date->format('Y-m-d');
            $dow  = (int) $date->format('N'); // 5 = Thứ 6, 6 = Thứ 7

            if ($specials->has($dStr)) {
                $sp = $specials->get($dStr);
                $donGia = $sp->gia_co_dinh ?? (int) round($phong->gia_co_ban * (float) $sp->he_so);
                $loai = $sp->ten_dip;
            } elseif ($dow === 5 || $dow === 6) {
                $donGia = (int) round($phong->gia_co_ban * (float) $phong->he_so_cuoi_tuan);
                $loai = 'Cuối tuần T6–T7';
            } else {
                $donGia = (int) $phong->gia_co_ban;
                $loai = 'Ngày thường';
            }

            $tamTinh += $donGia;
            $chiTiet[] = ['ngay' => $dStr, 'loai' => $loai, 'don_gia' => $donGia];
        }

        return [
            'so_dem'       => count($chiTiet),
            'gia_tung_dem' => $chiTiet,
            'tam_tinh'     => $tamTinh,
        ];
    }
}
