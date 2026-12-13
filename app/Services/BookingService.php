<?php

namespace App\Services;

use App\Models\ChiTietDatPhong;
use App\Models\DatPhong;
use App\Models\DongPhong;
use App\Models\MaGiamGia;
use App\Models\Phong;
use App\Support\DateRange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BookingService
{
    public const ACTIVE_STATUSES = DatPhong::TRANG_THAI_HIEU_LUC;

    public function __construct(
        private readonly PricingService $pricingService,
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Điểm khó LTW06: đặt phòng trong giao dịch với khóa dòng SELECT ... FOR UPDATE.
     * Hai yêu cầu đặt cùng 1 phòng cùng lúc sẽ xếp hàng tuần tự, chống đặt trùng tuyệt đối.
     */
    public function taoDonDatPhong(int $userId, array $data): DatPhong
    {
        $this->kiemTraNgay($data['ngay_nhan'], $data['ngay_tra']);
        $method = $data['phuong_thuc_coc'] ?? 'tai_quay';
        if (!in_array($method, ['tai_quay', 'vnpay_qr', 'momo_qr'], true)) {
            throw new RuntimeException('Phuong thuc thanh toan khong hop le.');
        }
        if ($method === 'vnpay_qr' && !VnPaySandboxService::configured()) {
            throw new RuntimeException('VNPay Sandbox chua duoc cau hinh. Vui long chon phuong thuc khac.');
        }
        if ($method === 'momo_qr' && !\App\Support\MomoQr::available()) {
            throw new RuntimeException('Thanh toán MoMo đang tạm tắt. Vui lòng chọn phương thức khác.');
        }

        return DB::transaction(function () use ($userId, $data) {
            // 1. Khóa dòng phòng trong giao dịch (giao dịch thứ hai trên cùng phòng phải chờ ở đây)
            $phong = Phong::whereKey($data['phong_id'])->lockForUpdate()->firstOrFail();

            if (!$phong->dang_mo_ban) {
                throw new RuntimeException('Phòng hiện đang tạm ngưng nhận khách.');
            }
            if ($data['so_khach'] > $phong->so_khach_toi_da) {
                throw new RuntimeException("Phòng chỉ chứa tối đa {$phong->so_khach_toi_da} khách.");
            }

            // 2. Kiểm tra lại chồng lấn [ngay_nhan, ngay_tra) với đơn còn hiệu lực (sau khi đã giữ khóa)
            if ($this->availability->donTrung($phong->id, $data['ngay_nhan'], $data['ngay_tra'])->isNotEmpty()) {
                throw new RuntimeException('Phòng đã có khách đặt trong khoảng ngày bạn chọn.');
            }

            // 3. Kiểm tra trùng lịch đóng phòng sửa chữa
            if ($this->availability->dongPhongTrung($phong->id, $data['ngay_nhan'], $data['ngay_tra'])->isNotEmpty()) {
                throw new RuntimeException('Phòng có lịch bảo trì trong khoảng ngày bạn chọn.');
            }

            // 4. Tính giá từng đêm ở máy chủ (không tin tổng tiền gửi từ trình duyệt)
            $tinhGia = $this->pricingService->tinhGiaTungDem($phong, $data['ngay_nhan'], $data['ngay_tra']);
            $tamTinh = $tinhGia['tam_tinh'];
            $tienGiam = 0;
            $maGiamGiaId = null;

            // 5. Mã giảm giá kỳ ở dài ngày (mở rộng): tăng lượt dùng bằng UPDATE có điều kiện (không vượt số lượt tối đa)
            if (!empty($data['ma_giam_gia'])) {
                $ma = MaGiamGia::where('ma', strtoupper(trim($data['ma_giam_gia'])))->first();
                if (!$ma || $tinhGia['so_dem'] < $ma->so_dem_toi_thieu) {
                    throw new RuntimeException($ma
                        ? "Mã {$ma->ma} chỉ áp dụng cho kỳ ở từ {$ma->so_dem_toi_thieu} đêm."
                        : 'Mã giảm giá không tồn tại.');
                }
                $updated = MaGiamGia::whereKey($ma->id)
                    ->where('dang_hoat_dong', true)
                    ->whereColumn('da_dung', '<', 'so_luot_toi_da')
                    ->whereDate('bat_dau', '<=', now())
                    ->whereDate('ket_thuc', '>=', now())
                    ->increment('da_dung');
                if ($updated === 0) {
                    throw new RuntimeException("Mã {$ma->ma} đã hết hạn hoặc hết lượt sử dụng.");
                }
                $maGiamGiaId = $ma->id;
                $tienGiam = (int) round($tamTinh * $ma->phan_tram_giam / 100);
            }

            $tongTien = max(0, $tamTinh - $tienGiam);
            $tienCoc  = (int) round($tongTien * (float) config('homestay.ty_le_coc', 0.30));

            $don = DatPhong::create([
                'ma_don'          => $this->sinhMaDon(),
                'nguoi_dung_id'   => $userId,
                'ma_giam_gia_id'  => $maGiamGiaId,
                'ten_khach'       => $data['ten_khach'],
                'sdt_khach'       => $data['sdt_khach'],
                'so_khach'        => $data['so_khach'],
                'tam_tinh'        => $tamTinh,
                'tien_giam'       => $tienGiam,
                'tong_tien'       => $tongTien,
                'tien_coc'        => $tienCoc,
                'phuong_thuc_coc' => $data['phuong_thuc_coc'] ?? 'tai_quay',
                'trang_thai'      => 'cho_coc',
                'ghi_chu'         => $data['ghi_chu'] ?? null,
            ]);

            ChiTietDatPhong::create([
                'dat_phong_id' => $don->id,
                'phong_id'     => $phong->id,
                'ngay_nhan'    => $data['ngay_nhan'],
                'ngay_tra'     => $data['ngay_tra'],
                'so_dem'       => $tinhGia['so_dem'],
                'gia_tung_dem' => $tinhGia['gia_tung_dem'],
                'thanh_tien'   => $tamTinh,
            ]);

            return $don->load('chiTiet.phong');
        });
    }

    /**
     * Hủy đơn theo chính sách (config/homestay.php): số ngày trước ngày nhận → % cọc được hoàn.
     * Chạy trong giao dịch, khóa dòng đơn để không xung đột với thanh toán/IPN hoặc lễ tân đổi trạng thái cùng lúc.
     */
    public function huyDon(DatPhong $don, string $lyDo = 'Khách yêu cầu hủy'): DatPhong
    {
        return DB::transaction(function () use ($don, $lyDo) {
            $don = DatPhong::whereKey($don->id)->lockForUpdate()->firstOrFail();

            if (!in_array($don->trang_thai, ['cho_coc', 'da_xac_nhan'], true)) {
                throw new RuntimeException('Chỉ có thể hủy đơn ở trạng thái Chờ cọc hoặc Đã xác nhận.');
            }

            $chiTiet = $don->chiTiet()->firstOrFail();
            $soNgayTruocNhan = DateRange::daysBetween(now()->toDateString(), $chiTiet->ngay_nhan);

            $hoanCoc = 0;
            if ($don->trang_thai === 'da_xac_nhan') {
                $hoanCoc = (int) round($don->tien_coc * $this->phanTramHoanCoc($soNgayTruocNhan) / 100);
            }

            $this->danhDauDaHuy($don, $lyDo, $hoanCoc);
            return $don->refresh();
        });
    }

    /** Admin cancellation: preserve history, return recorded deposit in full via manual reconciliation. */
    public function huyBoiQuanTri(DatPhong $don, int $adminId, string $lyDo): DatPhong
    {
        return DB::transaction(function () use ($don, $adminId, $lyDo) {
            $don = DatPhong::whereKey($don->id)->lockForUpdate()->firstOrFail();
            if (!in_array($don->trang_thai, ['cho_coc','da_xac_nhan'], true)) {
                throw new RuntimeException('Chỉ hủy đơn chờ cọc hoặc đã xác nhận; đơn đã nhận/trả phòng phải xử lý riêng.');
            }
            $deposits = $don->giaoDichs()->where('trang_thai','thanh_cong')->whereIn('cong_thanh_toan',['vnpay','vietqr_coc','tien_mat_coc','momo_coc'])
                ->where('can_hoan_tien',false)->whereNull('da_hoan_tien_luc');
            $hoan = (int) (clone $deposits)->sum('so_tien');
            $this->danhDauDaHuy($don, $lyDo, $hoan);
            $don->update(['nguoi_huy_id'=>$adminId]);
            if ($hoan > 0) {
                $deposits->update(['can_hoan_tien'=>true,'ly_do_can_hoan'=>'Quản trị hủy đơn; hoàn lại tiền cọc đã nhận.']);
            }
            return $don->refresh();
        });
    }

    /**
     * Tự hủy các đơn "chờ cọc" quá hạn để trả phòng về kho (nếu không, khách bấm đặt mà không thanh toán sẽ giữ phòng mãi).
     * Gọi bởi lệnh `php artisan homestay:het-han-coc` chạy mỗi 5 phút.
     */
    public function huyDonQuaHanCoc(): int
    {
        $han = now()->subMinutes((int) config('homestay.het_han_coc_phut', 30));
        $ids = DatPhong::where('trang_thai', 'cho_coc')->where('created_at', '<', $han)->pluck('id');
        $soDon = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$soDon) {
                $don = DatPhong::whereKey($id)->lockForUpdate()->first();
                // Có thể vừa được thanh toán (IPN) trong lúc chờ khóa → bỏ qua
                if ($don && $don->trang_thai === 'cho_coc') {
                    $this->danhDauDaHuy($don, 'Quá hạn thanh toán cọc', 0);
                    $soDon++;
                }
            });
        }
        return $soDon;
    }

    public function phanTramHoanCoc(int $soNgayTruocNhan): int
    {
        $bang = (array) config('homestay.chinh_sach_huy', [7 => 100, 3 => 50, 0 => 0]);
        krsort($bang);
        foreach ($bang as $soNgay => $phanTram) {
            if ($soNgayTruocNhan >= (int) $soNgay) {
                return (int) $phanTram;
            }
        }
        return 0;
    }

    private function danhDauDaHuy(DatPhong $don, string $lyDo, int $hoanCoc): void
    {
        $don->update([
            'trang_thai'    => 'da_huy',
            'tien_hoan_coc' => $hoanCoc,
            'ly_do_huy'     => $lyDo,
            'huy_luc'       => now(),
        ]);

        // Đơn không còn hiệu lực → trả lại lượt dùng mã giảm giá (không để mã "cháy" vì đơn đã hủy)
        if ($don->ma_giam_gia_id) {
            MaGiamGia::whereKey($don->ma_giam_gia_id)->where('da_dung', '>', 0)->decrement('da_dung');
        }
    }

    private function kiemTraNgay(string $nhan, string $tra): void
    {
        // Chốt chặn thứ 3 (sau JS và FormRequest) cho các lời gọi không đi qua form, ví dụ từ service/seeder
        $soDem = DateRange::nights($nhan, $tra);
        $max = (int) config('homestay.toi_da_dem', 30);
        if ($soDem < 1 || $soDem > $max) {
            throw new RuntimeException("Kỳ lưu trú phải từ 1 đến {$max} đêm.");
        }
        if ($nhan < now()->toDateString()) {
            throw new RuntimeException('Ngày nhận phòng không được ở quá khứ.');
        }
    }

    private function sinhMaDon(): string
    {
        do {
            $ma = 'DP' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (DatPhong::where('ma_don', $ma)->exists());
        return $ma;
    }
}
