<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TinNhanHoTro extends Model {
    protected $table = 'tin_nhan_ho_tro'; protected $guarded = [];
    protected $casts = ['nhan_vien'=>'boolean'];
    public function author(){ return $this->belongsTo(User::class,'user_id'); }
}
