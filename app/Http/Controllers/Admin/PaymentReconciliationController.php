<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GiaoDichThanhToan;
use Illuminate\Http\Request;

/**
 * Đối soát thanh toán VNPay: danh sách khoản tiền đã nhận nhưng cần hoàn cho khách
 * (thanh toán trùng một đơn, hoặc tiền về khi đơn đã hủy/hết hạn) và ghi nhận đã hoàn.
 */
class PaymentReconciliationController extends Controller
{
    public function index()
    {
        $canHoan = GiaoDichThanhToan::with('datPhong:id,ma_don,ten_khach,sdt_khach,trang_thai')
            ->where('can_hoan_tien', true)->whereNull('da_hoan_tien_luc')->orderBy('thanh_toan_luc')->get();
        $daHoan = GiaoDichThanhToan::with('datPhong:id,ma_don,ten_khach')
            ->where('can_hoan_tien', true)->whereNotNull('da_hoan_tien_luc')->latest('da_hoan_tien_luc')->limit(20)->get();

        return view('admin.payments.reconciliation', ['canHoan' => $canHoan, 'daHoan' => $daHoan]);
    }

    public function markRefunded(Request $request, GiaoDichThanhToan $giaoDich)
    {
        abort_unless($giaoDich->can_hoan_tien && $giaoDich->da_hoan_tien_luc === null, 404);

        $data = $request->validate(['ghi_chu_hoan_tien' => ['required', 'string', 'max:255']]);
        $giaoDich->update(['da_hoan_tien_luc' => now(), 'ghi_chu_hoan_tien' => $data['ghi_chu_hoan_tien']]);

        return back()->with('success', "Đã ghi nhận hoàn tiền cho giao dịch {$giaoDich->ma_tham_chieu}.");
    }
}
