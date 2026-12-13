<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\TienNghi;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Cần extension GD của PHP cho UploadedFile::fake()->image(). */
class RoomAdminTest extends HomestayTestCase
{
    private function duLieuPhong(array $override = []): array
    {
        $loai = LoaiPhong::firstOrCreate(['slug' => 'test'], ['ten' => 'Test']);
        return $override + [
            'ma_phong' => 'NEW01', 'ten_phong' => 'Phòng mới', 'loai_phong_id' => $loai->id, 'khu_vuc' => 'Hội An',
            'dia_chi' => '1 Trần Phú', 'so_khach_toi_da' => 3, 'gia_co_ban' => 900000, 'he_so_cuoi_tuan' => 1.3, 'dang_mo_ban' => 1,
        ];
    }

    public function test_chu_nha_them_phong_kem_tien_nghi_va_anh(): void
    {
        Storage::fake('public');
        $cn = $this->taoUser('quan_tri');
        $tn = TienNghi::create(['ten' => 'Bếp riêng']);

        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong([
            'tien_nghi' => [$tn->id], 'anh' => UploadedFile::fake()->image('p.jpg', 800, 600),
        ]))->assertRedirect(route('admin.rooms.index'));

        $phong = Phong::where('ma_phong', 'NEW01')->firstOrFail();
        $this->assertTrue($phong->tienNghis->contains($tn));
        Storage::disk('public')->assertExists($phong->anh_dai_dien);
    }

    public function test_tai_tep_khong_phai_anh_hoac_qua_2mb_bi_tu_choi(): void
    {
        Storage::fake('public');
        $cn = $this->taoUser('quan_tri');

        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['anh' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php')]))
            ->assertSessionHasErrors('anh');
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['ma_phong' => 'NEW02', 'anh' => UploadedFile::fake()->image('big.jpg')->size(3000)]))
            ->assertSessionHasErrors('anh');
        $this->assertSame(0, Phong::whereIn('ma_phong', ['NEW01', 'NEW02'])->count());
    }

    public function test_ma_phong_trung_bi_tu_choi(): void
    {
        $cn = $this->taoUser('quan_tri');
        $p = $this->taoPhong();
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['ma_phong' => $p->ma_phong]))->assertSessionHasErrors('ma_phong');
    }

    public function test_doi_anh_xoa_anh_cu(): void
    {
        Storage::fake('public');
        $cn = $this->taoUser('quan_tri');
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['anh' => UploadedFile::fake()->image('a.jpg')]));
        $phong = Phong::where('ma_phong', 'NEW01')->firstOrFail();
        $cu = $phong->anh_dai_dien;

        $this->actingAs($cn)->put("/quan-tri/phong/{$phong->id}", $this->duLieuPhong(['anh' => UploadedFile::fake()->image('b.png')]))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($cu);
        Storage::disk('public')->assertExists($phong->fresh()->anh_dai_dien);
    }

    public function test_an_phong_thi_khong_con_trong_tim_kiem_va_khong_dat_duoc(): void
    {
        $cn = $this->taoUser('quan_tri');
        $khach = $this->taoUser();
        $phong = $this->taoPhong(['ten_phong' => 'Phòng sẽ ẩn']);

        $this->get('/?ngay_nhan=' . $this->ngay(5) . '&ngay_tra=' . $this->ngay(7))->assertSee('Phòng sẽ ẩn');
        $this->actingAs($cn)->patch("/quan-tri/phong/{$phong->id}/an-hien")->assertRedirect();
        $this->get('/?ngay_nhan=' . $this->ngay(5) . '&ngay_tra=' . $this->ngay(7))->assertDontSee('Phòng sẽ ẩn');

        $this->expectException(\RuntimeException::class);
        app(BookingService::class)->taoDonDatPhong($khach->id, $this->duLieuDat($phong, $this->ngay(5), $this->ngay(7)));
    }

    public function test_khong_xoa_phong_da_co_lich_su_dat(): void
    {
        $cn = $this->taoUser('quan_tri');
        $khach = $this->taoUser();
        $phong = $this->taoPhong();
        app(BookingService::class)->taoDonDatPhong($khach->id, $this->duLieuDat($phong, $this->ngay(5), $this->ngay(7)));

        $this->actingAs($cn)->delete("/quan-tri/phong/{$phong->id}")->assertSessionHasErrors('xoa');
        $this->assertNotNull(Phong::find($phong->id));
    }

    public function test_khach_va_le_tan_khong_quan_ly_phong(): void
    {
        $phong = $this->taoPhong();
        foreach ([$this->taoUser(), $this->taoUser('le_tan')] as $u) {
            $this->flushSession()->actingAs($u)->get('/quan-tri/phong')->assertForbidden();
            $this->actingAs($u)->post('/quan-tri/phong', $this->duLieuPhong())->assertForbidden();
            $this->actingAs($u)->delete("/quan-tri/phong/{$phong->id}")->assertForbidden();
            $this->flushSession()->actingAs($u)->get('/quan-tri/tien-nghi')->assertForbidden();
        }
    }

    public function test_quan_ly_tien_nghi(): void
    {
        $cn = $this->taoUser('quan_tri');
        $this->actingAs($cn)->post('/quan-tri/tien-nghi', ['ten' => 'Hồ bơi'])->assertRedirect();
        $tn = TienNghi::where('ten', 'Hồ bơi')->firstOrFail();
        $this->actingAs($cn)->post('/quan-tri/tien-nghi', ['ten' => 'Hồ bơi'])->assertSessionHasErrors('ten');
        $this->actingAs($cn)->put("/quan-tri/tien-nghi/{$tn->id}", ['ten' => 'Hồ bơi vô cực'])->assertRedirect();
        $this->actingAs($cn)->delete("/quan-tri/tien-nghi/{$tn->id}")->assertRedirect();
        $this->assertNull(TienNghi::find($tn->id));
    }

    public function test_toa_do_phai_dung_cap_va_nam_trong_khu_vuc(): void
    {
        $cn = $this->taoUser('quan_tri');

        // Thiếu một nửa cặp tọa độ
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['vi_do' => '15.9072']))
            ->assertSessionHasErrors('kinh_do');
        // Đảo vĩ độ và kinh độ
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['vi_do' => '108.3372', 'kinh_do' => '15.9072']))
            ->assertSessionHasErrors('vi_do');
        // Tọa độ Đà Nẵng nhưng chọn khu vực Hội An
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['vi_do' => '16.0485', 'kinh_do' => '108.2425']))
            ->assertSessionHasErrors('vi_do');
        // Tọa độ Hội An nhưng chọn khu vực Đà Nẵng
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['khu_vuc' => 'Đà Nẵng', 'vi_do' => '15.9072', 'kinh_do' => '108.3372']))
            ->assertSessionHasErrors('vi_do');
        $this->assertSame(0, Phong::where('ma_phong', 'NEW01')->count());

        // Tọa độ đúng khu vực, và bỏ trống cả hai đều được
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['vi_do' => '15.9072', 'kinh_do' => '108.3372']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.rooms.index'));
        $this->actingAs($cn)->post('/quan-tri/phong', $this->duLieuPhong(['ma_phong' => 'NEW02']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.rooms.index'));
        $this->assertSame(2, Phong::whereIn('ma_phong', ['NEW01', 'NEW02'])->count());
    }

    public function test_phong_mau_co_khu_vuc_va_toa_do_nhat_quan(): void
    {
        $mau = require database_path('seeders/data/phong_mau.php');

        $this->assertCount(32, $mau);
        $this->assertCount(32, array_unique(array_column($mau, 'ten_phong')), 'Tên phòng mẫu không được trùng nhau.');
        $this->assertCount(32, array_unique(array_map(fn ($m) => $m['vi_do'] . ',' . $m['kinh_do'], $mau)), 'Mỗi phòng một ghim riêng.');
        foreach ($mau as $m) {
            $this->assertSame([], \App\Support\RoomLocation::errors($m['khu_vuc'], $m['vi_do'], $m['kinh_do']), $m['ma_phong'] . ' nằm ngoài khu vực ' . $m['khu_vuc']);
        }
    }
}
