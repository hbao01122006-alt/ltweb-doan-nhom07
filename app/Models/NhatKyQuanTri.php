<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyQuanTri extends Model
{
    protected $table = 'nhat_ky_quan_tri';
    protected $guarded = [];
    public function actor() { return $this->belongsTo(User::class, 'user_id'); }
}
