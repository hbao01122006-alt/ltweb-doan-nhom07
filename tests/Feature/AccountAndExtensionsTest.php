<?php

namespace Tests\Feature;

use App\Models\GiaDacBiet;
use App\Models\LoaiPhong;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class AccountAndExtensionsTest extends HomestayTestCase
{
    public function test_registration_stores_a_hash_and_login_survives_logout(): void
    {
        $registration = [
            'ho_ten' => 'Khách Hội An',
            'email' => 'KHACH@EXAMPLE.TEST',
            'so_dien_thoai' => '0905123456',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ];
        $this->post('/dang-ky', $registration)->assertRedirect();
        $user = User::where('email', 'khach@example.test')->firstOrFail();
        $this->assertSame('0905123456', $user->so_dien_thoai);
        $this->assertTrue(Hash::check('MatKhau123', $user->password));
        $this->assertNotSame('MatKhau123', $user->password);
        $this->post('/dang-xuat')->assertRedirect();
        $this->assertGuest();

        $this->post('/dang-ky', $registration)->assertSessionHasErrors('email');
        $this->post('/dang-nhap', ['email' => 'KHACH@EXAMPLE.TEST', 'password' => 'MatKhau123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/tai-khoan')->assertOk()->assertSee('Đổi mật khẩu');
    }

    public function test_profile_and_password_change_revoke_api_access(): void
    {
        $user = $this->taoUser();
        $user->createToken('test');
        $this->actingAs($user)->patch('/tai-khoan', [
            'ho_ten' => 'Tên mới', 'so_dien_thoai' => '0912345678', 'vai_tro' => 'quan_tri',
        ])->assertRedirect();
        $data = ['current_password' => 'Sai123456', 'password' => 'Moi123456', 'password_confirmation' => 'Moi123456'];
        $this->put('/tai-khoan/mat-khau', $data)->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('MatKhau@123', $user->fresh()->password));
        $data['current_password'] = 'MatKhau@123';
        $this->put('/tai-khoan/mat-khau', $data)->assertSessionHas('success');
        $this->assertTrue(Hash::check('Moi123456', $user->fresh()->password));
        $this->assertSame('Tên mới', $user->fresh()->ho_ten);
        $this->assertSame('khach_hang', $user->fresh()->vai_tro);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_password_reset_uses_a_single_use_token(): void
    {
        Notification::fake();
        $user = $this->taoUser();
        $this->post('/quen-mat-khau', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPassword::class);
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->get(route('password.reset', ['token' => $notice->token, 'email' => $user->email]))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $payload = [
            'email' => $user->email, 'token' => $notice->token,
            'password' => 'Reset12345', 'password_confirmation' => 'Reset12345',
        ];
        $this->post('/dat-lai-mat-khau', $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Reset12345', $user->fresh()->password));
        $this->post('/dat-lai-mat-khau', $payload)->assertSessionHasErrors('email');
    }

    public function test_admin_can_lock_customer_and_customer_tokens_are_revoked(): void
    {
        $user = $this->taoUser();
        $token = $user->createToken('client')->plainTextToken;
        $url = route('admin.users.update', $user);
        $this->actingAs($user)->patch($url, ['dang_hoat_dong' => 0])->assertForbidden();

        $admin = $this->taoUser('quan_tri');
        $this->flushSession()->actingAs($admin)->get('/quan-tri/tai-khoan')->assertOk();
        $this->patch($url, ['dang_hoat_dong' => 0])->assertSessionHas('success');
        $this->assertFalse($user->fresh()->dang_hoat_dong);
        $this->assertSame(0, $user->tokens()->count());
        $this->flushSession()->actingAs($user->fresh())->get('/tai-khoan')->assertRedirect(route('login'));
        $this->withToken($token)->postJson('/api/v1/dat-phong')->assertUnauthorized();
    }

    public function test_saving_rooms_is_idempotent_and_private(): void
    {
        $phong = $this->taoPhong();
        $owner = $this->taoUser();
        $url = route('saved.update', $phong);
        $this->postJson($url, ['luu' => 1])->assertUnauthorized();
        $this->actingAs($owner)->get(route('rooms.show', $phong))->assertOk()->assertSee('Lưu phòng');
        $this->postJson($url, ['luu' => 1])->assertOk()->assertJson(['luu' => true]);
        $this->postJson($url, ['luu' => 1])->assertOk();
        $this->assertSame(1, $owner->savedRooms()->count());
        $this->get('/phong-da-luu')->assertOk()->assertSee($phong->ten_phong);
        $this->flushSession()->actingAs($this->taoUser())->get('/phong-da-luu')->assertOk()->assertDontSee($phong->ten_phong);
        $this->flushSession()->actingAs($owner)->post($url, ['luu' => 0])->assertRedirect();
        $this->assertSame(0, $owner->savedRooms()->count());
    }

    public function test_room_specific_price_wins_and_booking_detail_is_private(): void
    {
        $phong = $this->taoPhong();
        $ngay = $this->ngay(2);
        GiaDacBiet::create(['ngay' => $ngay, 'ten_dip' => 'Giá riêng', 'phong_id' => $phong->id, 'gia_co_dinh' => 1300000]);
        GiaDacBiet::create(['ngay' => $ngay, 'ten_dip' => 'Giá chung', 'gia_co_dinh' => 1000000]);

        $this->getJson(route('api.rooms.show', [$phong, 'ngay_nhan' => $ngay, 'ngay_tra' => $this->ngay(3)]))
            ->assertOk()->assertJsonPath('bao_gia.gia_tung_dem.0.don_gia', 1300000);

        $owner = $this->taoUser();
        $booking = app(BookingService::class)->taoDonDatPhong($owner->id, $this->duLieuDat($phong, $ngay, $this->ngay(3)));
        $url = route('bookings.show', $booking);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Giá riêng')->assertSee('1.300.000');
        $this->flushSession()->actingAs($this->taoUser())->get($url)->assertForbidden();
    }

    public function test_quote_flags_a_booked_interval_but_allows_same_day_turnover(): void
    {
        $room = $this->taoPhong();
        $guest = $this->taoUser();
        $checkIn = $this->ngay(2);
        $checkOut = $this->ngay(4);
        app(BookingService::class)->taoDonDatPhong($guest->id, $this->duLieuDat($room, $checkIn, $checkOut));

        $this->getJson(route('api.rooms.show', [$room, 'ngay_nhan' => $checkIn, 'ngay_tra' => $checkOut]))
            ->assertOk()->assertJsonPath('con_trong', false);

        $this->getJson(route('api.rooms.show', [$room, 'ngay_nhan' => $checkOut, 'ngay_tra' => $this->ngay(5)]))
            ->assertOk()->assertJsonPath('con_trong', true);
    }

    public function test_room_search_folds_vietnamese_accents_and_sorts(): void
    {
        $cheap = $this->taoPhong(['ten_phong' => 'Nhà Đà Nẵng', 'gia_co_ban' => 300000]);
        $expensive = $this->taoPhong(['ten_phong' => 'Góc Đà Nẵng', 'gia_co_ban' => 500000]);
        $this->get('/?' . http_build_query(['q' => 'DA NANG', 'sap_xep' => 'gia_giam']))
            ->assertOk()
            ->assertSeeInOrder([$expensive->ten_phong, $cheap->ten_phong]);
    }

    public function test_room_types_can_be_managed_without_deleting_in_use_types(): void
    {
        $phong = $this->taoPhong();
        $this->actingAs($this->taoUser('quan_tri'))->get('/quan-tri/loai-phong')->assertOk();
        $this->post('/quan-tri/loai-phong', ['ten' => 'Phòng ven biển'])->assertSessionHas('success');
        $type = LoaiPhong::where('ten', 'Phòng ven biển')->firstOrFail();
        $this->put(route('admin.types.update', $type), ['ten' => 'Phòng sát biển'])->assertSessionHas('success');
        $this->delete(route('admin.types.destroy', $phong->loai_phong_id))->assertSessionHasErrors('loai_phong');
        $this->delete(route('admin.types.destroy', $type))->assertSessionHas('success');
    }
}
