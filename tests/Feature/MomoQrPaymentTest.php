<?php

namespace Tests\Feature;

use App\Services\BookingService;

class MomoQrPaymentTest extends HomestayTestCase
{
    public function test_qr_is_private_and_manual_confirmation_requires_unique_reference(): void
    {
        config(['homestay.momo_qr.enabled'=>true]);
        $guest=$this->taoUser(); $other=$this->taoUser(); $staff=$this->taoUser('le_tan');
        $svc=app(BookingService::class);
        $a=$svc->taoDonDatPhong($guest->id,$this->duLieuDat($this->taoPhong(),$this->ngay(0),$this->ngay(2),['phuong_thuc_coc'=>'momo_qr']));
        $b=$svc->taoDonDatPhong($other->id,$this->duLieuDat($this->taoPhong(),$this->ngay(0),$this->ngay(2),['phuong_thuc_coc'=>'momo_qr']));
        $this->actingAs($other)->get(route('payment.momo.qr',$a))->assertForbidden();
        $this->actingAs($guest)->get(route('bookings.show',$a))->assertOk()->assertSee(route('payment.momo.qr',$a))->assertSee('Chuyển tiền thật');
        $this->get(route('payment.momo.qr',$a))->assertOk()->assertHeader('Content-Type','image/webp');
        $this->post(route('payment.vnpay',$a))->assertStatus(400);
        $this->assertSame('cho_coc',$a->fresh()->trang_thai);
        $this->actingAs($staff)->patch(route('reception.status',$a),['trang_thai'=>'da_xac_nhan','kenh'=>'momo'])->assertSessionHasErrors('status');
        $data=['trang_thai'=>'da_xac_nhan','kenh'=>'momo','ma_giao_dich_momo'=>'TEST000001'];
        $this->patch(route('reception.status',$a),$data)->assertSessionHas('success');
        $this->assertDatabaseHas('giao_dich_thanh_toan',['dat_phong_id'=>$a->id,'cong_thanh_toan'=>'momo_coc','so_tien'=>$a->tien_coc,'ma_tham_chieu'=>'MOMO-TEST000001']);
        $this->patch(route('reception.status',$b),$data)->assertSessionHasErrors('status');
        $this->assertSame('cho_coc',$b->fresh()->trang_thai);
        $this->patch(route('reception.status',$a),['trang_thai'=>'da_nhan_phong'])->assertSessionHas('success');
        $this->post(route('reception.balance',$a),['kenh'=>'momo','ma_giao_dich_momo'=>'TEST000002'])->assertSessionHas('success');
        $this->assertSame('momo_con_lai',$a->thanhToanConLai()->firstOrFail()->cong_thanh_toan);
        $this->actingAs($guest)->get(route('payment.momo.qr',$a))->assertNotFound();
    }

    public function test_momo_qr_can_be_disabled_and_expired_booking_cannot_be_confirmed(): void
    {
        config(['homestay.momo_qr.enabled'=>true]);
        $guest=$this->taoUser(); $staff=$this->taoUser('le_tan');
        $a=app(BookingService::class)->taoDonDatPhong($guest->id,$this->duLieuDat($this->taoPhong(),$this->ngay(0),$this->ngay(2),['phuong_thuc_coc'=>'momo_qr']));
        config(['homestay.momo_qr.enabled'=>false]);
        $this->actingAs($guest)->get(route('payment.momo.qr',$a))->assertNotFound();
        $a->update(['created_at'=>now()->subHours(2)]);
        $this->actingAs($staff)->patch(route('reception.status',$a),['trang_thai'=>'da_xac_nhan','kenh'=>'momo','ma_giao_dich_momo'=>'TESTEXPIRED'])->assertSessionHasErrors('status');
        $this->assertSame('cho_coc',$a->fresh()->trang_thai);
        $this->assertSame(0,$a->giaoDichs()->count());
    }
}
