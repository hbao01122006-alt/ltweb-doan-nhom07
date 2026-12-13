<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Phong;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Support\StayRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class RoomApiController extends Controller
{
    /** POST /api/v1/dang-nhap → trả token Sanctum (Bearer). */
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150', 'password' => 'required|string|max:4096']);

        $user = User::where('email', Str::lower($data['email']))->first();
        if (!$user || !$user->dang_hoat_dong || !Hash::check($data['password'], $user->password)) {
            Log::notice('Đăng nhập API thất bại', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Email hoặc mật khẩu không đúng.'], 401);
        }

        return response()->json([
            'token'    => $user->createToken('api-' . now()->format('YmdHis'))->plainTextToken,
            'vai_tro'  => $user->vai_tro,
        ]);
    }

    public function index(Request $request, PricingService $pricing)
    {
        $macDinh = StayRules::macDinh();
        $input = $request->all() + $macDinh;

        $validator = Validator::make($input, StayRules::rules() + [
            'so_khach' => ['nullable', 'integer', 'min:1', 'max:12'],
            'khu_vuc'  => ['nullable', 'string', 'max:60'],
        ]);
        $validator->after(fn($v) => StayRules::kiemTraSoDem($v, $input));
        $validator->validate(); // JSON 422 nếu ngày không hợp lệ

        $ngayNhan = $input['ngay_nhan'];
        $ngayTra  = $input['ngay_tra'];
        $soKhach  = (int) ($input['so_khach'] ?? 1);

        $phongs = Phong::with(['loaiPhong', 'tienNghis'])
            ->where('dang_mo_ban', true)
            ->where('so_khach_toi_da', '>=', $soKhach)
            ->when($request->filled('khu_vuc'), fn($q) => $q->where('khu_vuc', $request->input('khu_vuc')))
            ->whereNotExists(function ($sub) use ($ngayNhan, $ngayTra) {
                $sub->select(DB::raw(1))
                    ->from('chi_tiet_dat_phong as c')
                    ->join('dat_phong as d', 'd.id', '=', 'c.dat_phong_id')
                    ->whereColumn('c.phong_id', 'phong.id')
                    ->whereIn('d.trang_thai', BookingService::ACTIVE_STATUSES)
                    ->where('c.ngay_nhan', '<', $ngayTra)
                    ->where('c.ngay_tra', '>', $ngayNhan);
            })
            ->whereNotExists(function ($sub) use ($ngayNhan, $ngayTra) {
                $sub->select(DB::raw(1))
                    ->from('dong_phong as dp')
                    ->whereColumn('dp.phong_id', 'phong.id')
                    ->where('dp.tu_ngay', '<', $ngayTra)
                    ->where('dp.den_ngay', '>', $ngayNhan);
            })
            ->paginate(12);

        $phongs->getCollection()->transform(fn($p) => [
            'id'        => $p->id,
            'ma_phong'  => $p->ma_phong,
            'ten_phong' => $p->ten_phong,
            'khu_vuc'   => $p->khu_vuc,
            'toa_do'    => ['lat' => $p->vi_do, 'lng' => $p->kinh_do],
            'bao_gia'   => $pricing->tinhGiaTungDem($p, $ngayNhan, $ngayTra),
        ]);

        return response()->json($phongs);
    }

    public function show(Phong $phong, Request $request, PricingService $pricing, AvailabilityService $availability)
    {
        abort_unless($phong->dang_mo_ban, 404);

        $input = $request->all() + StayRules::macDinh();
        $validator = Validator::make($input, StayRules::rules());
        $validator->after(fn($v) => StayRules::kiemTraSoDem($v, $input));
        $validator->validate();

        return response()->json([
            'phong'   => $phong->load(['loaiPhong', 'tienNghis']),
            'con_trong' => $availability->conTrong($phong->id, $input['ngay_nhan'], $input['ngay_tra']),
            'ty_le_coc' => (float) config('homestay.ty_le_coc', 0.30),
            'bao_gia' => $pricing->tinhGiaTungDem($phong, $input['ngay_nhan'], $input['ngay_tra']),
        ]);
    }

    public function storeBooking(StoreBookingRequest $request, BookingService $bookingService)
    {
        try {
            $don = $bookingService->taoDonDatPhong($request->user()->id, $request->validated());
            return response()->json(['message' => 'Đặt phòng thành công', 'data' => $don], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }
}
