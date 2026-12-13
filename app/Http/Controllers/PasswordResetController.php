<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function requestLink()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $data['email'] = Str::lower($data['email']);
        Password::sendResetLink($data + ['dang_hoat_dong' => true]);

        return back()->with('success', 'Nếu email thuộc tài khoản đang hoạt động, hệ thống sẽ gửi liên kết đặt lại mật khẩu.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => is_string($request->query('email')) ? $request->query('email') : '']);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'email' => ['required', 'email', 'max:150'],
            'password' => AccountRules::password(),
        ]);
        $data['email'] = Str::lower($data['email']);

        DB::transaction(function () use ($data) {
            // Tuần tự hóa đổi/khôi phục mật khẩu theo cùng một tài khoản.
            User::where('email', $data['email'])->lockForUpdate()->first();
            $status = Password::reset($data + ['dang_hoat_dong' => true], function (User $user, string $password) {
                $user->replacePassword($password);
                event(new PasswordReset($user));
            });

            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages(['email' => 'Liên kết đặt lại không hợp lệ hoặc đã hết hạn.']);
            }
        });

        return redirect()->route('login')->with('success', 'Đã đặt lại mật khẩu. Hãy đăng nhập bằng mật khẩu mới.');
    }
}
