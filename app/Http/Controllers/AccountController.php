<?php

namespace App\Http\Controllers;

use App\Support\AccountRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function edit()
    {
        return view('auth.account');
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate(AccountRules::profile()));

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [...AccountRules::password(), 'different:current_password'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $hash = $user->newQuery()->whereKey($user->id)->lockForUpdate()->value('password');
            if (!Hash::check($data['current_password'], $hash)) {
                throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại không còn đúng.']);
            }

            $user->replacePassword($data['password'], $request->session()->getId());
            Password::deleteToken($user);
        });

        $request->session()->regenerate(true);

        return back()->with('success', 'Đã đổi mật khẩu và thu hồi các phiên đăng nhập khác.');
    }
}
