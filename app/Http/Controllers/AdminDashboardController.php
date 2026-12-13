<?php

namespace App\Http\Controllers;

use App\Models\DongPhong;
use App\Models\GiaDacBiet;
use App\Models\Phong;
use App\Services\CalendarService;
use App\Services\ClosureService;
use App\Services\StatisticsService;
use App\Services\RevenueWorkbook;
use App\Support\DateRange;
use Illuminate\Http\Request;
use RuntimeException;

class AdminDashboardController extends Controller
{
    public function index(Request $request, StatisticsService $thongKe)
    {
        [$tuNgay,$denNgay,$ngaySau] = $this->reportDates($request);

        $counts = \App\Models\DatPhong::selectRaw('trang_thai, COUNT(*) as total')->groupBy('trang_thai')->pluck('total','trang_thai');
        $pendingSupport = \App\Models\YeuCauHoTro::where('trang_thai','!=','da_giai_quyet')->count();
        $activeCoupons = \App\Models\MaGiamGia::where('dang_hoat_dong',true)->whereColumn('da_dung','<','so_luot_toi_da')->whereDate('bat_dau','<=',now())->whereDate('ket_thuc','>=',now())->count();
        $recentOrders = \App\Models\DatPhong::latest()->limit(6)->get();
        return view('admin.dashboard', compact('tuNgay', 'denNgay','counts','pendingSupport','activeCoupons','recentOrders') + $thongKe->theoKhoangNgay($tuNgay, $ngaySau));
    }

    private function reportDates(Request $request): array
    {
        $data = $request->validate([
            'nam' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'tu_ngay' => ['nullable', 'required_with:den_ngay', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
            'den_ngay' => ['nullable', 'required_with:tu_ngay', 'date_format:Y-m-d', 'after_or_equal:tu_ngay', 'before_or_equal:2100-12-31'],
        ]);
        $nam = $data['nam'] ?? (int) now()->year;
        $tuNgay = $data['tu_ngay'] ?? sprintf('%04d-01-01', $nam);
        $denNgay = $data['den_ngay'] ?? sprintf('%04d-12-31', $nam);
        $ngaySau = (new \DateTimeImmutable($denNgay))->modify('+1 day')->format('Y-m-d');

        return [$tuNgay,$denNgay,$ngaySau];
    }

    public function export(Request $request, StatisticsService $thongKe, RevenueWorkbook $workbook)
    {
        [$start,$end,$exclusive] = $this->reportDates($request);
        $stats=$thongKe->theoKhoangNgay($start,$exclusive);
        return response($workbook->build($stats,$start,$end),200,[
            'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'=>'attachment; filename="doanh-thu-'.$start.'-'.$end.'.xlsx"',
            'Cache-Control'=>'private, no-store',
        ]);
    }

    /** Lịch phòng dạng tháng của một phòng (cùng form đóng phòng). */
    public function calendar(Request $request, CalendarService $lich)
    {
        $data = $request->validate([
            'phong_id' => ['nullable', 'integer', 'exists:phong,id'],
            'thang'    => ['nullable', 'date_format:Y-m'],
        ]);

        $phongs = Phong::orderBy('ma_phong')->get(['id', 'ma_phong', 'ten_phong']);
        $phong = isset($data['phong_id']) ? Phong::findOrFail($data['phong_id']) : Phong::orderBy('ma_phong')->firstOrFail();
        $thang = $data['thang'] ?? now()->format('Y-m');

        return view('admin.calendar', [
            'phongs' => $phongs,
            'phong'  => $phong,
            'lich'   => $lich->thang($phong, $thang),
        ]);
    }

    public function storeClosure(Request $request, ClosureService $dong)
    {
        $data = $request->validate([
            'phong_id' => ['required', 'integer', 'exists:phong,id'],
            'tu_ngay'  => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after:tu_ngay'],
            'ly_do'    => ['required', 'string', 'max:255'],
        ]);

        try {
            $dong->dongPhong($data['phong_id'], $data['tu_ngay'], $data['den_ngay'], $data['ly_do'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['dong_phong' => $e->getMessage()]);
        }

        return redirect()->route('admin.calendar', ['phong_id' => $data['phong_id'], 'thang' => substr($data['tu_ngay'], 0, 7)])
            ->with('success', 'Đã đóng phòng để sửa chữa. Phòng sẽ không xuất hiện trong kết quả tìm kiếm cho các ngày này.');
    }

    public function destroyClosure(DongPhong $dongPhong)
    {
        $phongId = $dongPhong->phong_id;
        $thang = substr($dongPhong->tu_ngay, 0, 7);
        $dongPhong->delete();

        return redirect()->route('admin.calendar', ['phong_id' => $phongId, 'thang' => $thang])->with('success', 'Đã mở lại phòng.');
    }

    public function specialPrices()
    {
        return view('admin.special-prices', [
            'phongs' => Phong::orderBy('ma_phong')->get(['id', 'ma_phong', 'ten_phong']),
            'gias'   => GiaDacBiet::with('phong:id,ma_phong')->where('ngay', '>=', now()->subDays(7)->toDateString())->orderBy('ngay')->paginate(20),
        ]);
    }

    public function storeSpecialPrice(Request $request)
    {
        $data = $request->validate([
            'phong_id'    => ['nullable', 'integer', 'exists:phong,id'],
            'tu_ngay'     => ['required', 'date_format:Y-m-d'],
            'den_ngay'    => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'ten_dip'     => ['required', 'string', 'max:120'],
            'he_so'       => ['nullable', 'numeric', 'min:0.5', 'max:5', 'required_without:gia_co_dinh'],
            'gia_co_dinh' => ['nullable', 'integer', 'min:50000', 'max:100000000', 'required_without:he_so'],
        ]);

        $den = $data['den_ngay'] ?? $data['tu_ngay'];
        if (DateRange::nights($data['tu_ngay'], $den) > 30) {
            return back()->withInput()->withErrors(['den_ngay' => 'Mỗi lần lưu tối đa 31 ngày.']);
        }

        $dem = 0;
        foreach (DateRange::eachDate($data['tu_ngay'], date('Y-m-d', strtotime($den . ' +1 day'))) as $ngay) {
            GiaDacBiet::updateOrCreate(
                ['phong_id' => $data['phong_id'] ?? null, 'ngay' => $ngay],
                ['ten_dip' => $data['ten_dip'], 'he_so' => $data['he_so'] ?? null, 'gia_co_dinh' => $data['gia_co_dinh'] ?? null]
            );
            $dem++;
        }

        return back()->with('success', "Đã lưu giá đặc biệt cho {$dem} ngày. Đơn đặt mới sẽ tính theo giá này (đơn cũ giữ nguyên giá đã lưu).");
    }

    public function destroySpecialPrice(GiaDacBiet $giaDacBiet)
    {
        $giaDacBiet->delete();
        return back()->with('success', 'Đã xóa giá đặc biệt.');
    }
}
