<?php
namespace App\Http\Controllers;
use App\Models\{YeuCauHoTro,DatPhong,Phong,MaGiamGia};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\RoomRecommendationService;
use App\Services\PricingService;
use App\Support\StayRules;
use Illuminate\Support\Facades\Validator;
class SupportController extends Controller {
    public function index(Request $r){return view('support.index',['tickets'=>YeuCauHoTro::where('user_id',$r->user()->id)->kemTinMoi(false)->latest('updated_at')->paginate(10),'orders'=>$r->user()->datPhongs()->latest()->limit(100)->get(['id','ma_don'])]);}
    public function store(Request $r){
        $d=$r->validate(['tieu_de'=>'required|string|max:150','loai'=>['required',Rule::in(array_keys(YeuCauHoTro::TYPES))],'dat_phong_id'=>['nullable','integer',Rule::exists('dat_phong','id')->where('nguoi_dung_id',$r->user()->id)],'noi_dung'=>'required|string|min:5|max:3000']);
        $ticket=DB::transaction(function()use($r,$d){$t=YeuCauHoTro::create(['user_id'=>$r->user()->id,'dat_phong_id'=>$d['dat_phong_id']??null,'tieu_de'=>$d['tieu_de'],'loai'=>$d['loai']]);$t->messages()->create(['user_id'=>$r->user()->id,'noi_dung'=>$d['noi_dung']]);return $t;});
        return redirect()->route('support.show',$ticket)->with('success','Đã gửi yêu cầu. Bạn có thể theo dõi và nhận phản hồi tại đây.');
    }
    public function show(Request $r,YeuCauHoTro $ticket){abort_unless((int)$ticket->user_id===$r->user()->id,403);return $this->thread($ticket,false);}
    public function reply(Request $r,YeuCauHoTro $ticket){abort_unless((int)$ticket->user_id===$r->user()->id,403);return $this->send($r,$ticket,false);}
    public function adminIndex(Request $r){
        $d=$r->validate(['status'=>['nullable',Rule::in(array_keys(YeuCauHoTro::STATUSES))],'loai'=>['nullable',Rule::in(array_keys(YeuCauHoTro::TYPES))],'q'=>'nullable|string|max:100']);
        $tickets=YeuCauHoTro::kemTinMoi(true)->with(['customer:id,ho_ten,email','booking:id,ma_don'])->when($d['status']??null,fn($q,$s)=>$q->where('trang_thai',$s))->when($d['loai']??null,fn($q,$s)=>$q->where('loai',$s))->when($d['q']??null,fn($q,$s)=>$q->where(fn($w)=>$w->where('tieu_de','like',"%$s%")->orWhereHas('customer',fn($u)=>$u->where('email','like',"%$s%"))))->orderByRaw("CASE WHEN trang_thai = 'moi' THEN 0 WHEN trang_thai = 'dang_xu_ly' THEN 1 ELSE 2 END")->latest('updated_at')->paginate(15)->withQueryString();
        return view('admin.operations.support',compact('tickets'));
    }
    public function adminShow(YeuCauHoTro $ticket){return $this->thread($ticket,true);}
    public function adminReply(Request $r,YeuCauHoTro $ticket){return $this->send($r,$ticket,true);}
    public function status(Request $r,YeuCauHoTro $ticket){$d=$r->validate(['trang_thai'=>['required',Rule::in(array_keys(YeuCauHoTro::STATUSES))]]);$ticket->update($d);return back()->with('success','Đã cập nhật trạng thái.');}
    public function notifications(Request $r){
        return response()->json(['unread'=>YeuCauHoTro::where('user_id',$r->user()->id)->coTinMoi(false)->count()])->header('Cache-Control','no-store');
    }
    public function adminNotifications(){
        return response()->json(['unread'=>YeuCauHoTro::coTinMoi(true)->count(),'pending'=>YeuCauHoTro::where('trang_thai','!=','da_giai_quyet')->count()])->header('Cache-Control','no-store');
    }
    private function thread(YeuCauHoTro $t,bool $admin){
        $messages=$t->messages()->with('author:id,ho_ten')->latest('id')->paginate(30);
        // Only mark the newest page as read; never overwrite a newer read marker.
        if($messages->currentPage()===1 && ($last=$messages->getCollection()->max('id'))){
            $column=$admin?'quan_tri_doc_den_id':'khach_doc_den_id';
            YeuCauHoTro::whereKey($t->id)->where($column,'<',$last)->update([$column=>$last,'updated_at'=>DB::raw('updated_at')]);
        }
        return view('support.thread',['ticket'=>$t->load(['customer:id,ho_ten,email','booking:id,ma_don']),'messages'=>$messages,'admin'=>$admin]);
    }
    private function send(Request $r,YeuCauHoTro $t,bool $admin){
        $d=$r->validate(['noi_dung'=>'required|string|min:2|max:3000']);
        DB::transaction(function()use($r,$t,$admin,$d){$locked=YeuCauHoTro::whereKey($t->id)->lockForUpdate()->firstOrFail();$locked->messages()->create(['user_id'=>$r->user()->id,'noi_dung'=>$d['noi_dung'],'nhan_vien'=>$admin]);$locked->update(['trang_thai'=>$admin?'dang_xu_ly':'moi','updated_at'=>now()]);});
        return redirect()->route($admin?'admin.support.show':'support.show',$t)->with('success','Đã gửi phản hồi.');
    }
    public function chatbot(Request $r, RoomRecommendationService $recommendation, PricingService $pricing){
        if($r->boolean('recommend')){
            $v=Validator::make($r->all(),StayRules::rules()+['so_khach'=>'required|integer|between:1,12','ngan_sach'=>'required|integer|between:50000,100000000','khu_vuc'=>'nullable|in:Đà Nẵng,Hội An']);
            $v->after(fn($v)=>StayRules::kiemTraSoDem($v,$r->all()));
            $filters=$v->validate();
            $result=$recommendation->recommend($filters,$pricing);
            $answer=$result['count']?'Tìm thấy '.$result['count'].' phòng phù hợp ngân sách trung bình/đêm, ngày ở và số khách. Dưới đây là tối đa 3 phòng có tổng giá thấp nhất. Giá chưa trừ ưu đãi; phòng có thể thay đổi trước khi bạn đặt.':'Chưa tìm thấy phòng phù hợp. Bạn có thể tăng ngân sách, đổi ngày hoặc chọn khu vực khác.';
            return response()->json(['answer'=>$answer,'mode'=>'catalog','recommendations'=>$result['rooms'],'url'=>route('rooms.index',array_intersect_key($filters,array_flip(['ngay_nhan','ngay_tra','so_khach','khu_vuc']))).'#phong-trong','label'=>'Xem thêm phòng cùng ngày']);
        }
        $d=$r->validate(['message'=>'required|string|max:600','use_ai'=>'nullable|boolean']);
        $s=Str::lower(Str::ascii($d['message']));
        $match=fn($words)=>Str::contains($s,$words);
        $link=route('support.index');$label='Gửi yêu cầu hỗ trợ';
        $catalog=Phong::where('dang_mo_ban',true);
        $min=(clone $catalog)->min('gia_co_ban'); $count=(clone $catalog)->count();
        $coupons=MaGiamGia::where('dang_hoat_dong',true)->whereColumn('da_dung','<','so_luot_toi_da')->whereDate('bat_dau','<=',now())->whereDate('ket_thuc','>=',now())->limit(5)->get();
        $promo=$coupons->map(fn($c)=>$c->ma.' giảm '.$c->phan_tram_giam.'% từ '.$c->so_dem_toi_thieu.' đêm')->implode('; ');
        if($match(['khieu nai','phan nan','ho tro','nhan vien','lien he','complaint'])) $answer='Bạn có thể gửi khiếu nại hoặc trao đổi với quản trị viên trong Trung tâm hỗ trợ. Đăng nhập để liên kết đơn phòng và theo dõi phản hồi.';
        elseif($match(['huy','hoan tien','hoan coc','cancel'])){$answer='Bạn có thể hủy đơn chờ cọc hoặc đã xác nhận trong Đơn của tôi. Chính sách khách tự hủy: trước ít nhất 7 ngày hoàn 100% cọc, từ 3 đến dưới 7 ngày hoàn 50%, dưới 3 ngày không hoàn. Nếu có vấn đề, hãy gửi hỗ trợ.';$link=route('bookings.mine');$label='Xem đơn của tôi';}
        elseif($match(['qr','thanh toan','chuyen khoan','coc','payment'])){$answer='Đặt cọc 30% sau ưu đãi. Mã VietQR xuất hiện trong chi tiết đơn; đơn chỉ xác nhận khi lễ tân ghi nhận hoặc VNPay nhận IPN hợp lệ. Thanh toán phần còn lại khi lưu trú. Không gửi số thẻ, OTP hay mật khẩu trong chat.';$link=route('bookings.mine');$label='Xem đơn và QR';}
        elseif($match(['uu dai','giam gia','coupon','khuyen mai'])){$answer=$promo?'Ưu đãi đang hiệu lực: '.$promo.'. Điều kiện được kiểm tra khi đặt phòng.':'Hiện chưa có mã ưu đãi còn hiệu lực.';$link=route('rooms.index').'#uu-dai';$label='Xem ưu đãi';}
        elseif($match(['danh gia','sao','review'])){$answer='Khách đã trả phòng có thể đánh giá 1–5 sao trong Đơn của tôi.';$link=route('bookings.mine');$label='Đánh giá kỳ lưu trú';}
        elseif($match(['ngan sach','tu van','goi y'])){$answer='Bấm nút Tư vấn phòng theo ngân sách, chọn ngày nhận/trả và số khách. Tôi sẽ tính giá từng đêm và tìm phòng phù hợp từ dữ liệu hiện tại.';$link=route('rooms.index').'#tim-phong';$label='Tìm phòng';}
        elseif($match(['gia','bao nhieu','phong','da nang','hoi an','book','room'])){$answer='Hiện có '.$count.' phòng mở bán tại Đà Nẵng – Hội An'.($min?' với giá cơ bản từ '.number_format($min,0,',','.').' đ/đêm':'').'. Chọn ngày nhận, trả và số khách để xem giá thực tế, phòng còn trống.';$link=route('rooms.index').'#tim-phong';$label='Tìm phòng';}
        else $answer='Xin chào! Tôi có thể hỗ trợ tìm phòng, giá, đặt cọc QR, hủy đơn, ưu đãi và đánh giá. Nếu cần trao đổi riêng, hãy gửi yêu cầu cho quản trị viên.';
        $mode='faq';
        // AI optional, only explicit opt-in. Never include account, booking details or private records.
        if($r->boolean('use_ai') && config('homestay.ai.key')){
            try{
                $context='Sóng & Phố Homestay Đà Nẵng – Hội An. Cọc 30%, chờ cọc 30 phút. Khách tự hủy: >=7 ngày hoàn 100%, >=3 ngày hoàn 50%, dưới 3 ngày 0%. Chỉ đánh giá sau trả phòng. Phòng mở bán: '.$count.'. Giá cơ bản thấp nhất: '.($min??'chưa có').'. Mã ưu đãi hiện tại: '.$promo.'. Không khẳng định còn phòng, giao dịch hoặc tình trạng đơn cá nhân; hướng dẫn khách kiểm tra website. Trả lời ngắn bằng tiếng Việt, không yêu cầu dữ liệu nhạy cảm.';
                $response=Http::withToken(config('homestay.ai.key'))->timeout(12)->post('https://api.openai.com/v1/chat/completions',['model'=>config('homestay.ai.model'),'messages'=>[['role'=>'system','content'=>$context],['role'=>'user','content'=>$d['message']]],'max_completion_tokens'=>300]);
                $text=$response->successful()?$response->json('choices.0.message.content'):null;
                if(is_string($text)&&trim($text)!==''){$answer=trim($text);$mode='ai';}
            }catch(\Throwable $e){/* fallback without exposing secrets */}
        }
        return response()->json(['answer'=>$answer,'url'=>$link,'label'=>$label,'mode'=>$mode]);
    }
}
