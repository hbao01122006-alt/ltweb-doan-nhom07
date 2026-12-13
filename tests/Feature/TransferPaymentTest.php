<?php

namespace Tests\Feature;

use App\Services\BookingService;

class TransferPaymentTest extends HomestayTestCase
{
    public function test_le_tan_doi_chieu_coc_va_ghi_nhan_phan_con_lai_mot_lan(): void
    {
        $khach = $this->taoUser();
        $leTan = $this->taoUser('le_tan');
        $don = app(BookingService::class)->taoDonDatPhong(
            $khach->id,
            $this->duLieuDat($this->taoPhong(), $this->ngay(0), $this->ngay(1))
        );

        config(['homestay.vietqr' => [
            'bank_id' => 'VCB',
            'account_no' => '1234567890',
            'account_name' => 'TEST HOMESTAY',
        ]]);

        $chiTiet = route('bookings.show', $don);
        $trangThai = route('reception.status', $don);
        $thuTien = route('reception.balance', $don);

        $this->actingAs($khach)->get($chiTiet)->assertOk()
            ->assertSee('amount=' . $don->tien_coc)
            ->assertSee('addInfo=COC%20' . $don->ma_don);
        $this->post($thuTien, ['kenh' => 'vietqr'])->assertForbidden();

        $this->actingAs($leTan)->post($thuTien, ['kenh' => 'vietqr'])->assertSessionHasErrors('status');
        $this->patch($trangThai, ['trang_thai' => 'da_xac_nhan', 'kenh' => 'vietqr'])->assertSessionHas('success');
        $this->assertDatabaseHas('giao_dich_thanh_toan', [
            'dat_phong_id' => $don->id,
            'cong_thanh_toan' => 'vietqr_coc',
            'so_tien' => $don->tien_coc,
        ]);
        $this->patch($trangThai, ['trang_thai' => 'da_nhan_phong'])->assertSessionHas('success');

        $this->actingAs($khach)->get($chiTiet)->assertOk()
            ->assertSee('amount=' . ($don->tong_tien - $don->tien_coc))
            ->assertSee('addInfo=CONLAI%20' . $don->ma_don);

        $this->actingAs($leTan)->post($thuTien, ['kenh' => 'vietqr', 'so_tien' => 1])
            ->assertSessionHas('success');
        $this->post($thuTien, ['kenh' => 'tien_mat'])->assertSessionHasErrors('status');
        $this->assertSame($don->tong_tien - $don->tien_coc, (int) $don->thanhToanConLai()->firstOrFail()->so_tien);
        $this->assertSame(2, $don->giaoDichs()->count());

        $this->actingAs($khach)->get($chiTiet)->assertOk()
            ->assertSee('Lễ tân đã ghi nhận phần còn lại')
            ->assertDontSee('img.vietqr.io');
    }
}
