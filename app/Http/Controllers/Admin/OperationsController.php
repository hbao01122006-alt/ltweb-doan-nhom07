<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{DatPhong, MaGiamGia, Phong, AnhPhong};
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;
class OperationsController extends Controller {
    public function bookings(Request $r) {
        $d=$r->validate(['q'=>'nullable|string|max:120','status'=>['nullable',Rule::in(array_keys(DatPhong::NHAN_TRANG_THAI))],'spam'=>'nullable|boolean']);
        $q=DatPhong::with(['nguoiDung:id,ho_ten,email','chiTiet.phong:id,ten_phong,ma_phong']);
        $q->when($d['q']??null,fn($q,$s)=>$q->where(fn($w)=>$w->where('ma_don','like',"%$s%")->orWhere('ten_khach','like',"%$s%")->orWhere('sdt_khach','like',"%$s%")->orWhereHas('nguoiDung',fn($u)=>$u->where('email','like',"%$s%"))));
        $q->when($d['status']??null,fn($q,$s)=>$q->where('trang_thai',$s));
        $suspects=DatPhong::where('trang_thai','cho_coc')->where('created_at','>=',now()->subDay())->groupBy('nguoi_dung_id')->havingRaw('COUNT(*) >= 3')->select('nguoi_dung_id');
        if(!empty($d['spam'])) $q->where('trang_thai','cho_coc')->whereIn('nguoi_dung_id',clone $suspects);
        return view('admin.operations.bookings',['orders'=>$q->latest()->paginate(15)->withQueryString(),'suspects'=>$suspects->pluck('nguoi_dung_id')->all()]);
    }
    public function booking(DatPhong $datPhong) {
        return view('admin.operations.booking',['don'=>$datPhong->load(['chiTiet.phong','nguoiDung','nguoiHuy','giaoDichs'])]);
    }
    public function cancel(Request $r,DatPhong $datPhong,BookingService $service) {
        $d=$r->validate(['ly_do'=>'required|string|min:5|max:230','xac_nhan'=>'accepted']);
        try { $service->huyBoiQuanTri($datPhong,$r->user()->id,'Quản trị: '.$d['ly_do']); }
        catch(RuntimeException $e){ return back()->withErrors(['ly_do'=>$e->getMessage()]); }
        return back()->with('success','Đã hủy đơn, trả phòng về kho và ghi lịch sử. Nếu có tiền cọc, hãy đối soát hoàn tiền.');
    }
    public function coupons(Request $r) {
        $edit=$r->validate(['edit'=>'nullable|integer|exists:ma_giam_gia,id']);
        return view('admin.operations.coupons',['coupons'=>MaGiamGia::latest()->paginate(15),'editing'=>isset($edit['edit'])?MaGiamGia::findOrFail($edit['edit']):null]);
    }
    public function saveCoupon(Request $r,?MaGiamGia $coupon=null) {
        $r->merge(['ma'=>is_string($r->ma)?strtoupper(trim($r->ma)):$r->ma]);
        $d=$r->validate(['ma'=>['required','string','max:30','regex:/^[A-Z0-9_-]+$/',Rule::unique('ma_giam_gia','ma')->ignore($coupon?->id)],'mo_ta'=>'required|string|max:180','phan_tram_giam'=>'required|integer|between:1,50','so_dem_toi_thieu'=>'required|integer|between:1,30','bat_dau'=>'required|date_format:Y-m-d','ket_thuc'=>'required|date_format:Y-m-d|after_or_equal:bat_dau','so_luot_toi_da'=>'required|integer|between:1,1000000','dang_hoat_dong'=>'required|boolean']);
        DB::transaction(function() use($coupon,$d){
            if(!$coupon || !$coupon->exists){MaGiamGia::create($d);return;}
            $locked=MaGiamGia::whereKey($coupon->id)->lockForUpdate()->firstOrFail();
            if($d['so_luot_toi_da']<$locked->da_dung) throw \Illuminate\Validation\ValidationException::withMessages(['so_luot_toi_da'=>'Không thể thấp hơn số lượt đã dùng.']);
            $locked->update($d);
        });
        return redirect()->route('admin.coupons.index')->with('success','Đã lưu ưu đãi. Các đơn cũ giữ nguyên giá.');
    }
    public function toggleCoupon(MaGiamGia $coupon) {
        DB::transaction(function()use($coupon){$c=MaGiamGia::whereKey($coupon->id)->lockForUpdate()->firstOrFail();$c->update(['dang_hoat_dong'=>!$c->dang_hoat_dong]);});
        return back()->with('success','Đã đổi trạng thái ưu đãi.');
    }
    public function uploadPhoto(Request $r,Phong $phong) {
        $d=$r->validate(['anh'=>'required|image|mimes:jpg,jpeg,png,webp|max:8192','tieu_de'=>'required|string|max:120','toan_canh'=>'required|boolean']);
        if($d['toan_canh']) { $size=getimagesize($r->file('anh')->getRealPath()); if(!$size || $size[0]<1000 || abs($size[0]/$size[1]-2)>0.05) return back()->withErrors(['anh'=>'Ảnh toàn cảnh cần dạng equirectangular 2:1 (ví dụ 4096 × 2048).']); }
        $path=$r->file('anh')->store('phong/gallery','public');
        try { DB::transaction(function()use($phong,$path,$d){$p=Phong::whereKey($phong->id)->lockForUpdate()->firstOrFail(); if($p->gallery()->count()>=20) throw \Illuminate\Validation\ValidationException::withMessages(['anh'=>'Tối đa 20 ảnh bổ sung/phòng.']); $p->gallery()->create(['duong_dan'=>$path,'tieu_de'=>$d['tieu_de'],'toan_canh'=>$d['toan_canh']]);}); }
        catch(Throwable $e){ Storage::disk('public')->delete($path);throw $e; }
        return redirect()->route('admin.rooms.edit',$phong)->with('success','Đã thêm ảnh phòng.');
    }
    public function deletePhoto(Phong $phong,AnhPhong $photo) {
        abort_unless((int)$photo->phong_id===$phong->id,404); $path=$photo->duong_dan;$photo->delete();Storage::disk('public')->delete($path);return redirect()->route('admin.rooms.edit',$phong)->with('success','Đã bỏ ảnh bổ sung.');
    }
}
