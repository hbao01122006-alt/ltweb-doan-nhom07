<?php
namespace Tests\Feature;
use App\Models\{MaGiamGia,YeuCauHoTro};
use App\Services\BookingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
class AdminOperationsTest extends HomestayTestCase {
    public function test_admin_cancels_verified_deposit_and_customer_cannot_cancel_other_order(): void {
        $guest=$this->taoUser();$admin=$this->taoUser('quan_tri');$room=$this->taoPhong();
        $order=app(BookingService::class)->taoDonDatPhong($guest->id,$this->duLieuDat($room,$this->ngay(2),$this->ngay(3)));
        $data=['ly_do'=>'Đơn spam đã xác minh','xac_nhan'=>'1'];
        $this->actingAs($guest)->post(route('admin.bookings.cancel',$order),$data)->assertForbidden();
        $this->actingAs($admin)->patch(route('reception.status',$order),['trang_thai'=>'da_xac_nhan','kenh'=>'vietqr'])->assertSessionHas('success');
        $this->get(route('admin.bookings.show',$order))->assertOk()->assertSee($order->ma_don);
        $this->post(route('admin.bookings.cancel',$order),$data)->assertSessionHas('success');
        $this->assertDatabaseHas('dat_phong',['id'=>$order->id,'trang_thai'=>'da_huy','nguoi_huy_id'=>$admin->id,'tien_hoan_coc'=>$order->tien_coc]);
        $this->assertDatabaseHas('giao_dich_thanh_toan',['dat_phong_id'=>$order->id,'can_hoan_tien'=>true]);
        $this->post(route('admin.bookings.cancel',$order),$data)->assertSessionHasErrors('ly_do');
    }
    public function test_coupon_create_update_disable_and_hidden_on_home(): void {
        $admin=$this->taoUser('quan_tri');$guest=$this->taoUser();$room=$this->taoPhong();
        $data=['ma'=>'moi10','mo_ta'=>'Ưu đãi mới','phan_tram_giam'=>10,'so_dem_toi_thieu'=>1,'bat_dau'=>$this->ngay(0),'ket_thuc'=>$this->ngay(7),'so_luot_toi_da'=>20,'dang_hoat_dong'=>1];
        $this->actingAs($guest)->post(route('admin.coupons.store'),$data)->assertForbidden();
        $this->actingAs($admin)->post(route('admin.coupons.store'),$data)->assertSessionHas('success');
        $coupon=MaGiamGia::where('ma','MOI10')->firstOrFail();
        $this->get(route('rooms.index'))->assertOk()->assertSee('MOI10');
        $this->put(route('admin.coupons.update',$coupon),array_replace($data,['phan_tram_giam'=>15]))->assertSessionHas('success');
        $this->assertDatabaseHas('ma_giam_gia',['id'=>$coupon->id,'phan_tram_giam'=>15]);
        $this->patch(route('admin.coupons.toggle',$coupon))->assertSessionHas('success');
        $this->get(route('rooms.index'))->assertOk()->assertDontSee('MOI10');
        $this->expectException(\RuntimeException::class);
        app(BookingService::class)->taoDonDatPhong($guest->id,$this->duLieuDat($room,$this->ngay(1),$this->ngay(2),['ma_giam_gia'=>'MOI10']));
    }
    public function test_support_privacy_and_admin_reply(): void {
        $guest=$this->taoUser();$other=$this->taoUser();$admin=$this->taoUser('quan_tri');
        $this->actingAs($guest)->post(route('support.store'),['tieu_de'=>'Kiểm tra cọc','loai'=>'khieu_nai','noi_dung'=>'Tôi cần kiểm tra tiền cọc'])->assertRedirect();
        $ticket=YeuCauHoTro::firstOrFail();
        $this->actingAs($other)->get(route('support.show',$ticket))->assertForbidden();
        $this->post(route('support.reply',$ticket),['noi_dung'=>'Tin trái phép'])->assertForbidden();
        $this->get(route('admin.support.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.support.reply',$ticket),['noi_dung'=>'Đang kiểm tra giao dịch'])->assertSessionHas('success');
        $this->patch(route('admin.support.status',$ticket),['trang_thai'=>'da_giai_quyet'])->assertSessionHas('success');
        $this->actingAs($guest)->get(route('support.show',$ticket))->assertOk()->assertSee('Đang kiểm tra giao dịch');
        $this->post(route('support.reply',$ticket),['noi_dung'=>'Cảm ơn hỗ trợ'])->assertSessionHas('success');
        $this->assertDatabaseHas('yeu_cau_ho_tro',['id'=>$ticket->id,'trang_thai'=>'moi']);
    }
    public function test_chatbot_without_api_key(): void {
        config(['homestay.ai.key'=>null]);
        $this->postJson(route('support.chatbot'),['message'=>'Thanh toán QR thế nào?'])->assertOk()->assertJsonPath('mode','faq')->assertJsonPath('label','Xem đơn và QR');
    }
    public function test_gallery_validation_and_ownership(): void {
        Storage::fake('public');$room=$this->taoPhong();$other=$this->taoPhong();$admin=$this->taoUser('quan_tri');
        $this->actingAs($admin)->post(route('admin.rooms.photo.store',$room),['anh'=>UploadedFile::fake()->image('room.jpg',600,400),'tieu_de'=>'Góc phòng','toan_canh'=>1])->assertSessionHasErrors('anh');
        $this->post(route('admin.rooms.photo.store',$room),['anh'=>UploadedFile::fake()->image('room.jpg',600,400),'tieu_de'=>'Góc phòng','toan_canh'=>0])->assertSessionHas('success');
        $photo=$room->gallery()->firstOrFail();
        $this->get(route('rooms.show',$room))->assertOk()->assertSee('Góc phòng');
        $this->delete(route('admin.rooms.photo.destroy',[$other,$photo]))->assertNotFound();
        $this->delete(route('admin.rooms.photo.destroy',[$room,$photo]))->assertSessionHas('success');
    }
}
