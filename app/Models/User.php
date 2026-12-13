<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $attributes = ['vai_tro' => 'khach_hang', 'dang_hoat_dong' => true];

    // Không dùng $guarded = [] : tránh bị gán vai_tro qua mass assignment
    protected $fillable = ['ho_ten', 'email', 'so_dien_thoai', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'dang_hoat_dong' => 'boolean'];

    public function replacePassword(string $password, ?string $keepSessionId = null): void
    {
        $this->password = $password;
        $this->invalidateAccess($keepSessionId);
    }

    public function invalidateAccess(?string $keepSessionId = null): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();
        $this->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $this->id)
                ->when($keepSessionId, fn ($query) => $query->where('id', '!=', $keepSessionId))
                ->delete();
        }
    }

    public function savedRooms()
    {
        return $this->belongsToMany(Phong::class, 'phong_da_luu', 'user_id', 'phong_id')->withTimestamps();
    }

    public function datPhongs()
    {
        return $this->hasMany(DatPhong::class, 'nguoi_dung_id');
    }
}
