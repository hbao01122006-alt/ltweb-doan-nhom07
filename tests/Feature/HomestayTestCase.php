<?php

namespace Tests\Feature;

use App\Models\DatPhong;
use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dữ liệu dựng nhanh cho các ca kiểm thử. Cần MySQL (xem phpunit.xml: CSDL ltw06_test). */
abstract class HomestayTestCase extends TestCase
{
    use RefreshDatabase;

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $current = $this->app['auth']->guard($guard)->user();
        if (!$current || $current->getAuthIdentifier() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }
        return parent::actingAs($user, $guard);
    }

    protected function taoPhong(array $override = []): Phong
    {
        $loai = LoaiPhong::firstOrCreate(['slug' => 'test'], ['ten' => 'Test']);
        static $n = 0;
        $n++;
        return Phong::create($override + [
            'loai_phong_id' => $loai->id, 'ma_phong' => 'T' . $n, 'ten_phong' => 'Phòng test ' . $n,
            'khu_vuc' => 'Đà Nẵng', 'dia_chi' => 'Địa chỉ test', 'so_khach_toi_da' => 4,
            'gia_co_ban' => 1000000, 'he_so_cuoi_tuan' => 1.25, 'dang_mo_ban' => true,
        ]);
    }

    protected function taoUser(string $vaiTro = 'khach_hang'): User
    {
        static $m = 0;
        $m++;
        $u = User::create(['ho_ten' => 'User ' . $m, 'email' => "u{$m}@test.local", 'password' => 'MatKhau@123']);
        $u->vai_tro = $vaiTro; // vai_tro không nằm trong $fillable nên gán trực tiếp
        $u->save();
        return $u;
    }

    protected function duLieuDat(Phong $phong, string $nhan, string $tra, array $extra = []): array
    {
        return $extra + [
            'phong_id' => $phong->id, 'ngay_nhan' => $nhan, 'ngay_tra' => $tra, 'so_khach' => 2,
            'ten_khach' => 'Khách Test', 'sdt_khach' => '0905123456', 'phuong_thuc_coc' => 'tai_quay',
        ];
    }

    protected function ngay(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }
}
