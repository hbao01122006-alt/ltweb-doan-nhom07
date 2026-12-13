<?php

namespace Tests\Feature;

use App\Models\DatPhong;
use App\Models\GiaDacBiet;
use App\Services\BookingService;
use RuntimeException;

class BookingTest extends HomestayTestCase
{
    public function test_dat_trung_khoang_ngay_bi_tu_choi(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong();
        $a = $this->taoUser();
        $b = $this->taoUser();

        $svc->taoDonDatPhong($a->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(13)));

        $this->expectException(RuntimeException::class);
        $svc->taoDonDatPhong($b->id, $this->duLieuDat($phong, $this->ngay(12), $this->ngay(14)));
    }

    public function test_khach_moi_nhan_dung_ngay_khach_cu_tra_la_hop_le(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong();
        $u = $this->taoUser();

        $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(12)));
        $don = $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(12), $this->ngay(14)));

        $this->assertSame('cho_coc', $don->trang_thai);
    }

    public function test_coc_30_phan_tram_va_gia_tung_dem(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong(['gia_co_ban' => 1000000, 'he_so_cuoi_tuan' => 1.5]);
        $u = $this->taoUser();

        // Chọn 7 đêm liên tiếp: luôn chứa đúng 2 đêm T6, T7
        $nhan = now()->addDays(10)->toDateString();
        $tra = now()->addDays(17)->toDateString();
        $don = $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $nhan, $tra));

        $this->assertSame(5 * 1000000 + 2 * 1500000, $don->tong_tien);
        $this->assertSame((int) round($don->tong_tien * 0.3), $don->tien_coc);
        $this->assertCount(7, $don->chiTiet->first()->gia_tung_dem);
    }

    public function test_gia_ngay_le_ap_dung_dung_dem(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong(['gia_co_ban' => 1000000]);
        $u = $this->taoUser();
        $le = $this->ngay(20);
        GiaDacBiet::create(['phong_id' => null, 'ngay' => $le, 'ten_dip' => 'Lễ test', 'he_so' => 2.0]);

        $don = $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(19), $this->ngay(21)));
        $gia = collect($don->chiTiet->first()->gia_tung_dem)->keyBy('ngay');

        $this->assertSame(2000000, $gia[$le]['don_gia']);
        $this->assertSame('Lễ test', $gia[$le]['loai']);
    }

    public function test_huy_don_tra_lai_luot_ma_giam_gia_va_hoan_coc_theo_chinh_sach(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong();
        $u = $this->taoUser();
        \App\Models\MaGiamGia::create(['ma' => 'TEST10', 'mo_ta' => 't', 'phan_tram_giam' => 10, 'so_dem_toi_thieu' => 2,
            'bat_dau' => $this->ngay(-1), 'ket_thuc' => $this->ngay(100), 'so_luot_toi_da' => 5, 'da_dung' => 0]);

        $don = $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(12), ['ma_giam_gia' => 'TEST10']));
        $this->assertSame(1, \App\Models\MaGiamGia::where('ma', 'TEST10')->value('da_dung'));

        $don->update(['trang_thai' => 'da_xac_nhan']);
        $don = $svc->huyDon($don);

        $this->assertSame('da_huy', $don->trang_thai);
        $this->assertSame($don->tien_coc, $don->tien_hoan_coc); // hủy trước ≥ 7 ngày: hoàn 100 %
        $this->assertSame(0, \App\Models\MaGiamGia::where('ma', 'TEST10')->value('da_dung'));
    }

    public function test_chinh_sach_hoan_coc(): void
    {
        $svc = app(BookingService::class);
        $this->assertSame(100, $svc->phanTramHoanCoc(10));
        $this->assertSame(100, $svc->phanTramHoanCoc(7));
        $this->assertSame(50, $svc->phanTramHoanCoc(6));
        $this->assertSame(50, $svc->phanTramHoanCoc(3));
        $this->assertSame(0, $svc->phanTramHoanCoc(2));
        $this->assertSame(0, $svc->phanTramHoanCoc(-1));
    }

    public function test_don_cho_coc_qua_han_bi_tu_huy(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong();
        $u = $this->taoUser();
        $don = $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(12)));
        DatPhong::whereKey($don->id)->update(['created_at' => now()->subMinutes(45)]);

        $this->assertSame(1, $svc->huyDonQuaHanCoc());
        $this->assertSame('da_huy', $don->fresh()->trang_thai);
        // Phòng được trả về kho: đặt lại đúng khoảng ngày đó được
        $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(12)));
        $this->addToAssertionCount(1);
    }

    public function test_khong_dat_qua_30_dem_hoac_ngay_qua_khu(): void
    {
        $svc = app(BookingService::class);
        $phong = $this->taoPhong();
        $u = $this->taoUser();

        $this->expectException(RuntimeException::class);
        $svc->taoDonDatPhong($u->id, $this->duLieuDat($phong, $this->ngay(5), $this->ngay(36)));
    }
}
