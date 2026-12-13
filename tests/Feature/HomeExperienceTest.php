<?php

namespace Tests\Feature;

use App\Models\DanhGia;
use App\Models\MaGiamGia;
use App\Services\BookingService;

class HomeExperienceTest extends HomestayTestCase
{
    public function test_trang_chu_hien_cac_khoi_va_ma_con_hieu_luc(): void
    {
        $this->taoPhong();
        foreach (['CONHAN' => $this->ngay(5), 'HETHAN' => $this->ngay(-1)] as $code => $end) {
            MaGiamGia::create(['ma' => $code, 'mo_ta' => 'Uu dai', 'phan_tram_giam' => 10,
                'so_dem_toi_thieu' => 2, 'bat_dau' => $this->ngay(-5), 'ket_thuc' => $end,
                'so_luot_toi_da' => 10, 'da_dung' => 0]);
        }
        $this->get(route('rooms.index'))->assertOk()->assertSee('Khám phá homestay Đà Nẵng – Hội An')
            ->assertSee('Các câu hỏi thường gặp')->assertSee('CONHAN')->assertDontSee('HETHAN')
            ->assertSee('Không hài lòng')->assertSee('Rất tuyệt');
    }

    public function test_home_navigation_uses_local_fragments_and_preserves_filters(): void
    {
        $this->taoPhong();
        $this->get(route('rooms.index', ['q' => 'Test']))->assertOk()
            ->assertSee('href="#tim-phong"', false)
            ->assertSee('href="#gioi-thieu"', false)
            ->assertSee('href="#uu-dai"', false)
            ->assertSee('id="tim-phong"', false)
            ->assertSee('id="gioi-thieu"', false);
        $this->get(route('login'))->assertOk()
            ->assertSee('href="'.route('rooms.index').'#tim-phong"', false)
            ->assertSee('href="'.route('rooms.index').'#gioi-thieu"', false);
    }

    public function test_nguoi_lon_va_tre_em_duoc_tinh_vao_suc_chua(): void
    {
        $small = $this->taoPhong(['so_khach_toi_da' => 2]);
        $large = $this->taoPhong(['so_khach_toi_da' => 4]);
        $this->get(route('rooms.index', ['nguoi_lon' => 2, 'tre_em' => 1]))->assertOk()
            ->assertViewHas('phongs', fn ($rooms) => $rooms->total() === 1 && $rooms->first()->id === $large->id);
        $this->get(route('rooms.index', ['nguoi_lon' => 12, 'tre_em' => 1]))->assertOk()
            ->assertViewHas('hopLe', false)->assertSee('Tổng số khách không được vượt quá 12 người.');
    }

    public function test_danh_gia_chi_cho_khach_da_tra_phong_va_thong_ke_cap_nhat(): void
    {
        $guest = $this->taoUser();
        $other = $this->taoUser();
        $room = $this->taoPhong();
        $order = app(BookingService::class)->taoDonDatPhong($guest->id, $this->duLieuDat($room, $this->ngay(1), $this->ngay(2)));
        $url = route('reviews.store', $order);
        $this->actingAs($other)->post($url, ['so_sao' => 5, 'nhan_xet' => 'Khong duoc gui'])->assertForbidden();
        $this->actingAs($guest)->post($url, ['so_sao' => 5, 'nhan_xet' => 'Phong tuyet voi'])->assertSessionHasErrors('danh_gia');
        $order->update(['trang_thai' => 'da_tra_phong']);
        $this->post($url, ['so_sao' => 6, 'nhan_xet' => 'Phong tuyet voi'])->assertSessionHasErrors('so_sao');
        $this->post($url, ['so_sao' => 5, 'nhan_xet' => 'Phong tuyet voi'])->assertSessionHas('success');
        $this->post($url, ['so_sao' => 4, 'nhan_xet' => 'Phong rat tot'])->assertSessionHas('success');
        $this->assertSame(1, DanhGia::where('dat_phong_id', $order->id)->count());
        $this->get(route('rooms.index'))->assertOk()->assertViewHas('reviewCount', 1)
            ->assertViewHas('reviewAverage', fn ($avg) => (float) $avg === 4.0)->assertSee('Phong rat tot');
    }
}
