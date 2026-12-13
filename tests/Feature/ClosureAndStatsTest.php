<?php

namespace Tests\Feature;

use App\Services\BookingService;
use App\Services\ClosureService;
use App\Services\StatisticsService;
use RuntimeException;

class ClosureAndStatsTest extends HomestayTestCase
{
    public function test_khong_dong_phong_de_len_don_dang_hieu_luc(): void
    {
        $phong = $this->taoPhong();
        $khach = $this->taoUser();
        $chu = $this->taoUser('quan_tri');
        app(BookingService::class)->taoDonDatPhong($khach->id, $this->duLieuDat($phong, $this->ngay(10), $this->ngay(13)));

        $this->expectException(RuntimeException::class);
        app(ClosureService::class)->dongPhong($phong->id, $this->ngay(12), $this->ngay(15), 'Sơn lại', $chu->id);
    }

    public function test_dong_phong_roi_khong_dat_duoc(): void
    {
        $phong = $this->taoPhong();
        $khach = $this->taoUser();
        $chu = $this->taoUser('quan_tri');
        app(ClosureService::class)->dongPhong($phong->id, $this->ngay(10), $this->ngay(15), 'Sửa mái', $chu->id);

        $this->expectException(RuntimeException::class);
        app(BookingService::class)->taoDonDatPhong($khach->id, $this->duLieuDat($phong, $this->ngay(14), $this->ngay(16)));
    }

    public function test_thong_ke_tinh_theo_thang_o_va_cong_suat(): void
    {
        $this->taoPhong();
        $phong2 = $this->taoPhong();
        $khach = $this->taoUser();

        $nhan = now()->addDays(10)->toDateString();
        $tra = now()->addDays(13)->toDateString(); // 3 đêm
        $don = app(BookingService::class)->taoDonDatPhong($khach->id, $this->duLieuDat($phong2, $nhan, $tra));
        $don->update(['trang_thai' => 'da_xac_nhan']);

        $nam = (int) now()->addDays(10)->format('Y');
        $kq = app(StatisticsService::class)->theoNam($nam);

        $this->assertSame(3, $kq['tong']['dem_ban']);
        $this->assertSame($don->tong_tien, $kq['tong']['doanh_thu']);
        $this->assertSame(2, $kq['tong']['so_phong']);
        $this->assertGreaterThan(0, $kq['tong']['cong_suat']);
    }

    public function test_thong_ke_khoang_ngay_cat_o_cuoi_thang(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-07-20 10:00:00'));
        $phong = $this->taoPhong();
        $phongDong = $this->taoPhong();
        $khach = $this->taoUser();
        $chu = $this->taoUser('quan_tri');
        $don = app(BookingService::class)->taoDonDatPhong(
            $khach->id,
            $this->duLieuDat($phong, '2026-07-30', '2026-08-03')
        );
        $don->update(['trang_thai' => 'da_xac_nhan']);
        app(ClosureService::class)->dongPhong($phongDong->id, '2026-08-01', '2026-08-03', 'Sửa mái', $chu->id);

        $this->actingAs($chu)->get(route('admin.dashboard', [
            'tu_ngay' => '2026-07-31',
            'den_ngay' => '2026-08-01',
        ]))->assertOk()->assertViewHas('thang', function (array $rows) {
            return array_column($rows, 'thang') === ['2026-07', '2026-08']
                && array_column($rows, 'dem_ban') === [1, 1]
                && array_column($rows, 'dem_kha_dung') === [2, 1]
                && array_column($rows, 'doanh_thu') === [1250000, 1250000];
        });
    }
    public function test_cong_suat_loai_phong_ngung_ban_nhung_giu_doanh_thu_lich_su(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 10:00:00'));
        $active = $this->taoPhong();
        $inactive = $this->taoPhong();
        $guest = $this->taoUser();
        $admin = $this->taoUser('quan_tri');
        $svc = app(BookingService::class);
        $a = $svc->taoDonDatPhong($guest->id, $this->duLieuDat($active, '2026-12-02', '2026-12-04'));
        $b = $svc->taoDonDatPhong($guest->id, $this->duLieuDat($inactive, '2026-12-04', '2026-12-06'));
        $a->update(['trang_thai' => 'da_xac_nhan']);
        $b->update(['trang_thai' => 'da_xac_nhan']);
        app(ClosureService::class)->dongPhong($active->id, '2026-12-07', '2026-12-09', 'Bao tri', $admin->id);
        app(ClosureService::class)->dongPhong($inactive->id, '2026-12-07', '2026-12-10', 'Bao tri', $admin->id);
        $inactive->update(['dang_mo_ban' => false]);
        $stats = app(StatisticsService::class)->theoKhoangNgay('2026-12-01', '2026-12-11');
        $this->assertSame(1, $stats['tong']['so_phong']);
        $this->assertSame(4, $stats['tong']['dem_ban']);
        $this->assertSame(2, $stats['tong']['dem_ban_cong_suat']);
        $this->assertSame(8, $stats['tong']['dem_kha_dung']);
        $this->assertSame(25.0, $stats['tong']['cong_suat']);
        $this->assertSame($a->tong_tien + $b->tong_tien, $stats['tong']['doanh_thu']);
        $active->update(['dang_mo_ban' => false]);
        $stats = app(StatisticsService::class)->theoKhoangNgay('2026-12-01', '2026-12-11');
        $this->assertSame(0.0, $stats['tong']['cong_suat']);
        $this->assertSame(0, $stats['tong']['dem_kha_dung']);
        $this->assertSame(4, $stats['tong']['dem_ban']);
    }
}
