<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class AnhPhong extends Model {
    protected $table = 'anh_phong'; protected $guarded = []; protected $casts = ['toan_canh'=>'boolean'];
    public function getUrlAttribute(): string { return Storage::disk('public')->url($this->duong_dan); }
}
