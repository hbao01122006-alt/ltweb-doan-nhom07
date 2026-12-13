<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class YeuCauHoTro extends Model {
    protected $table = 'yeu_cau_ho_tro'; protected $guarded = [];
    public const TYPES = ['hoi_dap'=>'Hỏi đáp', 'thanh_toan'=>'Thanh toán', 'dat_phong'=>'Đặt phòng', 'khieu_nai'=>'Khiếu nại'];
    public const STATUSES = ['moi'=>'Mới / chờ phản hồi', 'dang_xu_ly'=>'Đang xử lý', 'da_giai_quyet'=>'Đã giải quyết'];
    public function scopeCoTinMoi($query, bool $admin) {
        $column = $admin ? 'quan_tri_doc_den_id' : 'khach_doc_den_id';
        return $query->whereHas('messages', fn($q) => $q->where('nhan_vien', !$admin)
            ->whereColumn('tin_nhan_ho_tro.id', '>', 'yeu_cau_ho_tro.'.$column));
    }
    public function scopeKemTinMoi($query, bool $admin) {
        $column = $admin ? 'quan_tri_doc_den_id' : 'khach_doc_den_id';
        return $query->withCount(['messages as tin_moi_count' => fn($q) => $q->where('nhan_vien', !$admin)
            ->whereColumn('tin_nhan_ho_tro.id', '>', 'yeu_cau_ho_tro.'.$column)]);
    }
    public function messages(){ return $this->hasMany(TinNhanHoTro::class,'yeu_cau_id'); }
    public function customer(){ return $this->belongsTo(User::class,'user_id'); }
    public function booking(){ return $this->belongsTo(DatPhong::class,'dat_phong_id'); }
}
