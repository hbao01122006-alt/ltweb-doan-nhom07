<?php

namespace App\Services;

use App\Models\DatPhong;
use App\Models\GiaoDichThanhToan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VnPaySandboxService
{
    public const SANDBOX_URLS = [
        'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
        'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    ];

    public static function configured(): bool
    {
        $cfg = config('homestay.vnpay');
        $secret = trim((string) ($cfg['hash_secret'] ?? ''));
        $return = (string) ($cfg['return_url'] ?? '');
        return preg_match('/^[A-Za-z0-9]{8}$/D', (string) ($cfg['tmn_code'] ?? '')) === 1
            && $secret !== '' && !str_contains($secret, '<') && !str_contains($secret, '>')
            && in_array($cfg['url'] ?? '', self::SANDBOX_URLS, true)
            && $return !== '' && (!app()->environment('production')
                || (str_starts_with((string) config('app.url'), 'https://')
                    && $return === rtrim((string) config('app.url'), '/') . '/thanh-toan/vnpay-return'));
    }

    /**
     * Tạo URL chuyển hướng sang cổng VNPay Sandbox (hỗ trợ cả VNPAYQR) với chữ ký HMAC-SHA512.
     *
     * Chống thu cọc nhiều lần cho cùng một đơn:
     *  - khóa dòng đơn để hai lần bấm đồng thời không tạo hai giao dịch;
     *  - đơn đã có giao dịch VNPay thành công thì không cho tạo thêm;
     *  - còn giao dịch "khoi_tao" chưa hết hạn thì DÙNG LẠI đúng mã giao dịch (vnp_TxnRef) đó,
     *    nên cổng VNPay tự từ chối thanh toán lần hai trên cùng một mã.
     *
     * @throws \DomainException khi đơn không thể thanh toán thêm (thông báo hiển thị cho khách)
     */
    public function taoUrlThanhToanCoc(DatPhong $don, string $clientIp): string
    {
        if (!self::configured()) {
            throw new \DomainException('Chưa cấu hình đúng VNPay Sandbox.');
        }
        $cfg = config('homestay.vnpay');
        $hetHanPhut = (int) ($cfg['het_han_phut'] ?? 15);

        $gd = DB::transaction(function () use ($don, $hetHanPhut) {
            $donKhoa = DatPhong::whereKey($don->id)->lockForUpdate()->firstOrFail();
            if ($donKhoa->trang_thai !== 'cho_coc' || $donKhoa->phuong_thuc_coc !== 'vnpay_qr') {
                throw new \DomainException('Đơn không còn ở trạng thái chờ cọc.');
            }

            if (!$donKhoa->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture()) {
                throw new \DomainException('Đơn đã hết hạn giữ phòng. Không thanh toán thêm.');
            }

            $cuaDon = GiaoDichThanhToan::where('dat_phong_id', $donKhoa->id)->where('cong_thanh_toan', 'vnpay');

            if ((clone $cuaDon)->where('trang_thai', 'thanh_cong')->exists()) {
                throw new \DomainException('Đơn này đã có giao dịch cọc thành công, hệ thống đang xác nhận. Vui lòng không thanh toán lại.');
            }

            $dangCho = (clone $cuaDon)->where('trang_thai', 'khoi_tao')
                ->where('so_tien', $donKhoa->tien_coc)
                ->where('created_at', '>=', now()->subMinutes($hetHanPhut))
                ->latest('id')->first();

            return $dangCho ?? GiaoDichThanhToan::create([
                'dat_phong_id'    => $donKhoa->id,
                'cong_thanh_toan' => 'vnpay',
                'ma_tham_chieu'   => $donKhoa->ma_don . '_' . Str::random(16),
                'so_tien'         => $donKhoa->tien_coc,
                'trang_thai'      => 'khoi_tao',
            ]);
        });

        // Ngày tạo/hết hạn lấy từ giao dịch để URL của cùng một mã giao dịch luôn nhất quán
        $tao = $gd->created_at->copy()->setTimezone('Asia/Ho_Chi_Minh');

        $params = [
            'vnp_Version'    => '2.1.0',
            'vnp_TmnCode'    => $cfg['tmn_code'],
            'vnp_Amount'     => $gd->so_tien * 100, // VNPay nhân 100
            'vnp_Command'    => 'pay',
            'vnp_CreateDate' => $tao->format('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => $clientIp,
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => "Dat coc 30 phan tram don homestay {$don->ma_don}",
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $cfg['return_url'],
            'vnp_TxnRef'     => $gd->ma_tham_chieu,
            'vnp_ExpireDate' => $tao->copy()->addMinutes($hetHanPhut)->format('YmdHis'),
        ];

        $hashData = $this->chuoiKyTen($params);
        $secureHash = hash_hmac('sha512', $hashData, (string) $cfg['hash_secret']);

        return $cfg['url'] . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;
    }

    /**
     * Kiểm tra chữ ký HMAC-SHA512 của tham số VNPay gửi về (dùng cho cả Return URL và IPN).
     */
    public function chuKyHopLe(array $input): bool
    {
        $nhan = $input['vnp_SecureHash'] ?? null;
        $secret = (string) config('homestay.vnpay.hash_secret');
        $merchant = (string) config('homestay.vnpay.tmn_code');
        if (!is_string($nhan) || !preg_match('/^[a-f0-9]{128}$/i', $nhan)
            || $secret === '' || $merchant === '' || ($input['vnp_TmnCode'] ?? null) !== $merchant) {
            return false;
        }
        $kiem = array_filter(
            $input,
            fn($k) => str_starts_with((string) $k, 'vnp_') && !in_array($k, ['vnp_SecureHash', 'vnp_SecureHashType'], true),
            ARRAY_FILTER_USE_KEY
        );
        foreach ($kiem as $value) {
            if (!is_scalar($value)) {
                return false;
            }
        }

        $expected = hash_hmac('sha512', $this->chuoiKyTen($kiem), $secret);

        return hash_equals($expected, $nhan);
    }

    /**
     * Xử lý IPN từ cổng VNPay: kiểm tra chữ ký -> tìm giao dịch -> đối chiếu số tiền -> cập nhật idempotent.
     */
    public function xuLyIpn(array $input): array
    {
        if (!$this->chuKyHopLe($input)) {
            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }

        $gd = GiaoDichThanhToan::where('cong_thanh_toan', 'vnpay')->where('ma_tham_chieu', $input['vnp_TxnRef'] ?? '')->first();
        if (!$gd) {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }
        if ((string) ($input['vnp_Amount'] ?? '') !== (string) ($gd->so_tien * 100)) {
            return ['RspCode' => '04', 'Message' => 'Invalid amount'];
        }

        DB::transaction(function () use ($gd, $input, &$daXuLy) {
            // Khóa dòng ĐƠN trước, rồi mới khóa dòng giao dịch: hai IPN của hai giao dịch khác nhau
            // cho cùng một đơn phải xử lý lần lượt để phát hiện được khoản thanh toán thừa.
            $don = DatPhong::whereKey($gd->dat_phong_id)->lockForUpdate()->first();
            // Khóa dòng giao dịch: IPN có thể được cổng gọi lặp lại / song song
            $gd = GiaoDichThanhToan::whereKey($gd->id)->lockForUpdate()->first();
            if ($gd->trang_thai !== 'khoi_tao') {
                $daXuLy = true;
                return;
            }

            $ok = ($input['vnp_ResponseCode'] ?? '') === '00' && ($input['vnp_TransactionStatus'] ?? '') === '00';
            $daCoGiaoDichKhac = $ok && GiaoDichThanhToan::where('dat_phong_id', $gd->dat_phong_id)
                ->where('cong_thanh_toan', 'vnpay')->where('trang_thai', 'thanh_cong')
                ->whereKeyNot($gd->id)->exists();

            $gd->update([
                'trang_thai'        => $ok ? 'thanh_cong' : 'that_bai',
                'ma_giao_dich_cong' => $input['vnp_TransactionNo'] ?? null,
                'du_lieu_ipn'       => $input,
                'thanh_toan_luc'    => $ok ? now() : null,
            ]);

            if (!$ok) {
                return;
            }

            $lyDo = null;
            if ($daCoGiaoDichKhac) {
                // Khách đã thanh toán thành công hai giao dịch khác nhau cho cùng một đơn: giữ giao dịch đầu, hoàn giao dịch sau.
                $lyDo = 'Thanh toán trùng: đơn đã có giao dịch cọc VNPay thành công khác.';
            } elseif (!$don || $don->phuong_thuc_coc !== 'vnpay_qr' || !$don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture()) {
                $lyDo = 'Da nhan thanh toan sau han giu phong hoac sai phuong thuc; can doi soat hoan tien.';
            } elseif (DatPhong::whereKey($gd->dat_phong_id)->where('trang_thai', 'cho_coc')->update(['trang_thai' => 'da_xac_nhan']) === 0) {
                // Khách trả tiền nhưng đơn đã bị hủy/hết hạn trước đó: không tự mở lại đơn (phòng có thể đã có người khác đặt).
                $lyDo = 'Đã nhận tiền nhưng đơn không còn ở trạng thái chờ cọc (đã hủy hoặc hết hạn).';
            }

            if ($lyDo) {
                $gd->update(['can_hoan_tien' => true, 'ly_do_can_hoan' => $lyDo]);
                Log::warning('VNPay: khoản thanh toán cần hoàn tiền', [
                    'dat_phong_id' => $gd->dat_phong_id, 'ma_tham_chieu' => $gd->ma_tham_chieu, 'so_tien' => $gd->so_tien, 'ly_do' => $lyDo,
                ]);
            }
        });

        return $daXuLy ?? false
            ? ['RspCode' => '02', 'Message' => 'Order already confirmed']
            : ['RspCode' => '00', 'Message' => 'Confirm Success'];
    }

    /** Chuỗi khóa=giá trị đã sắp xếp theo khóa, mã hóa urlencode (RFC1738) – đúng cách VNPay tính chữ ký. */
    private function chuoiKyTen(array $params): string
    {
        ksort($params);
        return http_build_query($params, '', '&', PHP_QUERY_RFC1738);
    }
}
