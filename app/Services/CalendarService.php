<?php

namespace App\Services;

use App\Models\ChiTietDatPhong;
use App\Models\DatPhong;
use App\Models\DongPhong;
use App\Models\Phong;
use App\Support\DateRange;
use DateTimeImmutable;

/**
 * Lịch tháng của MỘT phòng cho chủ nhà: mỗi ô là một đêm (ngày D bị chiếm nếu ngay_nhan <= D < ngay_tra).
 */
class CalendarService
{
    public function __construct(private readonly PricingService $pricing) {}

    /**
     * @return array{thang: string, dau_thang: string, tuan: array<int, array<int, array<string,mixed>|null>>, thang_truoc: string, thang_sau: string}
     */
    public function thang(Phong $phong, string $thang): array
    {
        $dau = $thang . '-01';
        $cuoi = DateRange::firstOfNextMonth($dau);
        $homNay = now()->toDateString();

        // Đơn còn hiệu lực chạm tháng này
        $chiTiets = ChiTietDatPhong::query()
            ->with('datPhong:id,ma_don,ten_khach,trang_thai,so_khach')
            ->where('phong_id', $phong->id)
            ->where('ngay_nhan', '<', $cuoi)->where('ngay_tra', '>', $dau)
            ->whereHas('datPhong', fn($q) => $q->whereIn('trang_thai', array_merge(DatPhong::TRANG_THAI_HIEU_LUC, ['da_tra_phong'])))
            ->get();

        $dong = DongPhong::where('phong_id', $phong->id)->where('tu_ngay', '<', $cuoi)->where('den_ngay', '>', $dau)->get();

        $gia = collect($this->pricing->tinhGiaTungDem($phong, $dau, $cuoi)['gia_tung_dem'])->keyBy('ngay');

        $oNgay = [];
        foreach (DateRange::eachDate($dau, $cuoi) as $ngay) {
            $o = ['ngay' => $ngay, 'so' => (int) substr($ngay, 8, 2), 'trang_thai' => 'trong',
                  'gia' => $gia[$ngay]['don_gia'] ?? null, 'loai_gia' => $gia[$ngay]['loai'] ?? null,
                  'don' => null, 'dong' => null, 'tra_phong' => null, 'hom_nay' => $ngay === $homNay];

            foreach ($chiTiets as $ct) {
                if ($ngay >= $ct->ngay_nhan && $ngay < $ct->ngay_tra) {
                    $o['trang_thai'] = 'dat';
                    $o['don'] = $ct->datPhong;
                    $o['nhan_phong'] = $ngay === $ct->ngay_nhan;
                } elseif ($ngay === $ct->ngay_tra) {
                    $o['tra_phong'] = $ct->datPhong; // sáng ngày này khách cũ trả phòng
                }
            }
            foreach ($dong as $d) {
                if ($ngay >= $d->tu_ngay && $ngay < $d->den_ngay) {
                    $o['trang_thai'] = $o['trang_thai'] === 'dat' ? 'dat' : 'dong';
                    $o['dong'] = $d;
                }
            }
            $oNgay[$ngay] = $o;
        }

        // Xếp thành lưới tuần (Thứ 2 → Chủ nhật)
        $thuDauThang = (int) (new DateTimeImmutable($dau))->format('N'); // 1 = Thứ 2
        $cells = array_fill(0, $thuDauThang - 1, null);
        foreach ($oNgay as $o) {
            $cells[] = $o;
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return [
            'thang'       => $thang,
            'dau_thang'   => $dau,
            'tuan'        => array_chunk($cells, 7),
            'thang_truoc' => (new DateTimeImmutable($dau))->modify('-1 month')->format('Y-m'),
            'thang_sau'   => substr($cuoi, 0, 7),
            'dong'        => $dong,
        ];
    }
}
