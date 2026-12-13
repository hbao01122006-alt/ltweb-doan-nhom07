<?php

namespace App\Http\Controllers;

use App\Models\Phong;
use App\Models\DanhGia;
use App\Models\MaGiamGia;
use App\Models\TienNghi;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Support\StayRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function index(Request $request, PricingService $pricing)
    {
        $macDinh = StayRules::macDinh();
        $ngayNhan = $request->input('ngay_nhan', $macDinh['ngay_nhan']);
        $ngayTra  = $request->input('ngay_tra', $macDinh['ngay_tra']);

        // Kiểm tra ở máy chủ: nhận ≥ hôm nay, trả > nhận, tối đa 30 đêm (JS chỉ là lớp tiện lợi, không đáng tin)
        $guestInput = $request->only(['so_khach', 'nguoi_lon', 'tre_em']);
        $splitGuests = $request->hasAny(['nguoi_lon', 'tre_em']);
        if ($splitGuests) {
            unset($guestInput['so_khach']);
        }
        $validator = Validator::make(
            $guestInput + ['ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra] + $request->only(['khu_vuc', 'q', 'tien_nghi', 'sap_xep']),
            StayRules::rules() + [
                'so_khach'    => ['nullable', 'integer', 'min:1', 'max:12'],
                'nguoi_lon' => [$splitGuests ? 'required' : 'nullable', 'integer', 'min:1', 'max:12'],
                'tre_em' => [$splitGuests ? 'required' : 'nullable', 'integer', 'min:0', 'max:11'],
                'khu_vuc'     => ['nullable', 'string', 'max:60'],
                'q'           => ['nullable', 'string', 'max:100'],
                'tien_nghi'   => ['nullable', 'array', 'max:20'],
                'tien_nghi.*' => ['integer'],
                'sap_xep' => ['nullable', 'in:gia_tang,gia_giam,danh_gia'],
            ]
        );
        $validator->after(fn($v) => StayRules::kiemTraSoDem($v, ['ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra]));
        $validator->after(function ($v) use ($guestInput, $splitGuests) {
            if ($splitGuests && !$v->errors()->has('nguoi_lon') && !$v->errors()->has('tre_em')
                && ((int) $guestInput['nguoi_lon'] + (int) $guestInput['tre_em']) > 12) {
                $v->errors()->add('so_khach', 'Tổng số khách không được vượt quá 12 người.');
            }
        });
        $hopLe = !$validator->fails();

        $filters = $hopLe ? $validator->validated() : [];
        $soKhach = $hopLe && $splitGuests ? (int) $filters['nguoi_lon'] + (int) $filters['tre_em'] : (int) ($filters['so_khach'] ?? 2);
        $filters['so_khach'] = $soKhach;
        $tienNghiIds = $filters['tien_nghi'] ?? [];

        $query = Phong::query()
            ->with(['loaiPhong', 'tienNghis'])
            ->withAvg('danhGiasCongKhai as danh_gias_avg_so_sao', 'so_sao')
            ->where('dang_mo_ban', true)
            ->where('so_khach_toi_da', '>=', $soKhach);

        if (!$hopLe) {
            // Ngày không hợp lệ → không trả danh sách "phòng trống" sai lệch
            $query->whereRaw('1 = 0');
        } else {
            $query
                // Lọc phòng KHÔNG trùng đơn còn hiệu lực: NOT EXISTS (ngay_nhan < :tra AND ngay_tra > :nhan)
                ->whereNotExists(function ($sub) use ($ngayNhan, $ngayTra) {
                    $sub->select(DB::raw(1))
                        ->from('chi_tiet_dat_phong as c')
                        ->join('dat_phong as d', 'd.id', '=', 'c.dat_phong_id')
                        ->whereColumn('c.phong_id', 'phong.id')
                        ->whereIn('d.trang_thai', BookingService::ACTIVE_STATUSES)
                        ->where('c.ngay_nhan', '<', $ngayTra)
                        ->where('c.ngay_tra', '>', $ngayNhan);
                })
                // Lọc phòng KHÔNG trùng lịch đóng sửa chữa
                ->whereNotExists(function ($sub) use ($ngayNhan, $ngayTra) {
                    $sub->select(DB::raw(1))
                        ->from('dong_phong as dp')
                        ->whereColumn('dp.phong_id', 'phong.id')
                        ->where('dp.tu_ngay', '<', $ngayTra)
                        ->where('dp.den_ngay', '>', $ngayNhan);
                });
        }

        $keyword = trim($filters['q'] ?? '');
        if ($keyword !== '') {
            $keyword = str_replace('đ', 'd', mb_strtolower($keyword));
            $like = '%' . strtr($keyword, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
            $query->where(fn ($q) => $q
                ->whereRaw("REPLACE(LOWER(ten_phong), 'đ', 'd') LIKE ? ESCAPE '='", [$like])
                ->orWhereRaw("REPLACE(LOWER(dia_chi), 'đ', 'd') LIKE ? ESCAPE '='", [$like]));
        }
        if (isset($filters['khu_vuc'])) {
            $query->where('khu_vuc', $filters['khu_vuc']);
        }
        foreach ($tienNghiIds as $tnId) {
            $query->whereHas('tienNghis', fn ($q) => $q->where('tien_nghi.id', (int) $tnId));
        }

        match ($filters['sap_xep'] ?? 'gia_tang') {
            'gia_giam' => $query->orderByDesc('gia_co_ban'),
            'danh_gia' => $query->orderByDesc('danh_gias_avg_so_sao')->orderBy('gia_co_ban'),
            default => $query->orderBy('gia_co_ban'),
        };
        $phongs = $query->orderBy('id')->paginate(9)->withQueryString();
        if ($hopLe) {
            $phongs->getCollection()->transform(function ($p) use ($pricing, $ngayNhan, $ngayTra) {
                $p->bao_gia = $pricing->tinhGiaTungDem($p, $ngayNhan, $ngayTra);
                return $p;
            });
        }

        // Danh mục khám phá độc lập với kết quả còn trống theo ngày.
        $catalog = Phong::where('dang_mo_ban', true);
        $featured = (clone $catalog)->with('loaiPhong')->withAvg('danhGiasCongKhai as danh_gias_avg_so_sao', 'so_sao')
            ->orderBy('id')->take(16)->get();
        $roomStats = (clone $catalog)->selectRaw('khu_vuc, COUNT(*) as total, MIN(gia_co_ban) as min_price')
            ->groupBy('khu_vuc')->get()->keyBy('khu_vuc');
        $reviewQuery = DanhGia::congKhai()->whereHas('phong', fn ($q) => $q->where('dang_mo_ban', true));
        $reviewStats = (clone $reviewQuery)->selectRaw('so_sao, COUNT(*) as total')->groupBy('so_sao')->pluck('total', 'so_sao');
        $reviewCount = (int) $reviewStats->sum();
        $reviewAverage = $reviewCount ? $reviewStats->reduce(fn ($sum, $count, $stars) => $sum + $count * $stars, 0) / $reviewCount : null;
        $recentReviews = (clone $reviewQuery)->with(['nguoiDung:id,ho_ten', 'phong:id,ten_phong'])
            ->latest('updated_at')->latest('id')->take(12)->get();
        $coupons = MaGiamGia::where('dang_hoat_dong', true)->whereColumn('da_dung', '<', 'so_luot_toi_da')
            ->whereDate('bat_dau', '<=', now())->whereDate('ket_thuc', '>=', now())->orderBy('so_dem_toi_thieu')->get();

        return view('rooms.index', [
            'featured' => $featured, 'roomStats' => $roomStats, 'reviewStats' => $reviewStats,
            'reviewCount' => $reviewCount, 'reviewAverage' => $reviewAverage, 'recentReviews' => $recentReviews, 'coupons' => $coupons,
            'phongs'    => $phongs,
            'tienNghis' => TienNghi::orderBy('ten')->get(),
            'ngayNhan'  => is_string($ngayNhan) ? $ngayNhan : $macDinh['ngay_nhan'],
            'ngayTra'   => is_string($ngayTra) ? $ngayTra : $macDinh['ngay_tra'],
            'hopLe'     => $hopLe,
            'filters'   => $filters,
        ])->withErrors($validator);
    }

    public function show(Phong $phong, Request $request, PricingService $pricing, AvailabilityService $availability)
    {
        $macDinh = StayRules::macDinh();
        $ngayNhan = $request->input('ngay_nhan', $macDinh['ngay_nhan']);
        $ngayTra  = $request->input('ngay_tra', $macDinh['ngay_tra']);

        $validator = Validator::make(['ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra], StayRules::rules());
        $validator->after(fn($v) => StayRules::kiemTraSoDem($v, ['ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra]));
        if ($validator->fails()) {
            // Quay về ngày mặc định nhưng vẫn báo lỗi để khách biết vì sao
            $ngayNhan = $macDinh['ngay_nhan'];
            $ngayTra  = $macDinh['ngay_tra'];
        }

        abort_unless($phong->dang_mo_ban, 404);

        $phong->load(['loaiPhong', 'tienNghis', 'gallery']);
        $danhGias = $phong->danhGiasCongKhai()->with('nguoiDung:id,ho_ten')->latest()->take(10)->get();

        return view('rooms.show', [
            'phong'    => $phong,
            'soKhachGoiY' => max(1, min($phong->so_khach_toi_da, (filter_var($request->input('so_khach', 2), FILTER_VALIDATE_INT) ?: 2))),
            'baoGia'   => $pricing->tinhGiaTungDem($phong, $ngayNhan, $ngayTra),
            'ngayNhan' => $ngayNhan,
            'ngayTra'  => $ngayTra,
            'danhGias' => $danhGias,
            'conTrong' => $availability->conTrong($phong->id, $ngayNhan, $ngayTra),
            'daLuu'    => $request->user()?->savedRooms()->where('phong.id', $phong->id)->exists() ?? false,
            'diemTb'   => $phong->danhGiasCongKhai()->avg('so_sao'),
        ])->withErrors($validator);
    }
}
