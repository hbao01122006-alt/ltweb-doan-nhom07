<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoaiPhong extends Model { protected $table = 'loai_phong'; protected $guarded = []; public function phongs() { return $this->hasMany(Phong::class, 'loai_phong_id'); } }
