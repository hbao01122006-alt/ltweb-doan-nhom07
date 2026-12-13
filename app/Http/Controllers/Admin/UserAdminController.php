<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class UserAdminController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'vai_tro' => ['nullable', 'in:khach_hang,le_tan,quan_tri'],
            'hoat_dong' => ['nullable', 'in:0,1'],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(fn ($fields) => $fields->where('ho_ten', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->when($filters['vai_tro'] ?? null, fn ($query, $role) => $query->where('vai_tro', $role))
            ->when(isset($filters['hoat_dong']), fn ($query) => $query->where('dang_hoat_dong', $filters['hoat_dong']))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.users', compact('users', 'filters'));
    }

    public function update(Request $request, User $user)
    {
        $active = $request->validate(['dang_hoat_dong' => ['required', 'boolean']]);
        $active = (bool) $active['dang_hoat_dong'];

        DB::transaction(function () use ($user, $active) {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($account->vai_tro === 'quan_tri', 403);

            $account->dang_hoat_dong = $active;
            if ($active) {
                $account->save();
            } else {
                $account->invalidateAccess();
                Password::deleteToken($account);
            }
        });

        return back()->with('success', $active ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản và thu hồi quyền truy cập.');
    }
}
