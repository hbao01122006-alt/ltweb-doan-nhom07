<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\DatPhong;
use App\Services\BookingService;
use App\Services\IcalService;
use Illuminate\Http\Request;
use RuntimeException;

class BookingController extends Controller
{
    public function myBookings(Request $request)
    {
        $filters = $request->validate([
            'trang_thai' => ['nullable', 'in:' . implode(',', array_keys(DatPhong::NHAN_TRANG_THAI))],
            'ma_don' => ['nullable', 'string', 'max:24'],
        ]);

        $dons = DatPhong::with(['chiTiet.phong', 'giaoDichs'])
            ->where('nguoi_dung_id', $request->user()->id)
            ->when($filters['trang_thai'] ?? null, fn ($query, $status) => $query->where('trang_thai', $status))
            ->when($filters['ma_don'] ?? null, fn ($query, $code) => $query->where('ma_don', $code))
            ->latest('id')
            ->paginate(10)->withQueryString();

        $daDanhGia = \App\Models\DanhGia::where('nguoi_dung_id', $request->user()->id)->get()->keyBy('dat_phong_id');

        return view('bookings.index', compact('dons', 'daDanhGia', 'filters'));
    }

    public function show(DatPhong $datPhong, Request $request)
    {
        abort_if($datPhong->nguoi_dung_id !== $request->user()->id, 403);

        return view('bookings.show', ['don' => $datPhong->load('chiTiet.phong', 'thanhToanConLai')]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookingService)
    {
        try {
            $don = $bookingService->taoDonDatPhong($request->user()->id, $request->validated());
            return (in_array($don->phuong_thuc_coc, ['momo_qr','vnpay_qr'], true) ? redirect()->route('bookings.show', $don) : redirect()->route('bookings.mine'))
                ->with('success', "Đã tạo đơn {$don->ma_don}. Vui lòng thanh toán cọc " . number_format($don->tien_coc) . ' ₫ (30%) trong ' . config('homestay.het_han_coc_phut') . ' phút để giữ phòng.');
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }
    }

    public function cancel(DatPhong $datPhong, Request $request, BookingService $bookingService)
    {
        abort_if($datPhong->nguoi_dung_id !== $request->user()->id, 403);

        try {
            $don = $bookingService->huyDon($datPhong, 'Khách hủy đơn');
        } catch (RuntimeException $e) {
            return back()->withErrors(['huy' => $e->getMessage()]);
        }

        return back()->with('success', "Đã hủy đơn {$don->ma_don}. Tiền hoàn cọc theo chính sách: " . number_format($don->tien_hoan_coc) . ' ₫.');
    }

    public function downloadIcal(DatPhong $datPhong, Request $request, IcalService $ical)
    {
        abort_if($datPhong->nguoi_dung_id !== $request->user()->id, 403);
        abort_if($datPhong->trang_thai === 'da_huy', 404);

        return response($ical->taoNoiDungIcs($datPhong), 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=homestay-{$datPhong->ma_don}.ics",
        ]);
    }
}
