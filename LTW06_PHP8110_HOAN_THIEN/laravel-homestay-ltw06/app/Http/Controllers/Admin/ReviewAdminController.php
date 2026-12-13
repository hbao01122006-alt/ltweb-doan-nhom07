<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use App\Models\NhatKyQuanTri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewAdminController extends Controller
{
    public function index(Request $request)
    {
        $d = $request->validate([
            'q' => 'nullable|string|max:100',
            'sao' => 'nullable|integer|between:1,5',
            'hien_thi' => 'nullable|in:0,1',
        ]);
        $reviews = DanhGia::with(['phong:id,ten_phong,ma_phong','nguoiDung:id,ho_ten,email','kiemDuyetVien:id,ho_ten'])
            ->when(isset($d['sao']), fn ($q) => $q->where('so_sao', $d['sao']))
            ->when(isset($d['hien_thi']), fn ($q) => $q->where('dang_hien_thi', $d['hien_thi']))
            ->when($d['q'] ?? null, fn ($q,$s) => $q->where(fn ($x) => $x->where('nhan_xet','like',"%$s%")
                ->orWhereHas('phong',fn ($p) => $p->where('ten_phong','like',"%$s%"))
                ->orWhereHas('nguoiDung',fn ($u) => $u->where('email','like',"%$s%"))))
            ->latest('updated_at')->latest('id')->paginate(15)->withQueryString();
        $total = DanhGia::count();
        $hidden = DanhGia::where('dang_hien_thi', false)->count();
        $average = DanhGia::congKhai()->avg('so_sao');
        return view('admin.operations.reviews', compact('reviews','total','hidden','average'));
    }

    public function moderate(Request $request, DanhGia $review)
    {
        $d = $request->validate([
            'dang_hien_thi' => 'required|boolean',
            'ly_do_an' => ['nullable', Rule::requiredIf(fn() => !$request->boolean('dang_hien_thi')), 'string', 'min:5', 'max:255'],
        ]);
        DB::transaction(function () use ($request, $review, $d) {
            $locked = DanhGia::whereKey($review->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'dang_hien_thi' => (bool)$d['dang_hien_thi'],
                'ly_do_an' => $d['dang_hien_thi'] ? null : $d['ly_do_an'],
                'kiem_duyet_boi' => $request->user()->id,
                'kiem_duyet_luc' => now(),
            ]);
        });
        return back()->with('success', $d['dang_hien_thi'] ? 'Đã công khai lại đánh giá.' : 'Đã ẩn đánh giá khỏi website; nội dung gốc vẫn được lưu.');
    }

    public function audit(Request $request)
    {
        $d = $request->validate(['action'=>'nullable|string|max:120','user_id'=>'nullable|integer','tu_ngay'=>'nullable|date_format:Y-m-d','den_ngay'=>'nullable|date_format:Y-m-d|after_or_equal:tu_ngay']);
        $actions = NhatKyQuanTri::distinct()->orderBy('hanh_dong')->pluck('hanh_dong');
        $logs = NhatKyQuanTri::with('actor:id,ho_ten,email')
            ->when($d['action'] ?? null,fn($q,$s)=>$q->where('hanh_dong',$s))
            ->when($d['user_id'] ?? null,fn($q,$id)=>$q->where('user_id',$id))
            ->when($d['tu_ngay'] ?? null,fn($q,$date)=>$q->whereDate('created_at','>=',$date))
            ->when($d['den_ngay'] ?? null,fn($q,$date)=>$q->whereDate('created_at','<=',$date))
            ->latest('id')->paginate(30)->withQueryString();
        return view('admin.operations.audit',compact('actions','logs'));
    }
}
