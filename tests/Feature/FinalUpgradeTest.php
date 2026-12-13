<?php
namespace Tests\Feature;

use App\Models\{DanhGia,DongPhong,NhatKyQuanTri,YeuCauHoTro};
use App\Services\BookingService;

class FinalUpgradeTest extends HomestayTestCase
{
    public function test_review_moderation_requires_admin_reason_preserves_original_and_public_average(): void
    {
        $guest=$this->taoUser();$admin=$this->taoUser('quan_tri');$room=$this->taoPhong();
        $order=app(BookingService::class)->taoDonDatPhong($guest->id,$this->duLieuDat($room,$this->ngay(1),$this->ngay(2)));
        $order->update(['trang_thai'=>'da_tra_phong']);
        $this->actingAs($guest)->post(route('reviews.store',$order),['so_sao'=>1,'nhan_xet'=>'Noi dung kiem thu ban goc'])->assertSessionHas('success');
        $review=DanhGia::firstOrFail();$url=route('admin.reviews.moderate',$review);
        $this->patch($url,['dang_hien_thi'=>0,'ly_do_an'=>'Noi dung spam'])->assertForbidden();
        $this->actingAs($admin)->patch($url,['dang_hien_thi'=>0])->assertSessionHasErrors('ly_do_an');
        $this->assertDatabaseHas('danh_gia',['id'=>$review->id,'dang_hien_thi'=>true]);
        $this->patch($url,['dang_hien_thi'=>0,'ly_do_an'=>'Noi dung spam'])->assertSessionHas('success');
        $this->assertDatabaseHas('danh_gia',['id'=>$review->id,'dang_hien_thi'=>false,'nhan_xet'=>'Noi dung kiem thu ban goc','kiem_duyet_boi'=>$admin->id]);
        $this->assertDatabaseHas('nhat_ky_quan_tri',['user_id'=>$admin->id,'hanh_dong'=>'admin.reviews.moderate','doi_tuong_id'=>(string)$review->id]);
        $this->get(route('admin.audit.index'))->assertOk()->assertSee('admin.reviews.moderate');
        $this->get(route('rooms.index'))->assertOk()->assertViewHas('reviewCount',0)->assertDontSee('Noi dung kiem thu ban goc');
        $this->get(route('rooms.show',$room))->assertOk()->assertDontSee('Noi dung kiem thu ban goc');
        $this->actingAs($guest)->post(route('reviews.store',$order),['so_sao'=>2,'nhan_xet'=>'Noi dung da chinh sua'])->assertSessionHas('success');
        $this->assertDatabaseHas('danh_gia',['id'=>$review->id,'dang_hien_thi'=>false]);
        $this->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($admin)->patch($url,['dang_hien_thi'=>1])->assertSessionHas('success');
        $this->get(route('rooms.index'))->assertOk()->assertViewHas('reviewCount',1)->assertViewHas('reviewAverage',fn($avg)=>(float)$avg===2.0);
    }
    public function test_unread_support_is_scoped_to_customer_and_marked_after_reading(): void
    {
        $guest=$this->taoUser();$other=$this->taoUser();$admin=$this->taoUser('quan_tri');
        $this->actingAs($guest)->post(route('support.store'),['tieu_de'=>'Kiem tra','loai'=>'hoi_dap','noi_dung'=>'Noi dung can ho tro'])->assertRedirect();
        $ticket=YeuCauHoTro::firstOrFail();
        $this->getJson(route('support.notifications'))->assertJsonPath('unread',0);
        $this->getJson(route('admin.support.notifications'))->assertForbidden();
        $this->actingAs($admin)->getJson(route('admin.support.notifications'))->assertJsonPath('unread',1)->assertJsonPath('pending',1);
        $this->get(route('admin.support.show',$ticket))->assertOk();
        $this->getJson(route('admin.support.notifications'))->assertJsonPath('unread',0);
        $this->post(route('admin.support.reply',$ticket),['noi_dung'=>'Nhan vien phan hoi'])->assertSessionHas('success');
        $this->actingAs($other)->getJson(route('support.notifications'))->assertJsonPath('unread',0);
        $this->get(route('support.show',$ticket))->assertForbidden();
        $this->actingAs($guest)->getJson(route('support.notifications'))->assertJsonPath('unread',1);
        $this->get(route('support.show',$ticket))->assertOk()->assertSee('Nhan vien phan hoi');
        $this->getJson(route('support.notifications'))->assertJsonPath('unread',0);
    }
    public function test_budget_recommendation_uses_actual_dates_capacity_closure_and_price(): void
    {
        $guest=$this->taoUser();
        $start=$this->ngay(3);$end=$this->ngay(5);
        $good=$this->taoPhong(['gia_co_ban'=>200000]);
        $expensive=$this->taoPhong(['gia_co_ban'=>2000000]);
        $closed=$this->taoPhong(['gia_co_ban'=>100000]);
        $busy=$this->taoPhong(['gia_co_ban'=>100000]);
        $small=$this->taoPhong(['gia_co_ban'=>100000,'so_khach_toi_da'=>1]);
        DongPhong::create(['phong_id'=>$closed->id,'tu_ngay'=>$start,'den_ngay'=>$end,'ly_do'=>'Bao tri','nguoi_tao_id'=>$guest->id]);
        app(BookingService::class)->taoDonDatPhong($guest->id,$this->duLieuDat($busy,$start,$end));
        $payload=['recommend'=>true,'ngay_nhan'=>$start,'ngay_tra'=>$end,'so_khach'=>2,'ngan_sach'=>400000];
        $this->postJson(route('support.chatbot'),$payload)->assertOk()->assertJsonPath('mode','catalog')->assertJsonCount(1,'recommendations')->assertJsonPath('recommendations.0.id',$good->id);
        $this->postJson(route('support.chatbot'),array_replace($payload,['ngay_tra'=>$start]))->assertUnprocessable();
    }
    public function test_export_is_real_workbook_and_only_admin_can_download(): void
    {
        $this->taoPhong();$guest=$this->taoUser();$admin=$this->taoUser('quan_tri');
        $url=route('admin.stats.export',['tu_ngay'=>$this->ngay(0),'den_ngay'=>$this->ngay(7)]);
        $this->actingAs($guest)->get($url)->assertForbidden();
        $r=$this->actingAs($admin)->get($url)->assertOk()->assertHeader('Content-Type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith("PK\x03\x04",$r->getContent());
    }
    public function test_sample_room_has_ai_panorama_but_real_upload_suppresses_it(): void
    {
        $type=\App\Models\LoaiPhong::create(['ten'=>'Studio','slug'=>'studio']);
        $room=$this->taoPhong(['ma_phong'=>'HS01','loai_phong_id'=>$type->id]);
        $this->get(route('rooms.show',$room))->assertOk()->assertSee('Mở tour 360°')->assertSee('assets/tour-ai/studio-a.jpg',false);
        $room->update(['anh_dai_dien'=>'phong/real.jpg']);
        $this->get(route('rooms.show',$room))->assertOk()->assertDontSee('assets/tour-ai/studio-a.jpg',false);
    }
}
