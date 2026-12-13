<?php

namespace App\Http\Controllers;

use App\Models\DatPhong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceptionController extends Controller
{
    private const TABS = [
        'dang_xu_ly'   => 'Đang xử lý',
        'den_hom_nay'  => 'Nhận phòng hôm nay',
        'tra_hom_nay'  => 'Trả phòng hôm nay',
        'cho_coc'      => 'Chờ cọc',
        'tat_ca'       => 'Tất cả',
    ];

    public function index(Request $request)
    {
        $data = $request->validate([
            'tab' => ['nullable', 'in:' . implode(',', array_keys(self::TABS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $data['tab'] ?? 'dang_xu_ly';
        $homNay = now()->toDateString();

        $query = DatPhong::query()->with([
            'chiTiet.phong:id,ma_phong,ten_phong',
            'nguoiDung:id,email',
            'thanhToanConLai'
        ]);

        match ($tab) {
            'dang_xu_ly' => $query->whereIn(
                'trang_thai',
                DatPhong::TRANG_THAI_HIEU_LUC
            ),
            'den_hom_nay' => $query
                ->where('trang_thai', 'da_xac_nhan')
                ->whereHas('chiTiet', fn($q) =>
                    $q->where('ngay_nhan', '<=', $homNay)
                ),
            'tra_hom_nay' => $query
                ->where('trang_thai', 'da_nhan_phong')
                ->whereHas('chiTiet', fn($q) =>
                    $q->where('ngay_tra', '<=', $homNay)
                ),
            'cho_coc' => $query->where('trang_thai', 'cho_coc'),
            default => null,
        };

        if ($kw = trim((string) ($data['q'] ?? ''))) {
            $query->where(function ($q) use ($kw) {
                $q->where('ma_don', 'like', "%{$kw}%")
                  ->orWhere('ten_khach', 'like', "%{$kw}%")
                  ->orWhere('sdt_khach', 'like', "%{$kw}%");
            });
        }

        $dons = $query
            ->orderBy(
                DB::table('chi_tiet_dat_phong')
                    ->select('ngay_nhan')
                    ->whereColumn('dat_phong_id', 'dat_phong.id')
                    ->limit(1)
            )
            ->paginate(15)
            ->withQueryString();

        return view('reception.index', [
            'dons' => $dons,
            'tab' => $tab,
            'tabs' => self::TABS,
            'q' => $data['q'] ?? '',
            'homNay' => $homNay,
        ]);
    }

    public function updateStatus(DatPhong $datPhong, Request $request)
    {
        $data = $request->validate([
            'trang_thai' => 'required|in:da_xac_nhan,da_nhan_phong,da_tra_phong',
            'kenh' => 'nullable|in:tien_mat,vietqr,momo',
            'ma_giao_dich_momo' => [
                'nullable',
                'string',
                'regex:/^[A-Za-z0-9-]{6,50}$/'
            ],
        ]);

        $next = $data['trang_thai'];

        if (
            app()->environment('production') &&
            (
                ($data['kenh'] ?? 'tien_mat') === 'vietqr' ||
                (
                    ($data['kenh'] ?? 'tien_mat') === 'momo' &&
                    !\App\Support\MomoQr::manualAllowed()
                )
            )
        ) {
            return redirect()->route('reception.index')->withErrors([
                'status' => 'Kênh đối soát thủ công này chưa được phép trên hosting.'
            ]);
        }

        $loi = DB::transaction(function () use ($datPhong, $next, $data) {

            // Khóa dòng đơn để tránh cập nhật đồng thời.
            $don = DatPhong::whereKey($datPhong->id)
                ->lockForUpdate()
                ->firstOrFail();

            $chuyenHopLe = [
                'cho_coc' => 'da_xac_nhan',
                'da_xac_nhan' => 'da_nhan_phong',
                'da_nhan_phong' => 'da_tra_phong'
            ];

            if (($chuyenHopLe[$don->trang_thai] ?? null) !== $next) {
                return 'Bước chuyển trạng thái không hợp lệ (đơn đang ở "' .
                    $don->nhan_trang_thai . '").';
            }

            // Đơn VNPay chỉ xác nhận qua cổng thanh toán.
            if (
                $next === 'da_xac_nhan' &&
                $don->phuong_thuc_coc === 'vnpay_qr'
            ) {
                return 'Đơn cọc online sẽ tự xác nhận khi cổng thanh toán báo thành công. Chỉ xác nhận trực tiếp với đơn cọc tại quầy hoặc chuyển khoản.';
            }

            // Kiểm tra ngày nhận phòng.
            if ($next === 'da_nhan_phong') {
                $ngayNhan = $don->chiTiet()->value('ngay_nhan');

                if ($ngayNhan > now()->toDateString()) {
                    return "Chưa đến ngày nhận phòng ({$ngayNhan}).";
                }
            }

            // Chỉ trả phòng khi đã thanh toán đủ tiền.
            if ($next === 'da_tra_phong' && $don->tienConLai() > 0) {
                $daThu = (int) $don->thanhToanConLai()->sum('so_tien');

                if ($daThu < $don->tienConLai()) {
                    return 'Chưa thanh toán đủ tiền. Vui lòng thu phần còn lại trước khi trả phòng.';
                }
            }

            // Xác nhận tiền cọc.
            if ($next === 'da_xac_nhan') {
                $kenh = $data['kenh'] ?? 'tien_mat';

                if (
                    ($don->phuong_thuc_coc === 'momo_qr')
                    !== ($kenh === 'momo')
                ) {
                    return 'Chọn đúng phương thức cọc của đơn.';
                }

                if (
                    $kenh === 'momo' &&
                    !$don->created_at->copy()
                        ->addMinutes((int) config('homestay.het_han_coc_phut'))
                        ->isFuture()
                ) {
                    return 'Đơn đã hết hạn giữ phòng. Đối soát và xử lý hoàn tiền ngoài hệ thống nếu đã nhận tiền; không xác nhận lại đơn.';
                }

                $loiThu = $this->ghiNhanThuTien(
                    $don,
                    'COC',
                    $kenh,
                    (int) $don->tien_coc,
                    $data['ma_giao_dich_momo'] ?? null
                );

                if ($loiThu) {
                    return $loiThu;
                }
            }

            // Cập nhật trạng thái đơn.
            $don->update(['trang_thai' => $next]);

            return null;
        });

        if ($loi) {
            return redirect()->route('reception.index')->withErrors(['status' => $loi]);
        }

        return redirect()->route('reception.index')->with(
            'success',
            "Đã cập nhật trạng thái đơn {$datPhong->ma_don}."
        );
    }

    public function thuTienConLai(DatPhong $datPhong, Request $request)
    {
        $data = $request->validate([
            'kenh' => 'required|in:tien_mat,vietqr,momo',
            'ma_giao_dich_momo' => [
                'nullable',
                'string',
                'regex:/^[A-Za-z0-9-]{6,50}$/'
            ],
        ]);

        $kenh = $data['kenh'];

        if (
            app()->environment('production') &&
            (
                $kenh === 'vietqr' ||
                (
                    $kenh === 'momo' &&
                    !\App\Support\MomoQr::manualAllowed()
                )
            )
        ) {
            return redirect()->route('reception.index')->withErrors([
                'status' => 'Kênh đối soát thủ công này chưa được phép trên hosting.'
            ]);
        }

        $loi = DB::transaction(function () use ($datPhong, $kenh, $data) {

            $don = DatPhong::whereKey($datPhong->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Chỉ thu tiền sau khi nhận phòng.
            if ($don->trang_thai !== 'da_nhan_phong') {
                return 'Chỉ thu phần còn lại sau khi nhận phòng và trước khi trả phòng.';
            }

            // Ngăn thanh toán trùng.
            if (
                $don->thanhToanConLai()->exists() ||
                $don->tienConLai() === 0
            ) {
                return 'Đơn không còn khoản phải thu.';
            }

            return $this->ghiNhanThuTien(
                $don,
                'CONLAI',
                $kenh,
                $don->tienConLai(),
                $data['ma_giao_dich_momo'] ?? null
            );
        });

        if ($loi) {
            return redirect()->route('reception.index')->withErrors(['status' => $loi]);
        }

        return redirect()->route('reception.index')->with(
            'success',
            "Đã ghi nhận phần còn lại của đơn {$datPhong->ma_don}."
        );
    }

    private function ghiNhanThuTien(
        DatPhong $don,
        string $khoan,
        string $kenh,
        int $soTien,
        ?string $maMomo = null
    ): ?string {

        if ($kenh === 'momo' && !$maMomo) {
            return 'Nhập mã giao dịch MoMo thực nhận để đối soát.';
        }

        $thamChieu = $kenh === 'momo'
            ? 'MOMO-' . strtoupper($maMomo)
            : $khoan . ' ' . $don->ma_don;

        try {
            // Mã tham chiếu UNIQUE giúp chống thanh toán lặp.
            $don->giaoDichs()->create([
                'cong_thanh_toan' => $kenh .
                    ($khoan === 'COC' ? '_coc' : '_con_lai'),

                'ma_tham_chieu' => $thamChieu,

                'ma_giao_dich_cong' => $kenh === 'momo'
                    ? $maMomo
                    : null,

                'so_tien' => $soTien,

                'trang_thai' => 'thanh_cong',

                'thanh_toan_luc' => now(),
            ]);

        } catch (\Illuminate\Database\QueryException $e) {

            if (
                $kenh === 'momo' &&
                (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {
                return 'Mã giao dịch MoMo đã được ghi nhận. Không sử dụng lại.';
            }

            throw $e;
        }

        return null;
    }
}