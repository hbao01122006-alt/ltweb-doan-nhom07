<?php

namespace App\Http\Controllers;

use App\Models\DatPhong;
use App\Services\VnPaySandboxService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function momoQr(DatPhong $datPhong, Request $request)
    {
        abort_unless((int) $datPhong->nguoi_dung_id === (int) $request->user()->id, 403);
        abort_unless(\App\Support\MomoQr::canShow($datPhong), 404);
        return response()->file(\App\Support\MomoQr::path(), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function payWithVnPay(DatPhong $datPhong, Request $request, VnPaySandboxService $vnpay)
    {
        abort_if($datPhong->nguoi_dung_id !== $request->user()->id, 403);
        abort_if($datPhong->trang_thai !== 'cho_coc', 400, 'Đơn không ở trạng thái chờ cọc.');
        abort_if($datPhong->phuong_thuc_coc !== 'vnpay_qr', 400, 'Đơn này chọn cọc tại quầy hoặc chuyển khoản.');
        abort_unless(VnPaySandboxService::configured(), 503, 'Chưa cấu hình đúng VNPay Sandbox.');

        try {
            $url = $vnpay->taoUrlThanhToanCoc($datPhong, $request->ip());
        } catch (\DomainException $e) {
            return redirect()->route('bookings.mine')->with('error', $e->getMessage());
        }

        return redirect()->away($url);
    }

    /**
     * Khách được cổng đưa về đây sau khi thanh toán. Chỉ hiển thị kết quả nếu chữ ký hợp lệ;
     * trạng thái đơn do IPN (máy chủ - máy chủ) quyết định, không do tham số trên URL này.
     */
    public function vnpayReturn(Request $request, VnPaySandboxService $vnpay)
    {
        if (!$vnpay->chuKyHopLe($request->query())) {
            return redirect()->route('bookings.mine')->with('error', 'Dữ liệu trả về từ cổng thanh toán không hợp lệ.');
        }

        $ok = $request->query('vnp_ResponseCode') === '00' && $request->query('vnp_TransactionStatus') === '00';
        return redirect()->route('bookings.mine')->with(
            $ok ? 'success' : 'error',
            $ok ? 'Cổng thanh toán báo thành công. Đơn sẽ chuyển sang "Đã xác nhận" ngay khi hệ thống nhận được xác nhận từ cổng.'
                : 'Thanh toán chưa hoàn tất hoặc đã bị hủy.'
        );
    }

    public function vnpayIpn(Request $request, VnPaySandboxService $vnpay)
    {
        return response()->json($vnpay->xuLyIpn($request->query()));
    }
}
