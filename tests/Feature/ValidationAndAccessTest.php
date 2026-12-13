<?php

namespace Tests\Feature;

class ValidationAndAccessTest extends HomestayTestCase
{
    public function test_tim_phong_voi_ngay_qua_khu_bao_loi_va_khong_tra_phong(): void
    {
        $this->taoPhong();
        $res = $this->get('/?ngay_nhan=' . $this->ngay(-3) . '&ngay_tra=' . $this->ngay(2));
        $res->assertOk()->assertSee('không được ở quá khứ');
        $res->assertDontSee('Xem giá từng đêm');
    }

    public function test_tim_phong_voi_ngay_tra_truoc_ngay_nhan_bao_loi(): void
    {
        $this->taoPhong();
        $this->get('/?ngay_nhan=' . $this->ngay(5) . '&ngay_tra=' . $this->ngay(5))
            ->assertOk()->assertSee('phải sau ngày nhận phòng')->assertDontSee('Xem giá từng đêm');
    }

    public function test_tim_phong_qua_30_dem_bao_loi(): void
    {
        $this->taoPhong();
        $this->get('/?ngay_nhan=' . $this->ngay(2) . '&ngay_tra=' . $this->ngay(40))
            ->assertOk()->assertSee('tối đa 30 đêm');
    }

    public function test_api_tim_phong_ngay_sai_tra_422(): void
    {
        $this->getJson('/api/v1/phong?ngay_nhan=' . $this->ngay(-1) . '&ngay_tra=' . $this->ngay(2))->assertStatus(422);
    }

    public function test_khach_khong_vao_duoc_quan_tri_va_le_tan(): void
    {
        $khach = $this->taoUser();
        $this->actingAs($khach)->get('/quan-tri')->assertForbidden();
        $this->actingAs($khach)->get('/le-tan')->assertForbidden();
    }

    public function test_le_tan_vao_duoc_quay_nhung_khong_vao_quan_tri(): void
    {
        $lt = $this->taoUser('le_tan');
        $this->actingAs($lt)->get('/le-tan')->assertOk();
        $this->actingAs($lt)->get('/quan-tri')->assertForbidden();
    }

    public function test_chu_nha_xem_thong_ke_va_lich(): void
    {
        $cn = $this->taoUser('quan_tri');
        $this->taoPhong();
        $this->actingAs($cn)->get('/quan-tri')->assertOk();
        $this->actingAs($cn)->get('/quan-tri/lich')->assertOk();
    }

    public function test_dang_ky_khong_the_tu_cap_quyen_quan_tri(): void
    {
        $this->post('/dang-ky', [
            'ho_ten' => 'Kẻ xấu', 'email' => 'bad@test.local', 'password' => 'MatKhau123', 'password_confirmation' => 'MatKhau123',
            'vai_tro' => 'quan_tri',
        ])->assertRedirect();

        $this->assertSame('khach_hang', \App\Models\User::where('email', 'bad@test.local')->value('vai_tro'));
    }
}
